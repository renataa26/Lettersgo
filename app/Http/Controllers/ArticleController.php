<?php
namespace App\Http\Controllers;
use App\Models\{Activity,Article,Read};
use App\Support\Sanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
class ArticleController extends Controller {
 private function own(Article $a): void { abort_unless(auth()->id()===$a->user_id||auth()->user()->isAdmin(),403); }
 public function show(Article $article){
  $u=auth()->user(); abort_unless($article->canView($u),404); $article->load('user');
  $owner=$u&&$u->id===$article->user_id;
  $locked=$article->access==='premium'&&!($owner||($u&&($u->isAdmin()||$u->hasPlus())));
  if(!session()->has("v{$article->id}")){ $article->increment('views_count'); session(["v{$article->id}"=>1]); }
  if($u&&!$owner){ Read::firstOrCreate(['user_id'=>$u->id,'article_id'=>$article->id])->touch(); }
  return view('article.show',[
   'article'=>$article,'locked'=>$locked,'owner'=>$owner,
   'liked'=>$u?$u->likes()->whereKey($article->id)->exists():false,'saved'=>$u?$u->saves()->whereKey($article->id)->exists():false,
   'following'=>$u?$u->following()->whereKey($article->user_id)->exists():false,
   'comments'=>$article->comments()->whereNull('hidden_at')->where('is_feedback',false)->whereNull('parent_id')->with(['user','replies.user'])->latest()->get(),
   'feedback'=>$owner?$article->comments()->where('is_feedback',true)->with('user')->latest()->get():collect(),
   'likes'=>$article->likers()->count(),'readers'=>$article->views_count,
   'more'=>Article::visibleTo($u)->where('articles.user_id',$article->user_id)->where('articles.id','!=',$article->id)->latest('articles.id')->take(3)->get()]); }
 public function create(){ return view('article.form',['article'=>new Article,'cats'=>config('lettersgo.categories')]); }
 public function edit(Article $article){ $this->own($article); return view('article.form',['article'=>$article,'cats'=>config('lettersgo.categories')]); }
 public function store(Request $r){ return $this->persist($r,new Article); }
 public function update(Request $r,Article $article){ $this->own($article); return $this->persist($r,$article); }
 private function persist(Request $r,Article $a){
  $d=$r->validate(['title'=>'required|max:150','subtitle'=>'nullable|max:250','body'=>'required','category'=>['required',Rule::in(config('lettersgo.categories'))],
   'tags'=>'nullable|max:200','access'=>'required|in:public,premium','aksi'=>'required|in:draft,publish,schedule',
   'publish_at'=>'required_if:aksi,schedule|nullable|date|after:now','cover'=>'nullable|image|max:2048']);
  $body=Sanitizer::clean($d['body']);
  if(trim(strip_tags($body,'<img>'))==='') return back()->withErrors(['body'=>'Isi tulisan masih kosong'])->withInput();
  $a->fill(['title'=>$d['title'],'subtitle'=>$d['subtitle']??null,'body'=>$body,'category'=>$d['category'],'access'=>$d['access'],'comments_on'=>$r->boolean('comments_on'),
   'tags'=>collect(explode(',',$d['tags']??''))->map(fn($t)=>trim($t))->filter()->take(5)->values()->all(),
   'status'=>['draft'=>'draft','publish'=>'published','schedule'=>'scheduled'][$d['aksi']],
   'publish_at'=>$d['aksi']==='schedule'?$d['publish_at']:null,
   'reading_time'=>max(1,(int)ceil(count(preg_split('/\s+/u',trim(strip_tags($body)),-1,PREG_SPLIT_NO_EMPTY))/200))]);
  $a->user_id??=auth()->id();
  if($r->hasFile('cover')){ if($a->cover) Storage::disk('public')->delete($a->cover); $a->cover=$r->file('cover')->store('covers','public'); }
  $a->save();
  if($a->status==='published'&&!$a->notified){ foreach($a->user->followers()->get()->filter(fn($f)=>$f->wants('new_article'))->pluck('id') as $fid) Activity::create(['user_id'=>$fid,'actor_id'=>$a->user_id,'type'=>'new_article','article_id'=>$a->id]);
   $a->update(['notified'=>true]); }
  return $a->isLive()?redirect()->route('artikel',$a)->with('ok','Artikel diterbitkan'):redirect()->route('profil.show',$a->user)->with('ok',$a->status==='scheduled'?'Artikel dijadwalkan':'Draf disimpan'); }
 public function autosave(Request $r){
  $d=$r->validate(['id'=>'nullable|integer','title'=>'nullable|max:150','subtitle'=>'nullable|max:250','body'=>'nullable|string']);
  $a=!empty($d['id'])?Article::findOrFail($d['id']):new Article(['user_id'=>auth()->id(),'category'=>config('lettersgo.categories')[0],'status'=>'draft']);
  abort_unless($a->user_id===auth()->id(),403); abort_if($a->exists&&$a->status!=='draft',409);
  $a->fill(['title'=>$d['title']?:'Tanpa judul','subtitle'=>$d['subtitle']??null,'body'=>Sanitizer::clean($d['body']??'')])->save();
  return ['id'=>$a->id,'at'=>now()->format('H:i')]; }
 public function destroy(Article $article){ $this->own($article); if($article->cover) Storage::disk('public')->delete($article->cover); $article->delete();
  return redirect()->route('profil')->with('ok','Artikel dihapus'); }
 public function like(Article $article){ abort_unless($article->canView(auth()->user()),404);
  $r=auth()->user()->likes()->toggle($article->id); if(!empty($r['attached'])) Activity::send($article->user_id,'like',$article->id); return back(); }
 public function bookmark(Article $article){ abort_unless($article->canView(auth()->user()),404); auth()->user()->saves()->toggle($article->id); return back(); }
 public function pin(Article $article){ abort_unless(auth()->id()===$article->user_id,403);
  if(!$article->pinned&&auth()->user()->articles()->where('pinned',true)->count()>=3) return back()->withErrors(['pin'=>'Maksimal 3 artikel disematkan']);
  $article->update(['pinned'=>!$article->pinned]); return back(); }
 public function progress(Request $r,Article $article){ $p=min(100,max(0,(int)$r->progress));
  $rd=Read::where(['user_id'=>auth()->id(),'article_id'=>$article->id])->first(); if($rd&&$p>$rd->progress) $rd->update(['progress'=>$p]); return response()->noContent(); }
}
