<?php
use App\Http\Controllers\{AuthController,HomeController,ArticleController,CommentController,ProfileController,LibraryController,ActivityController,SubscriptionController,ReportController,UploadController,ModerationController,SettingsController,PaymentController};
use App\Http\Middleware\{AdminOnly,NotBlocked,SetLocale};
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Support\Facades\Route;

Route::middleware(SetLocale::class)->group(function(){
Route::get('/',[HomeController::class,'index'])->name('home');
Route::get('/artikel/{article}',[ArticleController::class,'show'])->whereNumber('article')->name('artikel');
Route::get('/@{user}',[ProfileController::class,'show'])->name('profil.show');

Route::middleware('guest')->group(function(){
 Route::view('/masuk','auth.login')->name('login');
 Route::post('/masuk',[AuthController::class,'login'])->middleware('throttle:6,1');
 Route::view('/daftar','auth.register')->name('register');
 Route::post('/daftar',[AuthController::class,'register']);
});

Route::middleware(['auth',NotBlocked::class])->group(function(){
 Route::post('/keluar',[AuthController::class,'logout'])->name('logout');
 Route::get('/profil',fn()=>redirect()->route('profil.show',auth()->user()))->name('profil');
 Route::get('/profil/ubah',[ProfileController::class,'edit'])->name('profil.edit');
 Route::put('/profil',[ProfileController::class,'update'])->name('profil.update');
 Route::post('/ikuti/{user}',[ProfileController::class,'follow'])->name('ikuti');
 Route::post('/blokir/{user}',[ProfileController::class,'block'])->name('blokir');
 Route::post('/bisukan/{user}',[SettingsController::class,'mute'])->name('bisukan');

 Route::get('/tulis',[ArticleController::class,'create'])->name('tulis');
 Route::post('/tulis/autosave',[ArticleController::class,'autosave'])->name('autosave');
 Route::post('/artikel',[ArticleController::class,'store'])->name('artikel.store');
 Route::get('/artikel/{article}/ubah',[ArticleController::class,'edit'])->name('artikel.edit');
 Route::put('/artikel/{article}',[ArticleController::class,'update'])->name('artikel.update');
 Route::delete('/artikel/{article}',[ArticleController::class,'destroy'])->name('artikel.destroy');
 Route::post('/artikel/{article}/suka',[ArticleController::class,'like'])->name('suka');
 Route::post('/artikel/{article}/simpan',[ArticleController::class,'bookmark'])->name('simpan');
 Route::post('/artikel/{article}/sematkan',[ArticleController::class,'pin'])->name('sematkan');
 Route::post('/artikel/{article}/progres',[ArticleController::class,'progress'])->name('progres');
 Route::post('/artikel/{article}/komentar',[CommentController::class,'store'])->name('komentar');
 Route::delete('/komentar/{comment}',[CommentController::class,'destroy'])->name('komentar.hapus');
 Route::post('/komentar/{comment}/setujui',[CommentController::class,'approve'])->name('komentar.setujui');
 Route::post('/unggah',[UploadController::class,'image'])->name('unggah');
 Route::post('/laporan',[ReportController::class,'store'])->name('laporan');

 Route::get('/bacaan',[LibraryController::class,'index'])->name('bacaan');
 Route::post('/koleksi',[LibraryController::class,'store'])->name('koleksi');
 Route::post('/koleksi/{koleksi}/artikel/{article}',[LibraryController::class,'toggle'])->name('koleksi.toggle');
 Route::post('/koleksi/{koleksi}/publik',[LibraryController::class,'publik'])->name('koleksi.publik');
 Route::delete('/koleksi/{koleksi}',[LibraryController::class,'destroy'])->name('koleksi.hapus');
 Route::get('/aktivitas',[ActivityController::class,'index'])->name('aktivitas');
 Route::get('/langganan',[SubscriptionController::class,'index'])->name('langganan');
 Route::post('/langganan/batal',[SubscriptionController::class,'cancel'])->name('plus.batal');
 Route::post('/tarik-saldo',[SubscriptionController::class,'withdraw'])->name('tarik');

 Route::get('/pengaturan/{menu?}',[SettingsController::class,'index'])->name('pengaturan');
 Route::put('/pengaturan',[SettingsController::class,'prefs'])->name('pengaturan.simpan');
 Route::put('/pengaturan/akun/email',[SettingsController::class,'email'])->name('akun.email');
 Route::put('/pengaturan/akun/sandi',[SettingsController::class,'sandi'])->name('akun.sandi');
 Route::post('/pengaturan/akun/verifikasi',[SettingsController::class,'verify'])->name('akun.verifikasi');
 Route::delete('/pengaturan/akun/sesi',[SettingsController::class,'endSessions'])->name('akun.sesi.semua');
 Route::delete('/pengaturan/akun/sesi/{id}',[SettingsController::class,'endSession'])->name('akun.sesi');
 Route::post('/pengaturan/akun/nonaktifkan',[SettingsController::class,'deactivate'])->name('akun.nonaktif');
 Route::delete('/pengaturan/akun',[SettingsController::class,'destroy'])->name('akun.hapus');
 Route::get('/pengaturan-data/unduh',[SettingsController::class,'export'])->name('data.unduh');
 Route::post('/umpan-balik',[SettingsController::class,'feedback'])->middleware('throttle:5,1')->name('umpan.kirim');
 Route::get('/verifikasi/{id}/{hash}',function(EmailVerificationRequest $r){ $r->fulfill(); return redirect()->route('pengaturan','akun')->with('ok','Email terverifikasi'); })->middleware('signed')->name('verification.verify');

 Route::post('/pembayaran',[PaymentController::class,'store'])->name('pembayaran.kirim');
 Route::get('/bukti/{payment}',[PaymentController::class,'proof'])->name('pembayaran.bukti');
 Route::get('/kwitansi/{payment}',[PaymentController::class,'receipt'])->name('pembayaran.kwitansi');

 Route::prefix('admin')->middleware(AdminOnly::class)->name('admin.')->group(function(){
  Route::get('/',[ModerationController::class,'index'])->name('index');
  Route::post('/artikel/{article}/sembunyikan',[ModerationController::class,'hideArticle'])->name('artikel');
  Route::post('/artikel/{article}/pilihan',[ModerationController::class,'feature'])->name('pilihan');
  Route::post('/komentar/{comment}/sembunyikan',[ModerationController::class,'hideComment'])->name('komentar');
  Route::post('/akun/{user}/blokir',[ModerationController::class,'blockUser'])->name('akun');
  Route::post('/penarikan/{payout}',[ModerationController::class,'payout'])->name('bayar');
  Route::post('/pembayaran/{payment}',[ModerationController::class,'payment'])->name('pembayaran');
  Route::post('/umpan-balik/{feedback}',[ModerationController::class,'feedback'])->name('umpan');
  Route::get('/lampiran/{feedback}',[ModerationController::class,'attachment'])->name('lampiran');
  Route::post('/laporan/{report}/selesai',[ModerationController::class,'resolve'])->name('laporan');
 });
});
});
