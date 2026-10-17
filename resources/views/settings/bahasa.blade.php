<h2>{{ __('Bahasa dan Terjemahan') }}</h2><p class="text-muted">{{ __('Bahasa antarmuka dan bantuan terjemahan artikel.') }}</p>
<form method="POST" action="{{ route('pengaturan.simpan') }}">@csrf @method('PUT')<input type="hidden" name="section" value="bahasa">
<div class="lg-card mb-3"><h3>{{ __('Bahasa antarmuka') }}</h3>@foreach(['id'=>'Indonesia','en'=>'English'] as $k=>$t)<div class="form-check"><input class="form-check-input" type="radio" name="language" value="{{ $k }}" id="l{{ $k }}" @checked($u->setting('bahasa.language','id')===$k)><label class="form-check-label" for="l{{ $k }}">{{ $t }}</label></div>@endforeach
<small class="text-muted">Mencakup menu, navigasi, beranda, dan halaman Pengaturan. Isi artikel tidak diterjemahkan otomatis.</small></div>
<div class="lg-card mb-3"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="translate_link" value="1" id="tl" @checked($u->setting('bahasa.translate_link',false))><label class="form-check-label" for="tl">Tampilkan tombol Terjemahkan di halaman artikel</label></div>
<small class="text-muted">Tombol membuka Google Translate di tab baru, dan baru berfungsi setelah situs Lettersgo online.</small></div>
<button class="lg-k">{{ __('Simpan') }}</button></form>
