<?php

namespace App\Http\Controllers;

use App\Models\{Activity,Article,Comment};
use App\Support\AutoModerator;
use App\Support\Mentions;
use App\Support\Recommender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CommentController extends Controller
{
    /** Halaman khusus komentar sebuah artikel (bisa dilihat tanpa login). */
    public function index(Article $article)
    {
        $u = auth()->user();
        abort_unless($article->canView($u), 404);
        $article->load('user');
        $comments = $article->comments()
            ->whereNull('hidden_at')->where('is_feedback', false)->whereNull('parent_id')
            ->with(['user', 'replies' => fn ($q) => $q->whereNull('hidden_at')->withCount('likers')->with('user')])
            ->withCount('likers')->latest()->get();
        $ids = $comments->pluck('id')->merge($comments->flatMap(fn ($c) => $c->replies->pluck('id')))->all();
        $likedIds = $u ? DB::table('comment_likes')->where('user_id', $u->id)->whereIn('comment_id', $ids)->pluck('comment_id')->all() : [];
        $total = $comments->count() + $comments->sum(fn ($c) => $c->replies->count());
        return view('article.comments', compact('article', 'comments', 'likedIds', 'total'));
    }
    /** Suka / batal suka sebuah komentar. */
    public function like(Comment $comment)
    {
        $u = auth()->user();
        abort_unless($comment->article->canView($u) && !$comment->hidden_at && !$comment->is_feedback, 404);
        $comment->likers()->toggle($u->id);
        return redirect(route('komentar.halaman', $comment->article_id).'#c'.$comment->id);
    }
    public function store(Request $r, Article $article)
    {
        $u = auth()->user();
        abort_unless($article->canView($u), 404);
        $d = $r->validate(['body' => 'required|max:2000','parent_id' => 'nullable|integer','feedback' => 'nullable|boolean']);
        abort_if($article->user->hasBlocked($u), 403, __('Penulis memblokir akunmu'));
        $fb = $r->boolean('feedback');
        $own = $u->id === $article->user_id;
        abort_if(!$fb && !$article->comments_on, 403, __('Komentar dinonaktifkan'));
        if (!$fb && !$own) {
            $lim = $article->user->setting('moderasi.comment_limit', 'all');
            abort_if($lim === 'none', 403, __('Penulis menutup kolom komentar'));
            abort_if($lim === 'followers' && !$u->following()->whereKey($article->user_id)->exists(), 403, __('Hanya pengikut penulis yang bisa berkomentar'));
        }
        $words = array_filter(array_map('trim', explode(',', mb_strtolower((string)$article->user->setting('moderasi.muted_words', '')))));
        $held = !$fb && !$own && collect($words)->contains(fn ($w) => str_contains(mb_strtolower($d['body']), $w));
        $parent = !empty($d['parent_id']) ? Comment::where('article_id', $article->id)->findOrFail($d['parent_id']) : null;
        $newComment = $article->comments()->create(['user_id' => $u->id,'body' => $d['body'],'parent_id' => $parent ? ($parent->parent_id ?? $parent->id) : null,
         'is_feedback' => $fb && !$parent,'held' => $held,'hidden_at' => $held ? now() : null]);
        if ($held) {
            return back()->with('ok', __('Komentarmu ditahan untuk ditinjau penulis'));
        }
        if ($hiddenMsg = AutoModerator::reviewComment($newComment)) {
            return back()->with('ok', $hiddenMsg);
        }
        if (!$fb) {
            Recommender::track($u, 'comment', $article);
            // Tag @username: beri tahu orang yang ditandai (kecuali yang sudah dapat notifikasi komentar ini).
            Mentions::notify($newComment->body, $article->id, null, $newComment->id, array_filter([$parent ? $parent->user_id : $article->user_id]));
        }
        Activity::send($parent ? $parent->user_id : $article->user_id, $parent ? 'reply' : ($fb ? 'feedback' : 'comment'), $article->id);
        return back()->with('ok', $fb && !$parent ? __('Feedback terkirim ke penulis') : __('Komentar terkirim'));
    }
    public function approve(Comment $comment)
    {
        abort_unless($comment->held && $comment->article->user_id === auth()->id(), 403);
        $comment->update(['held' => false,'hidden_at' => null]);
        Activity::create(['user_id' => auth()->id(),'actor_id' => $comment->user_id,'type' => 'comment','article_id' => $comment->article_id,'read_at' => now()]);
        return back()->with('ok', __('Komentar disetujui'));
    }
    public function destroy(Comment $comment)
    {
        abort_unless(auth()->id() === $comment->user_id || auth()->id() === $comment->article->user_id, 403);
        Comment::where('parent_id', $comment->id)->delete();
        $comment->delete();
        return back()->with('ok',__('Komentar dihapus'));
    }
}
