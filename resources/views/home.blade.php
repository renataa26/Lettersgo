@extends('layouts.app')
@section('main')
@php $plain=!request('q')&&!request('kategori')&&!request('feed'); @endphp
<h1>{{ auth()->check()?__('Selamat datang kembali, :name',['name'=>explode(' ',auth()->user()->name)[0]]):__('Tulis, baca, dan tumbuh bersama') }}</h1>
<div class="lg-row my-3"><a class="lg-chip text-decoration-none text-reset {{ request('kategori')||request('feed')?'':'on' }}" href="{{ route('home') }}">Semua</a>
@auth<a class="lg-chip text-decoration-none text-reset {{ request('feed')?'on':'' }}" href="{{ route('home',['feed'=>'ikuti']) }}">Diikuti</a>@endauth
@foreach($cats as $c)<a class="lg-chip text-decoration-none text-reset {{ request('kategori')===$c?'on':'' }}" href="{{ route('home',['kategori'=>$c,'q'=>request('q')]) }}">{{ $c }}</a>@endforeach</div>
@if($authors->count())<h2>Penulis</h2><div class="lg-row mb-3">@foreach($authors as $p)<a class="lg-o text-decoration-none" href="{{ route('profil.show',$p) }}">{{ $p->name }} &#64;{{ $p->username }}</a>@endforeach</div>@endif
@if($plain&&$featured)<div class="lg-feat"><div><span class="lg-pill">Pilihan editor</span><h2 class="mt-2">{{ $featured->title }}</h2><p>{{ $featured->subtitle }}</p><a class="lg-k" href="{{ route('artikel',$featured) }}">Baca sekarang</a></div>
<div class="lg-ph" @if($featured->coverUrl()) style="background:url('{{ $featured->coverUrl() }}') center/cover" @endif></div></div>@endif
@if($plain&&$reco->count())<h2>{{ __('Rekomendasi untukmu') }}</h2>@foreach($reco as $a)@include('partials.card',['a'=>$a])@endforeach @endif
<h2 class="mt-3">{{ request('q')?__('Hasil pencarian'):__('Feed terbaru') }}</h2>
@forelse($feed as $a)@include('partials.card',['a'=>$a])@empty<p>Belum ada artikel yang cocok.</p>@endforelse
<div class="mt-3">{{ $feed->links('pagination::bootstrap-5') }}</div>
@endsection
@section('panel')
<h3>{{ __('Sedang trending') }}</h3>@foreach($trending as $a)<p><a href="{{ route('artikel',$a) }}" class="text-reset fw-semibold">{{ $a->title }}</a><br><small>{{ number_format($a->views_count,0,',','.') }} pembaca</small></p>@endforeach
<h3 class="mt-4">{{ __('Komentar komunitas') }}</h3>@foreach($comments as $c)<p><b>{{ $c->user->name }}</b><br>{{ \Illuminate\Support\Str::limit($c->body,90) }}<br><a class="small" href="{{ route('artikel',$c->article) }}">di “{{ \Illuminate\Support\Str::limit($c->article->title,36) }}”</a></p>@endforeach
<h3 class="mt-4">{{ __('Akun untuk diikuti') }}</h3>@foreach($suggest as $s)<div class="d-flex justify-content-between align-items-center mb-2"><a class="text-reset" href="{{ route('profil.show',$s) }}">{{ $s->name }}</a>
@auth<form method="POST" action="{{ route('ikuti',$s) }}">@csrf<button class="lg-o">Ikuti</button></form>@endauth</div>@endforeach
@endsection
