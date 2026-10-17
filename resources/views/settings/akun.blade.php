<h2>{{ __('Akun') }}</h2><p class="text-muted">{{ __('Informasi akun, email, kata sandi, dan keamanan login.') }}</p>
<div class="lg-card mb-3"><h3>Informasi</h3>
<p class="mb-1">Email: <b>{{ $u->email }}</b> @if($u->hasVerifiedEmail())<span class="lg-pill">Terverifikasi</span>@else<span class="badge text-bg-warning">Belum diverifikasi</span>@endif</p>
<p class="mb-0">Username: <b>&#64;{{ $u->username }}</b> · <a href="{{ route('profil.edit') }}">ubah di pengaturan profil</a></p></div>
<div class="lg-card mb-3"><h3>Ubah email</h3><form method="POST" action="{{ route('akun.email') }}">@csrf @method('PUT')
<label>Email baru<input class="lg-f" type="email" name="email" required></label><label>Kata sandi saat ini<input class="lg-f" type="password" name="password" required></label>
<button class="lg-k">Simpan email</button></form><small class="text-muted">Setelah diganti, email baru perlu diverifikasi ulang.</small></div>
<div class="lg-card mb-3"><h3>Ubah kata sandi</h3><form method="POST" action="{{ route('akun.sandi') }}">@csrf @method('PUT')
<label>Kata sandi saat ini<input class="lg-f" type="password" name="current" required></label><label>Kata sandi baru (min. 8 karakter)<input class="lg-f" type="password" name="password" required minlength="8"></label>
<label>Ulangi kata sandi baru<input class="lg-f" type="password" name="password_confirmation" required></label><button class="lg-k">Ganti kata sandi</button></form></div>
<div class="lg-card mb-3"><h3>Login Google</h3><p class="mb-0">Tidak terhubung. Login dengan Google belum diaktifkan di Lettersgo. Jika nanti tersedia, kata sandi Google tetap dikelola oleh Google dan tidak pernah diminta atau disimpan oleh Lettersgo.</p></div>
<div class="lg-card mb-3"><h3>Verifikasi akun</h3>@if($u->hasVerifiedEmail())<p class="mb-0">Email sudah terverifikasi pada {{ $u->email_verified_at->format('d/m/Y') }}.</p>
@else<p>Verifikasi memastikan emailmu aktif dan membantu melindungi akun.</p><form method="POST" action="{{ route('akun.verifikasi') }}">@csrf<button class="lg-o">Kirim email verifikasi</button></form>@endif</div>
<div class="lg-card mb-3"><h3>Perangkat dan sesi login</h3>
@if(config('session.driver')!=='database')<p class="text-muted mb-0">Daftar sesi tersedia jika SESSION_DRIVER=database di file .env.</p>@else
@foreach($sessions as $s)<div class="d-flex justify-content-between align-items-center border-bottom py-2"><div><small>{{ \Illuminate\Support\Str::limit($s->user_agent,70) }}</small><br><small class="text-muted">{{ $s->ip_address }} · {{ \Carbon\Carbon::createFromTimestamp($s->last_activity)->diffForHumans() }}</small></div>
@if($s->id===session()->getId())<span class="lg-pill">Perangkat ini</span>@else<form method="POST" action="{{ route('akun.sesi',$s->id) }}">@csrf @method('DELETE')<button class="lg-o">Akhiri</button></form>@endif</div>@endforeach
<form method="POST" action="{{ route('akun.sesi.semua') }}" class="mt-2">@csrf @method('DELETE')<button class="lg-o">Keluar dari semua perangkat lain</button></form>@endif</div>
<div class="lg-card mb-3"><h3>Nonaktifkan akun</h3><p>Profil dan artikelmu disembunyikan sampai kamu login kembali. Tidak ada data yang dihapus.</p>
<a data-bs-toggle="collapse" href="#nonaktif" class="lg-o">Nonaktifkan…</a>
<form id="nonaktif" class="collapse mt-2" method="POST" action="{{ route('akun.nonaktif') }}">@csrf<label>Kata sandi<input class="lg-f" type="password" name="password" required></label><button class="lg-o">Ya, nonaktifkan akun</button></form></div>
<div class="lg-card border-danger"><h3 class="text-danger">Hapus akun</h3><p>Akun, artikel, komentar, koleksi, riwayat baca, dan data transaksimu dihapus permanen dan tidak bisa dikembalikan. Tarik saldo penulis terlebih dulu karena saldo tersisa tidak bisa diklaim setelah akun dihapus.</p>
<a data-bs-toggle="collapse" href="#hapus" class="lg-o">Hapus akun…</a>
<form id="hapus" class="collapse mt-2" method="POST" action="{{ route('akun.hapus') }}" onsubmit="return confirm('Hapus akun secara permanen?')">@csrf @method('DELETE')
<label>Kata sandi<input class="lg-f" type="password" name="password" required></label><label>Ketik HAPUS untuk konfirmasi<input class="lg-f" name="konfirmasi" required></label><button class="btn btn-danger">Hapus akun permanen</button></form></div>
