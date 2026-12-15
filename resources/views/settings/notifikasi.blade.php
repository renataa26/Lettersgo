<h2>{{ __('Notifikasi') }}</h2>
<form method="POST" action="{{ route('pengaturan.simpan') }}">@csrf @method('PUT')<input type="hidden" name="section" value="notifikasi">
<button class="visually-hidden" tabindex="-1" aria-hidden="true">{{ __('Simpan') }}</button>
<div class="lg-card lg-notif-card mb-3">
<div class="lg-notif-bar">
<div class="lg-notif-bar-t"><b>{{ __('Atur cepat') }}</b><small>{{ __('Hidupkan atau matikan semua jenis notifikasi sekaligus') }}</small></div>
<div class="lg-seg" role="group" aria-label="{{ __('Atur cepat') }}">
<button type="submit" name="all" value="1"><svg viewBox="0 0 20 20" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m4.5 10.5 3.5 3.5 7.5-8"/></svg><span>{{ __('Aktifkan Semua') }}</span></button>
<button type="submit" name="all" value="0"><svg viewBox="0 0 20 20" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 5l10 10M15 5 5 15"/></svg><span>{{ __('Nonaktifkan Semua') }}</span></button>
</div>
</div>
@foreach(['like'=>__('Like pada artikel dan komentar'),'comment'=>__('Komentar dan balasan'),'follow'=>__('Pengikut baru'),'new_article'=>__('Artikel baru dari penulis yang diikuti'),'subscription'=>__('Langganan dan status pembayaran'),'community'=>__('Aktivitas komunitas (postingan, like, komentar, anggota baru)'),'sound'=>__('Bunyi notifikasi realtime'),'web'=>__('Notifikasi di website (semua jenis)'),'email'=>__('Notifikasi lewat email')] as $k=>$t)
<div class="form-check form-switch py-1"><input class="form-check-input" type="checkbox" name="{{ $k }}" value="1" id="n{{ $k }}" @checked($u->setting('notifikasi.'.$k,$k!=='email'))><label class="form-check-label" for="n{{ $k }}">{{ $t }}</label></div>@endforeach</div>
<div class="lg-notif-save"><button class="lg-k" type="submit">{{ __('Simpan') }}</button></div></form>
