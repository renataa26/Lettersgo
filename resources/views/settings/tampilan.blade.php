<h2>{{ __('Tampilan') }}</h2>
<form method="POST" action="{{ route('pengaturan.simpan') }}" id="tampilanForm">@csrf @method('PUT')<input type="hidden" name="section" value="tampilan">
@php $o=[['theme',__('Tema tampilan'),['light'=>__('Terang'),'dark'=>__('Gelap'),'system'=>__('Ikuti perangkat')],'light'],
['text',__('Ukuran teks'),['sm'=>__('Kecil'),'md'=>__('Sedang'),'lg'=>__('Besar')],'md'],
['card',__('Jenis tampilan artikel'),['small'=>__('Ringkas (gambar kecil)'),'large'=>__('Gambar sampul besar')],'small'],
['width',__('Lebar halaman membaca'),['narrow'=>__('Sempit'),'medium'=>__('Sedang'),'wide'=>__('Lebar')],'wide']]; @endphp
@foreach($o as $row)<div class="lg-card mb-3"><h3>{{ $row[1] }}</h3>@foreach($row[2] as $v=>$t)
<div class="form-check"><input class="form-check-input" type="radio" name="{{ $row[0] }}" value="{{ $v }}" id="{{ $row[0].$v }}" @checked($u->setting('tampilan.'.$row[0],$row[3])===$v)><label class="form-check-label" for="{{ $row[0].$v }}">{{ $t }}</label></div>@endforeach</div>@endforeach
<div class="lg-card mb-3"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="motion" value="1" id="mo" @checked($u->setting('tampilan.motion',true))><label class="form-check-label" for="mo">{{ __('Animasi dan efek transisi antarhalaman') }}</label></div></div>
<div class="lg-card mb-3 lg-preview"><h3>{{ __('Pratinjau') }}</h3>
 <article class="lg-article"><h4 class="lg-ptitle">{{ __('Menulis Pelan-Pelan di Era Serba Cepat') }}</h4>
 <div class="lg-read"><p>{{ __('Linimasa bergerak cepat, tetapi pikiran yang baik jarang terburu-buru. Esai panjang memberi ruang bagi keraguan, koreksi, dan kejernihan. Teks ini memperlihatkan ukuran huruf dan lebar kolom bacaan yang kamu pilih.') }}</p></div></article></div>
<button class="lg-k">{{ __('Simpan') }}</button></form>
<script>
/* Pratinjau langsung: atribut yang sama dengan yang dipakai situs (data-text, data-width, data-card, data-motion, tema). */
(function(){var f=document.getElementById('tampilanForm'),h=document.documentElement,b=document.body;
 function apply(){var v=function(n){var e=f.querySelector('input[name='+n+']:checked');return e?e.value:null};
  var t=v('text'),w=v('width'),c=v('card'),th=v('theme');
  if(t){h.dataset.text=t;b.dataset.text=t}if(w){h.dataset.width=w;b.dataset.width=w}if(c){h.dataset.card=c;b.dataset.card=c}
  var m=f.querySelector('input[name=motion]').checked?'on':'off';h.dataset.motion=m;b.dataset.motion=m;
  if(th){var d=th==='dark'||(th==='system'&&matchMedia('(prefers-color-scheme: dark)').matches);h.dataset.theme=d?'dark':'light';h.dataset.bsTheme=d?'dark':'light'}}
 f.addEventListener('change',apply);})();
</script>
