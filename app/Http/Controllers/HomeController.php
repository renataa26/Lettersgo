<?php
namespace App\Http\Controllers;
use App\Models\{Article,Comment,User};
use Illuminate\Http\Request;
class HomeController extends Controller {
 public function index(Request $r){
  $u=auth()->user(); $q=$r->q; $cat=$r->kategori;
  $feed=Article::visibleTo($u)->with('user')
   ->when($q,fn($b)=>$b->where(fn($w)=>$w->where('title','like',"%$q%")->orWhere('category','like',"%$q%")->orWhere('tags','like',"%$q%")
     ->orWhereHas('user',fn($x)=>$x->where('name','like',"%$q%")->orWhere('username','like',"%$q%"))))
   ->when($cat,fn($b)=>$b->where('category',$cat))
   ->when($u&&$r->feed==='ikuti',fn($b)=>$b->whereIn('articles.user_id',$u->following()->pluck('users.id')))
   ->latest('articles.id')->paginate(10)->withQueryString();
  $authors=$q?User::whereNull('blocked_at')->where(fn($w)=>$w->where('name','like',"%$q%")->orWhere('username','like',"%$q%"))->take(5)->get():collect();
  return view('home',[
   'feed'=>$feed,'authors'=>$authors,'cats'=>config('lettersgo.categories'),'reco'=>Article::recommendedFor($u,4),
   'featured'=>Article::visibleTo($u)->with('user')->where('featured',true)->latest('articles.id')->first(),
   'trending'=>Article::visibleTo($u)->with('user')->orderByDesc('views_count')->take(5)->get(),
   'comments'=>Comment::whereNull('hidden_at')->where('is_feedback',false)->whereHas('article',fn($a)=>$a->visibleTo($u))->with('user','article')->inRandomOrder()->take(3)->get(),
   'suggest'=>User::whereNull('blocked_at')->whereNull('deactivated_at')->when($u,fn($b)=>$b->where('id','!=',$u->id)->whereNotIn('id',$u->following()->pluck('users.id'))->whereNotIn('id',$u->blocks()->pluck('users.id')))
     ->withCount('followers')->orderByDesc('followers_count')->take(3)->get()]); }
}
