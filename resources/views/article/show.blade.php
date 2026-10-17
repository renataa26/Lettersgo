@extends('layouts.app')
@section('title',$article->title)
@section('main')
<span class="lg-pill">{{ $article->category }}</span>
@if($article->hidden_at)<span class="lg-pill" style="background:#fde2e2;color:#7f1d1d">Disembunyikan moderator</span>@endif
<h1 class="mt-2">{{ $article->title }}</h1><p style="font:18px Georgia,serif">{{ $article->subtitle }}</p>
<div class="d-flex gap-3 align-items-center flex-wrap"><a href="{{ route('profil.show',$article->user) }}" class="d-flex gap-2 align-items-center text-reset text-decoration-none fw-bold">@include('partials.avatar',['u'=>$article->user]){{ $article->user->name }}</a>
@auth @unless($owner)<form method="POST" action="{{ route('ikuti',$article->user) }}">@csrf<button class="lg-o">{{ $following?'Mengikuti':'Ikuti' }}</button></form>@endunless @endauth
<span class="lg-meta"><span>{{ $article->reading_time }} menit baca</span><span>{{ number_format($readers,0,',','.') }} pembaca</span><span>{{ $likes }} suka</span></span></div>
@if($article->coverUrl())<img class="my-3 rounded" style="max-width:100%;max-height:340px" src="{{ $article->coverUrl() }}" alt="">@endif
@if($locked)<div class="lg-lock lg-read my-3">{{ \Illuminate\Support\Str::limit(strip_tags($article->body),350) }}</div>
<div class="lg-card" style="max-width:620px"><h3>Artikel khusus Plus</h3><p>Berlangganan Plus untuk membaca sampai habis dan mendukung penulis.</p><a class="lg-k" href="{{ route('langganan') }}">Lihat paket Plus</a></div>
@else<div class="my-3 lg-read" id="isi">{!! $article->body !!}</div>@endif
<div class="lg-row my-3">
@auth
<form method="POST" action="{{ route('suka',$article) }}">@csrf<button class="lg-o">{{ $liked?'♥ Batal suka':'♡ Suka' }} {{ $likes }}</button></form>
<form method="POST" action="{{ route('simpan',$article) }}">@csrf<button class="lg-o">{{ $saved?'Tersimpan':'Simpan' }}</button></form>
<div class="dropdown"><button class="lg-o" data-bs-toggle="dropdown">+ Koleksi</button><div class="dropdown-menu">
@forelse(auth()->user()->collections as $k)<form method="POST" action="{{ route('koleksi.toggle',[$k,$article]) }}">@csrf<button class="dropdown-item">{{ $k->name }}</button></form>@empty<span class="dropdown-item-text">Buat koleksi di halaman Bacaan</span>@endforelse</div></div>
@endauth
<button class="lg-o" onclick="navigator.clipboard.writeText(location.href);this.textContent='Tautan disalin'">Salin tautan</button>
<a class="lg-o" target="_blank" rel="noopener" href="https://wa.me/?text={{ urlencode($article->title.' '.url()->current()) }}">Bagikan</a>
@if(auth()->user()?->setting('bahasa.translate_link',false))<a class="lg-o" target="_blank" rel="noopener" href="https://translate.google.com/translate?sl=auto&tl={{ app()->getLocale() }}&u={{ urlencode(url()->current()) }}">Terjemahkan</a>@endif
@if($owner||auth()->user()?->isAdmin())<a class="lg-o" href="{{ route('artikel.edit',$article) }}">Edit</a>@endif
@include('partials.report',['type'=>'artikel','id'=>$article->id])</div>
@if($more->count())<h3>Artikel lain dari {{ $article->user->name }}</h3>@foreach($more as $a)@include('partials.card',['a'=>$a])@endforeach @endif
@endsection
@section('panel')
<h3>Komentar</h3>
@auth @if($article->comments_on)<form method="POST" action="{{ route('komentar',$article) }}">@csrf<textarea class="lg-f" name="body" rows="2" required maxlength="2000" placeholder="Tulis komentar"></textarea><button class="lg-k">Kirim</button></form>@else<p class="text-muted">Komentar dinonaktifkan penulis.</p>@endif
@else<p><a href="{{ route('login') }}">Masuk</a> untuk berkomentar.</p>@endauth
<div class="mt-3">@foreach($comments as $c)@include('partials.comment',['c'=>$c,'article'=>$article])@endforeach</div>
@auth @unless($owner)<h3 class="mt-3">Feedback untuk penulis</h3><p class="small text-muted">Dikirim pribadi, hanya dibaca penulis.</p>
<form method="POST" action="{{ route('komentar',$article) }}">@csrf<input type="hidden" name="feedback" value="1"><textarea class="lg-f" name="body" rows="3" required maxlength="2000" placeholder="Apa yang membantu atau perlu diperbaiki?"></textarea><button class="lg-o">Kirim feedback</button></form>@endunless @endauth
@if($owner&&$feedback->count())<h3 class="mt-3">Feedback pembaca</h3>@foreach($feedback as $f)<p><b>{{ $f->user->name }}</b><br>{{ $f->body }}</p>@endforeach @endif
@endsection
@push('js')@auth<script>let t;addEventListener('scroll',()=>{clearTimeout(t);t=setTimeout(()=>{const p=Math.round(100*(scrollY+innerHeight)/document.documentElement.scrollHeight);
fetch('{{ route('progres',$article) }}',{method:'POST',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content,'Content-Type':'application/json'},body:JSON.stringify({progress:p})})},1500)});
document.querySelector('.lg-main').addEventListener('scroll',e=>{const m=e.target;clearTimeout(t);t=setTimeout(()=>fetch('{{ route('progres',$article) }}',{method:'POST',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content,'Content-Type':'application/json'},body:JSON.stringify({progress:Math.round(100*(m.scrollTop+m.clientHeight)/m.scrollHeight)})}),1500)});</script>@endauth @endpush
