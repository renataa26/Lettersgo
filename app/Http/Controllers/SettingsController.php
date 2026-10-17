<?php
namespace App\Http\Controllers;
use App\Models\{Comment,Feedback,Payment,Report,User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB,Hash,Storage};
use Illuminate\Validation\Rule;
class SettingsController extends Controller {
 const MENUS=['akun'=>'Akun','tampilan'=>'Tampilan','notifikasi'=>'Notifikasi','pembayaran'=>'Pembayaran dan Langganan','minat'=>'Kelola Minat','bahasa'=>'Bahasa dan Terjemahan','privasi'=>'Privasi dan Keamanan','moderasi'=>'Moderasi Komunitas','dukungan'=>'Dukungan','umpan-balik'=>'Umpan Balik'];
 public function index(string $menu='akun'){
  abort_unless(isset(self::MENUS[$menu]),404); $u=auth()->user(); $d=['menu'=>$menu,'menus'=>self::MENUS,'u'=>$u];
  if($menu==='akun') $d['sessions']=config('session.driver')==='database'?DB::table('sessions')->where('user_id',$u->id)->orderByDesc('last_activity')->get():collect();
  if($menu==='pembayaran') $d+=['sub'=>$u->subscriptions()->where('ends_at','>',now())->latest('ends_at')->first(),'payments'=>$u->payments()->latest()->get(),'pending'=>$u->payments()->where('status','pending')->exists()];
  if($menu==='minat') $d['cats']=config('lettersgo.categories');
  if($menu==='privasi') $d['lists']=$u->collections()->get();
  if($menu==='moderasi') $d+=['blocked'=>$u->blocks()->get(),'muted'=>$u->mutes()->get(),
   'held'=>Comment::where('held',true)->whereIn('article_id',$u->articles()->select('id'))->with('user','article')->latest()->get(),
   'reports'=>Report::where('reporter_id',$u->id)->latest()->take(20)->get()];
  if($menu==='umpan-balik') $d['mine']=Feedback::where('user_id',$u->id)->latest()->take(10)->get();
  return view('settings.index',$d); }
 public function prefs(Request $r){ $u=auth()->user(); $sec=$r->validate(['section'=>'required|in:tampilan,notifikasi,minat,bahasa,privasi,moderasi'])['section'];
  switch($sec){
   case 'tampilan': $d=$r->validate(['theme'=>'required|in:light,dark,system','text'=>'required|in:sm,md,lg','card'=>'required|in:small,large','width'=>'required|in:narrow,medium,wide']); $d['motion']=$r->boolean('motion'); break;
   case 'notifikasi': $d=[]; foreach(['like','comment','follow','new_article','subscription','web','email'] as $k) $d[$k]=$r->has('all')?$r->boolean('all'):$r->boolean($k); break;
   case 'minat': $d=['interests'=>array_values(array_intersect((array)$r->input('interests',[]),config('lettersgo.categories')))]; break;
   case 'bahasa': $d=$r->validate(['language'=>'required|in:id,en']); $d['translate_link']=$r->boolean('translate_link'); break;
   case 'privasi': $u->is_private=$r->boolean('is_private'); $d=['show_likes'=>$r->boolean('show_likes'),'show_stats'=>$r->boolean('show_stats')]; break;
   default: $d=$r->validate(['comment_limit'=>'required|in:all,followers,none','muted_words'=>'nullable|max:300']); }
  $s=$u->settings??[]; $s[$sec]=$d; $u->settings=$s; $u->save(); return back()->with('ok',__('Pengaturan disimpan')); }
 private function pass(Request $r): bool { return Hash::check((string)$r->input('password'),auth()->user()->password); }
 private function dropOthers(): void { if(config('session.driver')==='database') DB::table('sessions')->where('user_id',auth()->id())->where('id','!=',session()->getId())->delete(); }
 public function email(Request $r){ $u=auth()->user(); $d=$r->validate(['email'=>['required','email',Rule::unique('users')->ignore($u->id)],'password'=>'required']);
  if(!$this->pass($r)) return back()->withErrors(['password'=>'Kata sandi salah']);
  $u->forceFill(['email'=>$d['email'],'email_verified_at'=>null])->save();
  try{ $u->sendEmailVerificationNotification(); }catch(\Throwable $e){ report($e); }
  return back()->with('ok','Email diubah. Verifikasi dikirim ke alamat baru (mode lokal: lihat storage/logs/laravel.log).'); }
 public function sandi(Request $r){ $d=$r->validate(['current'=>'required','password'=>'required|min:8|confirmed']);
  if(!Hash::check($d['current'],auth()->user()->password)) return back()->withErrors(['current'=>'Kata sandi saat ini salah']);
  auth()->user()->update(['password'=>$d['password']]); $this->dropOthers(); return back()->with('ok','Kata sandi diganti. Perangkat lain dikeluarkan.'); }
 public function verify(){ $u=auth()->user(); if($u->hasVerifiedEmail()) return back()->with('ok','Email sudah terverifikasi');
  try{ $u->sendEmailVerificationNotification(); }catch(\Throwable $e){ report($e); }
  return back()->with('ok','Email verifikasi dikirim (mode lokal: tautannya ada di storage/logs/laravel.log).'); }
 public function endSessions(){ $this->dropOthers(); return back()->with('ok','Semua perangkat lain dikeluarkan'); }
 public function endSession(string $id){ if(config('session.driver')==='database') DB::table('sessions')->where('user_id',auth()->id())->where('id',$id)->where('id','!=',session()->getId())->delete(); return back(); }
 public function deactivate(Request $r){ $r->validate(['password'=>'required']); if(!$this->pass($r)) return back()->withErrors(['password'=>'Kata sandi salah']);
  auth()->user()->update(['deactivated_at'=>now()]); Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken();
  return redirect()->route('home')->with('ok','Akun dinonaktifkan. Login kembali kapan saja untuk mengaktifkannya.'); }
 public function destroy(Request $r){ $u=auth()->user(); $r->validate(['password'=>'required','konfirmasi'=>'required|in:HAPUS']);
  if(!$this->pass($r)) return back()->withErrors(['password'=>'Kata sandi salah']);
  if($u->isAdmin()&&User::where('role','admin')->count()<=1) return back()->withErrors(['konfirmasi'=>'Tidak bisa menghapus satu-satunya admin']);
  foreach([$u->avatar,$u->cover] as $f) if($f) Storage::disk('public')->delete($f);
  foreach($u->articles as $a) if($a->cover) Storage::disk('public')->delete($a->cover);
  Payment::where('user_id',$u->id)->pluck('proof')->each(fn($p)=>Storage::delete($p));
  Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken(); $u->delete();
  return redirect()->route('home')->with('ok','Akunmu sudah dihapus'); }
 public function export(){ $u=auth()->user();
  $data=['akun'=>$u->only(['name','username','email','bio','created_at']),'pengaturan'=>$u->settings,'tautan'=>$u->social_links,
   'artikel'=>$u->articles()->get(['title','subtitle','body','category','status','created_at']),'komentar'=>$u->comments()->get(['body','created_at']),
   'disukai'=>$u->likes()->pluck('articles.title'),'tersimpan'=>$u->saves()->pluck('articles.title'),'mengikuti'=>$u->following()->pluck('users.username'),
   'transaksi'=>$u->payments()->get(['method','amount','status','created_at'])];
  return response()->streamDownload(fn()=>print(json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)),'data-lettersgo.json',['Content-Type'=>'application/json']); }
 public function mute(User $user){ abort_if($user->id===auth()->id(),403); $r=auth()->user()->mutes()->toggle($user->id);
  return back()->with('ok',!empty($r['attached'])?'Akun dibisukan':'Bisu dibuka'); }
 public function feedback(Request $r){
  $d=$r->validate(['type'=>'required|in:saran,kritik,teknis,pengalaman,dukungan','title'=>'required|max:120','message'=>'required|max:3000','attachment'=>'nullable|image|max:3072']);
  $f=Feedback::create(['user_id'=>auth()->id(),'type'=>$d['type'],'title'=>$d['title'],'message'=>$d['message'],'attachment'=>$r->hasFile('attachment')?$r->file('attachment')->store('feedback'):null]);
  return back()->with('ok',"Terima kasih! Masukanmu sudah kami terima (nomor #{$f->id}).");}
}
