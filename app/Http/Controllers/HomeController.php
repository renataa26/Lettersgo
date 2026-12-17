<?php

namespace App\Http\Controllers;

use App\Models\{Article,User};
use App\Support\Recommender;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class HomeController extends Controller
{
    public function index(Request $r)
    {
        // Status opening dipisah per host:port agar sesi dari alamat lain tidak melewatinya.
        $introKey = 'intro_done_' . sha1($r->getHttpHost());
        // Tampilkan opening sekali per sesi sebelum masuk ke beranda.
        if ($r->boolean('lewati')) {
            session([$introKey => true]);
        }
        if (!session()->has($introKey) && !$r->query()) {
            return redirect()->route('intro');
        }

        // Penyapu otomatis (moderasi, sinkron pembayaran, artikel pilihan) berjalan setelah respons dikirim.
        \App\Support\AutoModerator::sweepLater();

        $u = auth()->user();
        $q = trim((string)$r->q);
        $cat = $r->kategori;
        $searching = $q !== '' || filled($cat);
        $tab = in_array($r->tab, ['featured','saved'], true) ? $r->tab : 'for-you';
        if ($tab === 'saved' && !$u) {
            return redirect()->route('login');
        }
        $fol = $u ? $u->following()->pluck('users.id')->all() : [];
        $mutedIds = $u ? $u->mutes()->pluck('users.id')->all() : [];
        $homeVisible = fn ($query) => $u ? $query->whereNotIn('articles.user_id', $mutedIds) : $query;
        $ints = $u ? array_values(array_filter((array)$u->setting('minat.interests', []))) : [];
        $cats = array_values(array_unique(array_merge(config('lettersgo.categories'), $ints)));

        $recMeta = [];
        if ($tab === 'saved' && !$searching) {
            $b = $homeVisible($u->saves()->visibleTo($u))->cards($u)->latest('saves.created_at');
            $feed = $b->paginate(10)->withQueryString();
        } elseif ($tab === 'for-you' && !$searching && $u) {
            // "For you": diurutkan oleh Recommender berdasarkan minat yang dipelajari dari riwayat baca.
            $ranked = Recommender::rank($u, 150)->reject(fn ($a) => in_array($a->user_id, $mutedIds));
            foreach ($ranked as $a) {
                $recMeta[$a->id] = ['why' => $a->rec_why, 'match' => $a->rec_match];
            }
            $ids = $ranked->pluck('id')->all();
            $page = max(1, (int)$r->query('page', 1));
            $slice = array_slice($ids, ($page - 1) * 10, 10);
            $items = $homeVisible(Article::visibleTo($u))->cards($u)->whereIn('articles.id', $slice)->get()
                ->sortBy(fn ($a) => array_search($a->id, $slice))->values();
            $feed = new LengthAwarePaginator($items, count($ids), 10, $page, ['path' => $r->url(), 'query' => $r->query()]);
        } else {
            $b = $homeVisible(Article::visibleTo($u))->cards($u);
            if ($searching) {
                if ($q !== '') {
                    $b->where(fn ($w) => $w->where('title', 'like', "%$q%")->orWhere('category', 'like', "%$q%")->orWhere('tags', 'like', "%$q%")
                      ->orWhereHas('user', fn ($x) => $x->where('name', 'like', "%$q%")->orWhere('username', 'like', "%$q%")));
                }
                if (filled($cat)) {
                    $b->where('category', $cat);
                }
            } elseif ($tab === 'featured') {
                $b->where('featured', true);
            }
            $b->latest('articles.id');
            $feed = $b->paginate(10)->withQueryString();
        }

        $authors = ($searching && $q !== '') ? User::whereNull('blocked_at')->whereNull('deactivated_at')
          ->when($u, fn ($x) => $x->whereNotIn('id', array_merge($u->blocks()->pluck('users.id')->all(), $mutedIds))
            ->whereDoesntHave('blocks', fn ($b) => $b->where('blocked_id', $u->id)))
          ->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('username', 'like', "%$q%"))->take(5)->get() : collect();
        $staff = $homeVisible(Article::visibleTo($u))->with('user')->where('featured', true)->latest('articles.id')->take(3)->get();
        if ($staff->count() < 3) {
            $staff = $staff->merge($homeVisible(Article::visibleTo($u))->with('user')->whereNotIn('articles.id', $staff->pluck('id'))->orderByDesc('views_count')->take(3 - $staff->count())->get());
        }
        $trending = $homeVisible(Article::visibleTo($u))->with('user')->orderByDesc('views_count')->take(5)->get();
        $who = User::whereNull('blocked_at')->whereNull('deactivated_at')
          ->when($u, fn ($x) => $x->where('id', '!=', $u->id)->whereNotIn('id', array_merge($u->blocks()->pluck('users.id')->all(), $mutedIds))
            ->whereDoesntHave('blocks', fn ($b) => $b->where('blocked_id', $u->id)))
          ->withCount('followers')->orderByDesc('followers_count')->take(6)->get()
          ->sortBy(fn ($s) => in_array($s->id, $fol) ? 1 : 0)->take(3)->values();

        return view('home', ['feed' => $feed,'authors' => $authors,'staff' => $staff,'trending' => $trending,'who' => $who,'fol' => $fol,'ints' => $ints,'recMeta' => $recMeta,
         'tab' => $tab,'searching' => $searching,'q' => $q,'cat' => $cat,'cats' => $cats,
         'savedCount' => $u ? $homeVisible($u->saves()->visibleTo($u))->count() : 0]);
    }
}
