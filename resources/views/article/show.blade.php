@extends('layouts.app')
@section('title',$article->title)
@section('bodyclass','lg-reading')
@section('main')
<div class="lg-crumb"><a href="{{ route('home') }}">&lsaquo; {{ __('Beranda') }}</a>@if(filled($article->category))<span>/</span><b>{{ __($article->category) }}</b>@endif</div>
<article class="lg-acard lg-article">
<div class="lg-arttop">@if(filled($article->category))<span class="lg-cat">{{ __($article->category) }}</span>@endif @if($article->requiresPlus())<span class="lg-star" title="Artikel Premium" aria-label="Artikel Premium">✦</span>@endif
@if(auth()->user()?->setting('bahasa.translate_link',false))<div class="lg-tr notranslate" translate="no" id="lgTr" data-lang="{{ app()->getLocale() }}"><span id="lgTrLbl">{{ __('Terjemahkan') }}</span><button type="button" class="lg-sw" id="lgTrSw" role="switch" aria-checked="false" aria-labelledby="lgTrLbl"><i></i></button></div>@endif</div>
@if($article->hidden_at)<span class="lg-pill err">{{ __('Disembunyikan sementara oleh sistem') }}</span>@endif
<h1>{{ $article->title }}</h1>@if($article->subtitle)<p class="lg-subtitle">{{ $article->subtitle }}</p>@endif
@if($article->coverUrl())<div class="lg-acover"><img src="{{ $article->coverUrl() }}" alt=""></div>@endif
<div class="lg-ameta"><a href="{{ route('profil.show',$article->user) }}" class="au">@include('partials.avatar',['u'=>$article->user])<span>{{ $article->user->name }}<small>{{ $article->reading_time }} {{ __('menit baca') }}</small></span></a>
@auth @unless($owner)<form method="POST" action="{{ route('ikuti',$article->user) }}">@csrf<button class="lg-o">{{ $following?__('Mengikuti'):__('Ikuti') }}</button></form>@endunless @endauth
<span class="st">{{ number_format($readers,0,',','.') }} {{ __('pembaca') }} &nbsp;&middot;&nbsp; {{ $likes }} {{ __('suka') }}</span></div>
@if($locked)<div class="lg-locked-note my-3" role="status"><h3>✦ {{ __('Artikel terkunci') }}</h3><p>{{ __('Langganan Plus untuk membacanya.') }}</p><a class="lg-k" href="{{ route('langganan') }}">{{ __('Berlangganan Plus') }}</a></div>
@else<div class="lg-read" id="isi">{!! $article->body !!}</div>@endif
<div class="lg-actions2">
@unless($locked)@guest<a class="lg-o lg-ico" href="{{ route('komentar.halaman',$article) }}">@include('partials.icon',['ic'=>'comment','sz'=>17]){{ __('Komentar') }} {{ $commentCount }}</a>@endguest
@auth
<form method="POST" action="{{ route('suka',$article) }}">@csrf<button class="lg-o lg-ico {{ $liked?'on':'' }}">@include('partials.icon',['ic'=>'heart','sz'=>17,'cl'=>$liked?'fill':'']){{ $liked?__('Batal suka'):__('Suka') }} {{ $likes }}</button></form>
<a class="lg-o lg-ico" href="{{ route('komentar.halaman',$article) }}">@include('partials.icon',['ic'=>'comment','sz'=>17]){{ __('Komentar') }} {{ $commentCount }}</a>
<form method="POST" action="{{ route('simpan',$article) }}">@csrf<button class="lg-o lg-ico {{ $saved?'on':'' }}">@include('partials.icon',['ic'=>'bookmark','sz'=>17,'cl'=>$saved?'fill':'']){{ $saved?__('Tersimpan'):__('Simpan') }}</button></form>
<div class="dropdown"><button class="lg-o lg-ico" data-bs-toggle="dropdown">@include('partials.icon',['ic'=>'collection','sz'=>17]){{ __('Koleksi') }}</button><div class="dropdown-menu lg-pop">
@forelse(auth()->user()->collections as $k)<form method="POST" action="{{ route('koleksi.toggle',[$k,$article]) }}">@csrf<button class="dropdown-item">{{ $k->name }}</button></form>@empty<span class="dropdown-item-text">{{ __('Buat koleksi di halaman Bacaan') }}</span>@endforelse</div></div>
@endauth
@endunless
<button class="lg-o lg-ico" data-copied="{{ __('Tautan disalin') }}" onclick="navigator.clipboard.writeText(location.href);this.querySelector('.lbl').textContent=this.dataset.copied">@include('partials.icon',['ic'=>'link','sz'=>17])<span class="lbl">{{ __('Salin tautan') }}</span></button>
<button type="button" class="lg-o lg-ico" data-share="{{ url()->current() }}" data-title="{{ $article->title }}" data-copied="{{ __('Tautan disalin') }}">@include('partials.icon',['ic'=>'share','sz'=>17]){{ __('Bagikan') }}</button>
@if($owner)<a class="lg-o lg-ico" href="{{ route('artikel.edit',$article) }}">@include('partials.icon',['ic'=>'edit','sz'=>17]){{ __('Edit') }}</a>@endif
</div>
<div class="lg-reportline">@auth @unless($owner)@include('partials.report',['type'=>'artikel','id'=>$article->id,'link'=>true])@endunless
@else<a class="lg-rep-link" href="{{ route('login') }}">{{ __('Laporkan') }}</a>@endauth</div>

