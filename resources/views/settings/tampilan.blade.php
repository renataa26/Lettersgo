<h2>{{ __('Tampilan') }}</h2><p class="text-muted">{{ __('Tema, ukuran teks, dan kenyamanan membaca.') }}</p>
<form method="POST" action="{{ route('pengaturan.simpan') }}">@csrf @method('PUT')<input type="hidden" name="section" value="tampilan">
@php $o=[['theme',__('Tema tampilan'),['light'=>__('Terang'),'dark'=>__('Gelap'),'system'=>__('Ikuti perangkat')],'system'],
['text',__('Ukuran teks'),['sm'=>__('Kecil'),'md'=>__('Sedang'),'lg'=>__('Besar')],'md'],
['card','Jenis tampilan artikel',['small'=>'Ringkas (gambar kecil)','large'=>'Gambar sampul besar'],'small'],
['width','Lebar halaman membaca',['narrow'=>'Sempit','medium'=>'Sedang','wide'=>'Lebar'],'medium']]; @endphp
@foreach($o as $row)<div class="lg-card mb-3"><h3>{{ $row[1] }}</h3>@foreach($row[2] as $v=>$t)
<div class="form-check"><input class="form-check-input" type="radio" name="{{ $row[0] }}" value="{{ $v }}" id="{{ $row[0].$v }}" @checked($u->setting('tampilan.'.$row[0],$row[3])===$v)><label class="form-check-label" for="{{ $row[0].$v }}">{{ $t }}</label></div>@endforeach</div>@endforeach
<div class="lg-card mb-3"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="motion" value="1" id="mo" @checked($u->setting('tampilan.motion',true))><label class="form-check-label" for="mo">Animasi dan efek transisi antarhalaman</label></div></div>
<button class="lg-k">{{ __('Simpan') }}</button></form>
