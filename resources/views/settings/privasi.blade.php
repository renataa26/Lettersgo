<h2>{{ __('Privasi dan Keamanan') }}</h2>
<form method="POST" action="{{ route('pengaturan.simpan') }}">@csrf @method('PUT')<input type="hidden" name="section" value="privasi">
<div class="lg-card mb-3">@foreach([['is_private',__('Akun privat (artikel hanya terlihat oleh pengikut)'),$u->is_private],['show_stats',__('Tampilkan statistik pengikut dan pembaca di profil'),$u->setting('privasi.show_stats',true)],['show_likes',__('Tampilkan artikel yang saya sukai di profil'),$u->setting('privasi.show_likes',false)]] as $s)
<div class="form-check form-switch py-1"><input class="form-check-input" type="checkbox" name="{{ $s[0] }}" value="1" id="p{{ $s[0] }}" @checked($s[2])><label class="form-check-label" for="p{{ $s[0] }}">{{ $s[1] }}</label></div>@endforeach</div>
<button class="lg-k">{{ __('Simpan') }}</button></form>
<div class="lg-card my-3"><h3>{{ __('Daftar bacaan publik') }}</h3>
@forelse($lists as $k)<div class="d-flex justify-content-between align-items-center border-bottom py-2"><span>{{ $k->name }} <small class="text-muted">{{ $k->is_public?__('Publik'):__('Pribadi') }}</small></span>
<form method="POST" action="{{ route('koleksi.publik',$k) }}">@csrf<button class="lg-o">{{ $k->is_public?__('Jadikan pribadi'):__('Jadikan publik') }}</button></form></div>@empty<p class="mb-0">{{ __('Belum ada koleksi. Buat di menu Bacaan.') }}</p>@endforelse</div>
<div class="lg-card mb-3"><h3>{{ __('Keamanan akun') }}</h3><p class="mb-1">{{ __('Email:') }} {{ $u->hasVerifiedEmail()?'terverifikasi':__('belum diverifikasi') }}</p>
<a class="lg-o" href="{{ route('pengaturan','akun') }}">{{ __('Kata sandi, verifikasi, dan sesi login') }}</a></div>
<div class="lg-card"><h3>{{ __('Data pribadi') }}</h3><p>{{ __('Lettersgo menyimpan nama, username, email, bio, tautan sosial, artikel, komentar, like, simpanan, riwayat baca, riwayat transaksi, serta alamat IP dan jenis browser pada sesi login. Data dipakai untuk menjalankan akun, rekomendasi, pembagian pendapatan, dan keamanan. Kamu bisa mengunduh salinannya atau menghapus akun kapan saja.') }}</p>
<a class="lg-o" href="{{ route('data.unduh') }}">{{ __('Unduh data saya (JSON)') }}</a> <a class="lg-o" href="{{ route('pengaturan','akun') }}">{{ __('Hapus akun') }}</a></div>
