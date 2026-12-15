@extends('layouts.app')
@section('title',__('Hasil pencarian'))
@section('bodyclass','lg-search-page')
@section('main')
@php
 $total=$articles->count()+$writers->count()+$communities->count()+$posts->count();
 $artUrl=fn($a)=>\Illuminate\Support\Facades\Route::has('artikel.show')?route('artikel.show',$a):url('artikel/'.$a->id);
@endphp
<h1 class="lg-search-h">{{ __('Hasil pencarian') }}</h1>
<form action="{{ route('cari') }}" class="lg-searchf lg-search-main" role="search">@include('partials.icon',['ic'=>'search','sz'=>20])<input name="q" value="{{ $raw }}" placeholder="{{ __('Cari artikel, penulis, atau komunitas...') }}" aria-label="{{ __('Cari artikel, penulis, atau komunitas...') }}" autocomplete="off" autofocus></form>

@if(!$terms)
 <p class="lg-hint">{{ __('Ketik kata kunci untuk mencari artikel, penulis, atau komunitas.') }}</p>
@elseif($total===0)
 <p class="lg-hint">{{ __('Tidak ada hasil untuk') }} “{{ $raw }}”. {{ __('Coba kata kunci lain.') }}</p>
@else
 <p class="lg-hint">{{ $total }} {{ __('hasil untuk') }} “{{ $raw }}”</p>

 @if($articles->isNotEmpty())
 <section class="lg-csec"><div class="lg-sechead"><h2>{{ __('Artikel') }}</h2></div>
  @foreach($articles as $a)
   <a class="lg-act" href="{{ $artUrl($a) }}">@include('partials.avatar',['u'=>$a->user])
    <div><b>{{ $a->title }}</b> <small>· {{ $a->user->name ?? '' }}</small></div></a>
  @endforeach
 </section>
 @endif

 @if($writers->isNotEmpty())
 <section class="lg-csec"><div class="lg-sechead"><h2>{{ __('Penulis') }}</h2></div>
  @foreach($writers as $w)
   <a class="lg-act" href="{{ route('profil.show',$w) }}">@include('partials.avatar',['u'=>$w])
    <div><b>{{ $w->name }}</b> <small>· &#64;{{ $w->username }}</small>
    @if($w->bio)<p>{{ \Illuminate\Support\Str::limit(strip_tags((string)$w->bio),120) }}</p>@endif</div></a>
  @endforeach
 </section>
 @endif

 @if($communities->isNotEmpty())
  @include('communities._row',['title'=>__('Komunitas'),'items'=>$communities,'empty'=>''])
 @endif

 @if($posts->isNotEmpty())
 <section class="lg-csec"><div class="lg-sechead"><h2>{{ __('Postingan komunitas') }}</h2></div>
  @foreach($posts as $p)
   <a class="lg-act" href="{{ route('komunitas.show',$p->community) }}">@include('partials.avatar',['u'=>$p->user])
    <div><b>{{ $p->user->name }}</b> <small>· {{ $p->community->name }}</small>
    <p>{{ \Illuminate\Support\Str::limit(strip_tags((string)$p->body),140) }}</p></div></a>
  @endforeach
 </section>
 @endif
@endif
@endsection
@push('js')<script>
(function(){
 document.querySelectorAll('.lg-csec').forEach(function(sec){
  var tr=sec.querySelector('.lg-crow-track'),nav=sec.querySelector('.lg-crow-nav');
  if(!tr||!nav)return;
  function chk(){nav.hidden=!(tr.scrollWidth>tr.clientWidth+4)}
  nav.addEventListener('click',function(e){var b=e.target.closest('button');if(!b)return;
   tr.scrollBy({left:(+b.dataset.dir)*Math.max(240,tr.clientWidth*.8),behavior:'smooth'})});
  chk();window.addEventListener('resize',chk);window.addEventListener('load',chk);
 });
})();
</script>@endpush
