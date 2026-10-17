<?php
namespace App\Http\Controllers;
use App\Models\{Activity,Article,Comment};
use Illuminate\Http\Request;
class CommentController extends Controller {
 public function store(Request $r,Article $article){
  $u=auth()->user(); abort_unless($article->canView($u),404);
  $d=$r->validate(['body'=>'required|max:2000','parent_id'=>'nullable|integer','feedback'=>'nullable|boolean']);
  abort_if($article->user->hasBlocked($u),403,'Penulis memblokir akunmu');
  $fb=$r->boolean('feedback'); $own=$u->id===$article->user_id||$u->isAdmin();
  abort_if(!$fb&&!$article->comments_on,403,'Komentar dinonaktifkan');
  if(!$fb&&!$own){ $lim=$article->user->setting('moderasi.comment_limit','all');
   abort_if($lim==='none',403,'Penulis menutup kolom komentar');
   abort_if($lim==='followers'&&!$u->following()->whereKey($article->user_id)->exists(),403,'Hanya pengikut penulis yang bisa berkomentar'); }
  $words=array_filter(array_map('trim',explode(',',mb_strtolower((string)$article->user->setting('moderasi.muted_words','')))));
  $held=!$fb&&!$own&&collect($words)->contains(fn($w)=>str_contains(mb_strtolower($d['body']),$w));
  $parent=!empty($d['parent_id'])?Comment::where('article_id',$article->id)->findOrFail($d['parent_id']):null;
  $article->comments()->create(['user_id'=>$u->id,'body'=>$d['body'],'parent_id'=>$parent?($parent->parent_id??$parent->id):null,
   'is_feedback'=>$fb&&!$parent,'held'=>$held,'hidden_at'=>$held?now():null]);
  if($held) return back()->with('ok','Komentarmu ditahan untuk ditinjau penulis');
  Activity::send($parent?$parent->user_id:$article->user_id,$parent?'reply':($fb?'feedback':'comment'),$article->id);
  return back()->with('ok',$fb&&!$parent?'Feedback terkirim ke penulis':'Komentar terkirim'); }
 public function approve(Comment $comment){ abort_unless($comment->held&&$comment->article->user_id===auth()->id(),403);
  $comment->update(['held'=>false,'hidden_at'=>null]); Activity::create(['user_id'=>auth()->id(),'actor_id'=>$comment->user_id,'type'=>'comment','article_id'=>$comment->article_id,'read_at'=>now()]); return back()->with('ok','Komentar disetujui'); }
 public function destroy(Comment $comment){
  abort_unless(auth()->id()===$comment->user_id||auth()->id()===$comment->article->user_id||auth()->user()->isAdmin(),403);
  Comment::where('parent_id',$comment->id)->delete(); $comment->delete(); return back()->with('ok','Komentar dihapus'); }
}
