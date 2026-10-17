<?php
namespace App\Http\Controllers;
use App\Models\{Activity,User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Validation\Rule;
class ProfileController extends Controller {
 public function show(User $user){
  $me=auth()->user(); abort_if(($user->isBlocked()||$user->deactivated_at)&&!($me&&$me->isAdmin()),404);
  $self=$me&&$me->id===$user->id;
  $canSee=!$user->is_private||$self||($me&&($me->isAdmin()||$user->followers()->whereKey($me->id)->exists()));
  $pub=$canSee?$user->articles()->published()->latest('articles.id')->get():collect();
  return view('profile.show',['user'=>$user,'self'=>$self,'canSee'=>$canSee,'pub'=>$pub,
   'drafts'=>$self?$user->articles()->where(fn($w)=>$w->where('status','draft')->orWhere(fn($x)=>$x->where('status','scheduled')->where('publish_at','>',now())))->latest('articles.id')->get():collect(),
   'followers'=>$user->followers()->count(),'following'=>$user->following()->count(),'readers'=>$pub->sum('views_count'),
   'lists'=>$canSee?$user->collections()->where('is_public',true)->with('articles.user')->get():collect(),
   'liked'=>($canSee&&($self||$user->setting('privasi.show_likes',false)))?$user->likes()->visibleTo($me)->with('user')->latest('likes.created_at')->get():collect(),
   'likes'=>DB::table('likes')->whereIn('article_id',$user->articles()->select('id'))->count(),
   'isFollowing'=>$me?$me->following()->whereKey($user->id)->exists():false,'isBlocked'=>$me?$me->hasBlocked($user):false]); }
 public function edit(){ return view('profile.edit',['user'=>auth()->user()]); }
 public function update(Request $r){ $u=auth()->user(); $r->merge(['username'=>strtolower((string)$r->username)]);
  $soc=config('lettersgo.socials');
  $rules=['name'=>'required|max:60','username'=>['required','alpha_dash','min:3','max:30',Rule::unique('users')->ignore($u->id)],'bio'=>'nullable|max:300','avatar'=>'nullable|image|max:2048','cover'=>'nullable|image|max:3072'];
  foreach($soc as $k=>$s) $rules["social.$k"]='nullable|url:http,https|max:200';
  $d=$r->validate($rules); $links=[];
  foreach($soc as $k=>$s){ $v=trim((string)($d['social'][$k]??'')); if($v==='') continue;
   $h=preg_replace('/^www\./','',strtolower((string)parse_url($v,PHP_URL_HOST)));
   if($s[1]&&!collect($s[1])->contains(fn($x)=>$h===$x||str_ends_with($h,'.'.$x))) return back()->withErrors(["social.$k"=>"URL {$s[0]} harus dari ".implode(' atau ',$s[1])])->withInput();
   $links[$k]=$v; }
  unset($d['social']);
  foreach(['avatar','cover'] as $f){ if($r->hasFile($f)){ if($u->$f) Storage::disk('public')->delete($u->$f); $d[$f]=$r->file($f)->store($f.'s','public'); } else unset($d[$f]); }
  $d['social_links']=$links; $u->update($d);
  return redirect()->route('profil.show',$u)->with('ok','Profil diperbarui'); }
 public function follow(User $user){ $me=auth()->user();
  abort_if($me->id===$user->id||$user->isBlocked()||$user->hasBlocked($me),403);
  $r=$me->following()->toggle($user->id); if(!empty($r['attached'])) Activity::send($user->id,'follow'); return back(); }
 public function block(User $user){ $me=auth()->user(); abort_if($me->id===$user->id||$user->isAdmin(),403);
  $r=$me->blocks()->toggle($user->id);
  if(!empty($r['attached'])){ $me->following()->detach($user->id); $user->following()->detach($me->id); }
  return back()->with('ok',!empty($r['attached'])?'Akun diblokir':'Blokir dibuka'); }
}
