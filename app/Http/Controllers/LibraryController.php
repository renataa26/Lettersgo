<?php

namespace App\Http\Controllers;

use App\Models\{Article,Koleksi};
use Illuminate\Http\Request;

class LibraryController extends Controller
{
    public function index()
    {
        $u = auth()->user();
        return view('library', [
         'history' => $u->reads()->with('article.user')->latest('updated_at')->take(30)->get()->filter(fn ($x) => $x->article && $x->article->canView($u)),
         'reco' => Article::recommendedFor($u, 6),
         'saved' => $u->saves()->visibleTo($u)->with('user')->latest('saves.created_at')->get(),
         'lists' => $u->collections()->with('articles.user')->get()]);
    }
    public function store(Request $r)
    {
        $d = $r->validate(['name' => 'required|max:60']);
        auth()->user()->collections()->create($d);
        return back()->with('ok', 'Koleksi dibuat');
    }
    public function toggle(Koleksi $koleksi, Article $article)
    {
        abort_unless($koleksi->user_id === auth()->id() && $article->canView(auth()->user()), 403);
        $koleksi->articles()->toggle($article->id);
        return back()->with('ok', 'Koleksi diperbarui');
    }
    public function publik(Koleksi $koleksi)
    {
        abort_unless($koleksi->user_id === auth()->id(), 403);
        $koleksi->update(['is_public' => !$koleksi->is_public]);
        return back();
    }
    public function destroy(Koleksi $koleksi)
    {
        abort_unless($koleksi->user_id === auth()->id(), 403);
        $koleksi->delete();
        return back()->with('ok', 'Koleksi dihapus');
    }
}
