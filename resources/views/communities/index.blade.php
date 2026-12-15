@extends('layouts.app')
@section('title',__('Komunitas'))
@section('bodyclass','lg-communities')
@section('main')
<div class="lg-comhead"><div><h1>{{ __('Komunitas') }}</h1><p class="lg-sub">{{ __('Temukan ruang untuk menulis dan membaca bersama.') }}</p></div>
 <a class="lg-k lg-newcom" href="{{ route('komunitas.buat') }}">@include('partials.icon',['ic'=>'plus','sz'=>17]){{ __('Buat komunitas') }}</a></div>

{{-- 1. Komunitas yang diikuti: paling atas --}}
@auth
 @include('communities._row',['title'=>__('Komunitas yang kamu ikuti'),'items'=>$joined,'empty'=>e(__('Kamu belum bergabung ke komunitas mana pun.'))])
@else
 <section class="lg-csec"><div class="lg-sechead"><h2>{{ __('Komunitas yang kamu ikuti') }}</h2></div>
 <p class="lg-hint"><a href="{{ route('login') }}">{{ __('Masuk') }}</a> {{ __('untuk melihat komunitas yang kamu ikuti.') }}</p></section>
@endauth

{{-- 2. Rekomendasi komunitas --}}
@include('communities._row',['title'=>__('Rekomendasi komunitas'),'items'=>$recommended,'empty'=>e(__('Belum ada komunitas. Jadilah yang pertama membuatnya.'))])

{{-- 3. Populer --}}
@include('communities._row',['title'=>__('Komunitas populer'),'items'=>$popular,'empty'=>e(__('Belum ada komunitas. Jadilah yang pertama membuatnya.'))])

{{-- 4. Berdasarkan kategori --}}
<section class="lg-csec" id="kategori">
 <div class="lg-sechead"><h2>{{ __('Komunitas berdasarkan kategori') }}</h2><div class="lg-crow-nav" hidden><button type="button" data-dir="-1" aria-label="{{ __('Geser ke kiri') }}">&lsaquo;</button><button type="button" data-dir="1" aria-label="{{ __('Geser ke kanan') }}">&rsaquo;</button></div></div>
 <div class="lg-chips">
  <a class="lg-chip {{ $cat?'':'on' }}" href="{{ route('komunitas') }}#kategori">{{ __('Semua') }}</a>
  @foreach($cats as $k)<a class="lg-chip {{ $cat===$k?'on':'' }}" href="{{ route('komunitas',['kategori'=>$k]) }}#kategori">{{ __($k) }}</a>@endforeach
 </div>
 @if($byCat->isEmpty())<p class="lg-hint">{{ __('Belum ada komunitas di kategori ini.') }}</p>
 @else<div class="lg-crow"><div class="lg-crow-track" tabindex="0">@foreach($byCat as $c)@include('communities._card',['c'=>$c])@endforeach</div></div>@endif
</section>

{{-- 5. Aktivitas terbaru --}}
<section class="lg-csec"><div class="lg-sechead"><h2>{{ __('Aktivitas komunitas terbaru') }}</h2></div>
 @forelse($latest as $p)
  <a class="lg-act" href="{{ route('komunitas.show',$p->community) }}">@include('partials.avatar',['u'=>$p->user])
   <div><b>{{ $p->user->name }}</b> <small>· {{ $p->community->name }} · {{ $p->created_at->diffForHumans() }}</small>
   <p>{{ \Illuminate\Support\Str::limit(strip_tags((string)$p->body),140) }}</p></div></a>
 @empty<p class="lg-hint">{{ __('Belum ada aktivitas.') }}</p>@endforelse
</section>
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
