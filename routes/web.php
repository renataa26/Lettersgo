<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\IntroController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\UploadController;
use App\Http\Middleware\NotBlocked;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rute publik
|--------------------------------------------------------------------------
|
| Rute ini bisa diakses tanpa login. Middleware SetLocale mengatur bahasa
| aplikasi sebelum halaman ditampilkan.
*/

// Notifikasi dari Midtrans harus dapat diterima tanpa sesi login pengguna.
Route::post('/midtrans/notifikasi', [PaymentController::class, 'notification'])
    ->name('midtrans.notifikasi');

Route::middleware(SetLocale::class)->group(function () {
    Route::get('/media/{path}', [MediaController::class, 'show'])->where('path', '.+')->name('media');
    Route::get('/storage/{path}', [MediaController::class, 'show'])->where('path', '.+'); // tautan lama /storage/...
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::view('/tentang', 'about')->name('tentang');
    // Halaman pembuka "Welcome To Lettersgo" (tampil sekali per sesi sebelum beranda).
    Route::get('/selamat-datang', [IntroController::class, 'show'])->name('intro');
    Route::post('/mulai', [IntroController::class, 'start'])->name('intro.mulai');

    // Komunitas: daftar dan detail bisa dilihat tanpa login. "buat" dikecualikan dari slug.
    Route::get('/komunitas', [CommunityController::class, 'index'])->name('komunitas');
    Route::get('/komunitas/{community:slug}', [CommunityController::class, 'show'])
        ->where('community', '(?!buat$)[a-z0-9\-]+')
        ->name('komunitas.show');
    Route::get('/artikel/{article}', [ArticleController::class, 'show'])
        ->whereNumber('article')
        ->name('artikel');
    Route::get('/artikel/{article}/komentar', [CommentController::class, 'index'])
        ->whereNumber('article')
        ->name('komentar.halaman');
    Route::get('/@{user}', [ProfileController::class, 'show'])->name('profil.show');

    // Halaman dan proses autentikasi untuk pengunjung yang belum login.
    Route::middleware('guest')->group(function () {
        Route::view('/masuk', 'auth.login')->name('login');
        Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:6,1');

        Route::get('/lupa-sandi', [PasswordResetController::class, 'request'])->name('password.request');
        Route::post('/lupa-sandi', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
        Route::get('/atur-ulang-sandi/{token}', [PasswordResetController::class, 'form'])->name('password.reset');
        Route::post('/atur-ulang-sandi', [PasswordResetController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
        Route::view('/daftar', 'auth.register')->name('register');
        Route::post('/daftar', [AuthController::class, 'register']);
    });

    /*
    |--------------------------------------------------------------------------
    | Rute pengguna yang sudah login
    |--------------------------------------------------------------------------
    |
    | Middleware auth memastikan pengguna sudah login. NotBlocked mencegah
    | akun yang diblokir mengakses fitur-fitur di dalam grup ini.
    */
    Route::middleware(['auth', NotBlocked::class])->group(function () {
        // Akun dan profil.
        Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
        Route::get('/profil', fn () => redirect()->route('profil.show', auth()->user()))
            ->name('profil');
        Route::get('/profil/ubah', [ProfileController::class, 'edit'])->name('profil.edit');
        Route::put('/profil', [ProfileController::class, 'update'])->name('profil.update');
        Route::post('/ikuti/{user}', [ProfileController::class, 'follow'])->name('ikuti');
        Route::post('/blokir/{user}', [ProfileController::class, 'block'])->name('blokir');
        Route::post('/bisukan/{user}', [SettingsController::class, 'mute'])->name('bisukan');

        // Artikel: membuat, mengubah, menghapus, menyukai, dan menyimpan artikel.
        Route::get('/tulis', [ArticleController::class, 'create'])->name('tulis');
        Route::post('/tulis/autosave', [ArticleController::class, 'autosave'])->name('autosave');
        Route::post('/artikel', [ArticleController::class, 'store'])->name('artikel.store');
        Route::get('/artikel/{article}/ubah', [ArticleController::class, 'edit'])->name('artikel.edit');
        Route::put('/artikel/{article}', [ArticleController::class, 'update'])->name('artikel.update');
        Route::delete('/artikel/{article}', [ArticleController::class, 'destroy'])->name('artikel.destroy');
        Route::post('/artikel/{article}/suka', [ArticleController::class, 'like'])->name('suka');
        Route::post('/artikel/{article}/simpan', [ArticleController::class, 'bookmark'])->name('simpan');
        Route::post('/artikel/{article}/sematkan', [ArticleController::class, 'pin'])->name('sematkan');

        // Komentar dan laporan konten.
        Route::post('/artikel/{article}/komentar', [CommentController::class, 'store'])->name('komentar');
        Route::delete('/komentar/{comment}', [CommentController::class, 'destroy'])->name('komentar.hapus');
        Route::post('/komentar/{comment}/suka', [CommentController::class, 'like'])->name('komentar.suka');
        Route::post('/komentar/{comment}/setujui', [CommentController::class, 'approve'])
            ->name('komentar.setujui');
        Route::post('/laporan', [ReportController::class, 'store'])->name('laporan');

        // Unggah gambar.
        Route::post('/unggah', [UploadController::class, 'image'])->name('unggah');

        // Perpustakaan dan aktivitas membaca.
        Route::get('/bacaan', [LibraryController::class, 'index'])->name('bacaan');
        Route::post('/koleksi', [LibraryController::class, 'store'])->name('koleksi');
        Route::post('/koleksi/{koleksi}/artikel/{article}', [LibraryController::class, 'toggle'])
            ->name('koleksi.toggle');
        Route::post('/koleksi/{koleksi}/publik', [LibraryController::class, 'publik'])
            ->name('koleksi.publik');
        Route::delete('/koleksi/{koleksi}', [LibraryController::class, 'destroy'])->name('koleksi.hapus');
        Route::get('/aktivitas', [ActivityController::class, 'index'])->name('aktivitas');

        // Komunitas: membuat, bergabung, memposting, dan mengelola anggota.
        Route::get('/komunitas/buat', [CommunityController::class, 'create'])->name('komunitas.buat');
        Route::post('/komunitas', [CommunityController::class, 'store'])->name('komunitas.simpan');
        Route::get('/komunitas/{community:slug}/ubah', [CommunityController::class, 'edit'])->name('komunitas.ubah');
        Route::put('/komunitas/{community:slug}', [CommunityController::class, 'update'])->name('komunitas.perbarui');
        Route::delete('/komunitas/{community:slug}', [CommunityController::class, 'destroy'])->name('komunitas.hapus');
        Route::post('/komunitas/{community:slug}/gabung', [CommunityController::class, 'join'])->name('komunitas.gabung');
        Route::delete('/komunitas/{community:slug}/gabung', [CommunityController::class, 'leave'])->name('komunitas.keluar');
        Route::post('/komunitas/{community:slug}/post', [CommunityController::class, 'post'])->name('komunitas.post');
        Route::delete('/komunitas/{community:slug}/post/{post}', [CommunityController::class, 'destroyPost'])->name('komunitas.post.hapus');
        Route::post('/komunitas/{community:slug}/post/{post}/suka', [CommunityController::class, 'like'])->name('komunitas.post.suka');
        Route::post('/komunitas/{community:slug}/post/{post}/komentar', [CommunityController::class, 'comment'])->name('komunitas.post.komentar');
        Route::delete('/komunitas/{community:slug}/komentar/{comment}', [CommunityController::class, 'destroyComment'])->name('komunitas.komentar.hapus');
        Route::put('/komunitas/{community:slug}/anggota/{user}/peran', [CommunityController::class, 'role'])->name('komunitas.peran');
        Route::delete('/komunitas/{community:slug}/anggota/{user}', [CommunityController::class, 'kick'])->name('komunitas.keluarkan');
        Route::put('/komunitas/{community:slug}/lepas-moderator', [CommunityController::class, 'stepDown'])->name('komunitas.lepas');

        // Notifikasi hampir realtime (dipanggil berkala oleh browser).
        Route::get('/notifikasi/segar', [NotificationController::class, 'poll'])
            ->middleware('throttle:60,1')
            ->name('notifikasi.segar');

        // Langganan dan penarikan saldo.
        Route::get('/langganan', [SubscriptionController::class, 'index'])->name('langganan');
        Route::post('/langganan/batal', [SubscriptionController::class, 'cancel'])->name('plus.batal');
        Route::post('/tarik-saldo', [SubscriptionController::class, 'withdraw'])->name('tarik');

        // Pengaturan akun, keamanan, data pribadi, dan masukan pengguna.
        Route::get('/pengaturan/{menu?}', [SettingsController::class, 'index'])->name('pengaturan');
        Route::put('/pengaturan', [SettingsController::class, 'prefs'])->name('pengaturan.simpan');
        Route::put('/pengaturan/akun/email', [SettingsController::class, 'email'])->name('akun.email');
        Route::put('/pengaturan/akun/sandi', [SettingsController::class, 'sandi'])->name('akun.sandi');
        Route::post('/pengaturan/akun/verifikasi', [SettingsController::class, 'verify'])
            ->name('akun.verifikasi');
        Route::delete('/pengaturan/akun/sesi', [SettingsController::class, 'endSessions'])
            ->name('akun.sesi.semua');
        Route::delete('/pengaturan/akun/sesi/{id}', [SettingsController::class, 'endSession'])
            ->name('akun.sesi');
        Route::post('/pengaturan/akun/nonaktifkan', [SettingsController::class, 'deactivate'])
            ->name('akun.nonaktif');
        Route::delete('/pengaturan/akun', [SettingsController::class, 'destroy'])->name('akun.hapus');
        Route::get('/pengaturan-data/unduh', [SettingsController::class, 'export'])->name('data.unduh');
        Route::post('/umpan-balik', [SettingsController::class, 'feedback'])
            ->middleware('throttle:15,1')
            ->name('umpan.kirim');

        // Verifikasi alamat email melalui tautan bertanda tangan (signed URL).
        Route::get('/verifikasi/{id}/{hash}', function (EmailVerificationRequest $request) {
            $request->fulfill();

            return redirect()->route('pengaturan', 'akun')->with('ok', 'Email terverifikasi');
        })->middleware('signed')->name('verification.verify');

        // Pembayaran dan bukti transaksi.
        Route::post('/pembayaran/midtrans', [PaymentController::class, 'checkout'])
            ->middleware('throttle:10,1')
            ->name('pembayaran.midtrans');
        Route::post('/pembayaran/{payment}/status', [PaymentController::class, 'status'])
            ->middleware('throttle:30,1')
            ->name('pembayaran.status');
        Route::get('/bukti/{payment}', [PaymentController::class, 'proof'])->name('pembayaran.bukti');
        Route::get('/kwitansi/{payment}', [PaymentController::class, 'receipt'])->name('pembayaran.kwitansi');
    });
});
