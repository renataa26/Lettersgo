<h2>{{ __('Akun') }}</h2>
<div class="lg-card mb-3"><h3>{{ __('Informasi') }}</h3>
<p class="mb-1">{{ __('Email:') }} <b>{{ $u->email }}</b> @if($u->hasVerifiedEmail())<span class="lg-pill">{{ __('Terverifikasi') }}</span>@else<span class="badge text-bg-warning">{{ __('Belum diverifikasi') }}</span>@endif</p>
<p class="mb-0">{{ __('Username:') }} <b>&#64;{{ $u->username }}</b> · <a href="{{ route('profil.edit') }}">{{ __('ubah di pengaturan profil') }}</a></p></div>
<div class="lg-card mb-3"><h3>{{ __('Ubah email') }}</h3><form method="POST" action="{{ route('akun.email') }}">@csrf @method('PUT')
<label>{{ __('Email baru') }}<input class="lg-f" type="email" name="email" required></label><label>{{ __('Kata sandi saat ini') }}<input class="lg-f" type="password" name="password" required></label>
<button class="lg-k">{{ __('Simpan email') }}</button></form></div>
<div class="lg-card mb-3"><h3>{{ __('Ubah kata sandi') }}</h3><form method="POST" action="{{ route('akun.sandi') }}">@csrf @method('PUT')
<label>{{ __('Kata sandi saat ini') }}<input class="lg-f" type="password" name="current" required></label><label>{{ __('Kata sandi baru (min. 8 karakter)') }}<input class="lg-f" type="password" name="password" required minlength="8"></label>
<label>{{ __('Ulangi kata sandi baru') }}<input class="lg-f" type="password" name="password_confirmation" required></label><button class="lg-k">{{ __('Ganti kata sandi') }}</button></form></div>
<div class="lg-card mb-3"><h3>{{ __('Verifikasi akun') }}</h3>@if($u->hasVerifiedEmail())<p class="mb-0">{{ __('Email sudah terverifikasi pada') }} {{ $u->email_verified_at->format('d/m/Y') }}.</p>
@else<p>{{ __('Verifikasi memastikan emailmu aktif dan membantu melindungi akun.') }}</p><form method="POST" action="{{ route('akun.verifikasi') }}">@csrf<button class="lg-o">{{ __('Kirim email verifikasi') }}</button></form>@endif</div>
<div class="lg-card mb-3"><h3>{{ __('Perangkat dan sesi login') }}</h3>
@foreach($sessions as $s)<div class="d-flex justify-content-between align-items-center border-bottom py-2"><div><small>{{ \Illuminate\Support\Str::limit($s->user_agent,70) }}</small><br><small class="text-muted">{{ $s->ip_address }} · {{ \Carbon\Carbon::createFromTimestamp($s->last_activity)->diffForHumans() }}</small></div>
@if($s->id===session()->getId())<span class="lg-pill">{{ __('Perangkat ini') }}</span>@else<form method="POST" action="{{ route('akun.sesi',$s->id) }}">@csrf @method('DELETE')<button class="lg-o">{{ __('Akhiri') }}</button></form>@endif</div>@endforeach
<form method="POST" action="{{ route('akun.sesi.semua') }}" class="mt-2">@csrf @method('DELETE')<button class="lg-o">{{ __('Keluar dari semua perangkat lain') }}</button></form></div>
<div class="lg-card mb-3"><h3>{{ __('Nonaktifkan akun') }}</h3><p>{{ __('Profil dan artikelmu disembunyikan sampai kamu login kembali. Tidak ada data yang dihapus.') }}</p>
<a data-bs-toggle="collapse" href="#nonaktif" class="lg-o">{{ __('Nonaktifkan…') }}</a>
<form id="nonaktif" class="collapse mt-2" method="POST" action="{{ route('akun.nonaktif') }}">@csrf<label>{{ __('Kata sandi') }}<input class="lg-f" type="password" name="password" required></label><button class="lg-o">{{ __('Ya, nonaktifkan akun') }}</button></form></div>
<div class="lg-card border-danger"><h3 class="text-danger">{{ __('Hapus akun') }}</h3><p>{{ __('Akun, artikel, komentar, koleksi, riwayat baca, dan data transaksimu dihapus permanen dan tidak bisa dikembalikan. Tarik saldo penulis terlebih dulu karena saldo tersisa tidak bisa diklaim setelah akun dihapus.') }}</p>
<a data-bs-toggle="collapse" href="#hapus" class="lg-o">{{ __('Hapus akun…') }}</a>
<form id="hapus" class="collapse mt-2" method="POST" action="{{ route('akun.hapus') }}" onsubmit="return confirm('{{ __('Hapus akun secara permanen?') }}')">@csrf @method('DELETE')
<label>{{ __('Kata sandi') }}<input class="lg-f" type="password" name="password" required></label><label>{{ __('Ketik HAPUS untuk konfirmasi') }}<input class="lg-f" name="konfirmasi" required></label><button class="btn btn-danger">{{ __('Hapus akun permanen') }}</button></form></div>