</article>
<div class="lg-discussion">
@auth @unless($owner) @unless($locked)
<section class="lg-cbox yellow"><h3>{{ __('Feedback untuk penulis') }}</h3>
<form method="POST" action="{{ route('komentar',$article) }}">@csrf<input type="hidden" name="feedback" value="1"><textarea class="lg-f" name="body" rows="3" required maxlength="2000" placeholder="{{ __('Apa yang membantu atau perlu diperbaiki?') }}"></textarea><button class="lg-k">{{ __('Kirim feedback') }}</button></form></section>
@endunless @endunless @endauth
@if(!$locked&&$owner&&$feedback->count())<section class="lg-cbox yellow"><h3>{{ __('Feedback pembaca') }}</h3>@foreach($feedback as $f)<p><b>{{ $f->user->name }}</b><br>{{ $f->body }}</p>@endforeach</section>@endif
</div>
@if($more->count())<h3 class="lg-more2">{{ __('Artikel lain dari') }} {{ $article->user->name }}</h3>@foreach($more as $a)@include('partials.card',['a'=>$a,'hero'=>$loop->odd])@endforeach @endif
@endsection
@if(auth()->user()?->setting('bahasa.translate_link',false))
@push('js')
<div id="google_translate_element" class="notranslate" translate="no" aria-hidden="true"></div>
<script>
/* Terjemahan otomatis di halaman: memakai widget Google Website Translator yang berjalan di browser,
   jadi tetap bisa dipakai di localhost (berbeda dengan translate.google.com/translate?u=... yang
   gagal karena Google tidak bisa membuka alamat lokal). */
(function(){
 var sw=document.getElementById('lgTrSw'),box=document.getElementById('lgTr');if(!sw||!box)return;
 var T=box.dataset.lang||'id',KEY='lgTranslate',loaded=false;
 function lock(){['.lg-top','.lg-side','.lg-footer','.lg-panel','.lg-discussion','.lg-arttop','.lg-actions2','.lg-reportline','.lg-more2','.lg-banner'].forEach(function(q){document.querySelectorAll(q).forEach(function(e){e.classList.add('notranslate');e.setAttribute('translate','no')})})}
 function setCookie(v){var c='googtrans='+(v?'/auto/'+T:'')+';path=/'+(v?'':';expires=Thu, 01 Jan 1970 00:00:00 GMT');document.cookie=c;
  if(!v&&location.hostname.indexOf('.')>-1){document.cookie='googtrans=;path=/;domain='+location.hostname+';expires=Thu, 01 Jan 1970 00:00:00 GMT';document.cookie='googtrans=;path=/;domain=.'+location.hostname+';expires=Thu, 01 Jan 1970 00:00:00 GMT'}}
 function applyTarget(remaining){var select=document.querySelector('#google_translate_element select.goog-te-combo');
  if(!select||!Array.from(select.options).some(function(o){return o.value===T})){if(remaining>0)setTimeout(function(){applyTarget(remaining-1)},250);return}
  select.value=T;select.dispatchEvent(new Event('change',{bubbles:true}))}
 function load(){if(loaded)return;loaded=true;window.lgTrInit=function(){new google.translate.TranslateElement({pageLanguage:'auto',includedLanguages:'id,en',autoDisplay:false},'google_translate_element');applyTarget(20)};
  var s=document.createElement('script');s.src='https://translate.google.com/translate_a/element.js?cb=lgTrInit';s.async=true;s.onerror=function(){loaded=false;sw.setAttribute('aria-checked','false');try{localStorage.removeItem(KEY)}catch(e){}};document.head.appendChild(s)}
 function on(){sw.setAttribute('aria-checked','true');try{localStorage.setItem(KEY,'1')}catch(e){}lock();setCookie(true);load();applyTarget(20)}
 function off(){try{localStorage.removeItem(KEY)}catch(e){}setCookie(false);location.reload()}
 sw.addEventListener('click',function(){sw.getAttribute('aria-checked')==='true'?off():on()});
 var saved=false;try{saved=localStorage.getItem(KEY)==='1'}catch(e){}
 if(saved)on();
})();
</script>
@endpush
@endif
