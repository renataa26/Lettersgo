<h2>{{ __('Kelola Minat') }}</h2><p class="text-muted">{{ __('Kategori tulisan dan rekomendasi bacaan.') }}</p>
<form method="POST" action="{{ route('pengaturan.simpan') }}">@csrf @method('PUT')<input type="hidden" name="section" value="minat">
<div class="lg-card mb-3"><h3>Kategori favorit</h3><div class="lg-row">@foreach($cats as $c)<input type="checkbox" class="btn-check" name="interests[]" value="{{ $c }}" id="i{{ $loop->index }}" @checked(in_array($c,$u->setting('minat.interests',[])))><label class="lg-chip" for="i{{ $loop->index }}">{{ $c }}</label>@endforeach</div></div>
<div class="alert alert-info">Penting: pilihan minat adalah salah satu faktor rekomendasi, bukan jaminan bahwa semua artikel yang tampil berasal dari kategori favoritmu. Rekomendasi juga memakai riwayat baca, artikel yang disukai, dan penulis yang kamu ikuti.</div>
<button class="lg-k">{{ __('Simpan') }}</button></form>
