<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Community;
use App\Models\CommunityPost;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pencarian menyeluruh: artikel, penulis (nama / username / bio), komunitas, dan postingan komunitas.
 * Tidak peka huruf besar/kecil. Setiap kata pada kolom pencarian harus ditemukan (di kolom mana pun).
 */
class SearchController extends Controller
{
    /** Kolom yang dicari per tabel (hanya yang benar-benar ada di database yang dipakai). */
    private function cols(string $table, array $want): array
    {
        return array_values(array_filter($want, fn ($c) => Schema::hasColumn($table, $c)));
    }

    /** Terapkan pencarian LOWER(kolom) LIKE %kata% pada setiap kata. */
    private function match(Builder $q, string $table, array $cols, array $terms): Builder
    {
        if (!$cols) {
            return $q->whereRaw('1 = 0');
        }
        $g = DB::connection()->getQueryGrammar();
        foreach ($terms as $t) {
            $q->where(function ($w) use ($cols, $table, $g, $t) {
                foreach ($cols as $c) {
                    $w->orWhereRaw('LOWER('.$g->wrap($table.'.'.$c).') LIKE ?', ['%'.$t.'%']);
                }
            });
        }

        return $q;
    }

    public function index(Request $r)
    {
        $raw = trim((string) $r->query('q', ''));
        // % dan _ dianggap huruf biasa, bukan karakter khusus LIKE
        $clean = trim(preg_replace('/[%_\\\\]+/u', ' ', $raw));
        $terms = array_values(array_filter(preg_split('/\s+/u', mb_strtolower($clean)) ?: []));
        $terms = array_slice($terms, 0, 6);

        $articles = $writers = $communities = $posts = collect();

        if ($terms) {
            $articles = $this->match(
                Article::published()->with('user'),
                'articles',
                $this->cols('articles', ['title', 'subtitle', 'excerpt', 'summary', 'body', 'content', 'category', 'tags']),
                $terms
            )->latest('articles.id')->take(30)->get();

            $writers = $this->match(
                User::query(),
                'users',
                $this->cols('users', ['name', 'username', 'bio']),
                $terms
            )->orderBy('users.name')->take(20)->get();

            $communities = $this->match(
                Community::query(),
                'communities',
                $this->cols('communities', ['name', 'description', 'category', 'rules']),
                $terms
            )->orderByDesc('communities.id')->take(20)->get();

            $posts = $this->match(
                CommunityPost::with(['user', 'community']),
                'community_posts',
                $this->cols('community_posts', ['body']),
                $terms
            )->latest('community_posts.id')->take(15)->get();
        }

        return view('search', compact('raw', 'terms', 'articles', 'writers', 'communities', 'posts'));
    }
}
