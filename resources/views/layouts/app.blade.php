@php $au=auth()->user(); $th=$au?->setting('tampilan.theme','system')??'system'; @endphp
<!doctype html><html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title','Lettersgo')</title>
<script>(function(){var t='{{ $th }}',d=t==='dark'||(t==='system'&&matchMedia('(prefers-color-scheme: dark)').matches),e=document.documentElement;e.dataset.theme=d?'dark':'light';e.dataset.bsTheme=d?'dark':'light'})()</script>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="{{ asset('css/lettersgo.css') }}" rel="stylesheet"></head>
<body class="lg" data-text="{{ $au?->setting('tampilan.text','md')??'md' }}" data-width="{{ $au?->setting('tampilan.width','medium')??'medium' }}" data-card="{{ $au?->setting('tampilan.card','small')??'small' }}" data-motion="{{ ($au?->setting('tampilan.motion',true)??true)?'on':'off' }}">
<div class="lg-shell">
<nav class="lg-side">
 <a href="{{ route('home') }}" title="{{ __('Home') }}" class="{{ request()->routeIs('home')?'on':'' }}">⌂</a>
 @auth
 <a href="{{ route('profil') }}" title="{{ __('Profil') }}" class="{{ request()->routeIs('profil*')?'on':'' }}">◔</a>
 <a href="{{ route('bacaan') }}" title="{{ __('Bacaan') }}" class="{{ request()->routeIs('bacaan')?'on':'' }}">▤</a>
 <a href="{{ route('aktivitas') }}" title="{{ __('Aktivitas') }}" class="{{ request()->routeIs('aktivitas')?'on':'' }}">♡</a>
 <a href="{{ route('langganan') }}" title="{{ __('Langganan') }}" class="{{ request()->routeIs('langganan')?'on':'' }}">◈</a>
 <a href="{{ route('tulis') }}" title="{{ __('Tulis') }}" class="{{ request()->routeIs('tulis')?'on':'' }}">✎</a>
 <a href="{{ route('pengaturan') }}" title="{{ __('Pengaturan') }}" class="{{ request()->routeIs('pengaturan*')?'on':'' }}">⚙</a>
 @if($au->isAdmin())<a href="{{ route('admin.index') }}" title="{{ __('Moderasi') }}" class="{{ request()->routeIs('admin.*')?'on':'' }}">🛡</a>@endif
 @endauth
</nav>
<header class="lg-top"><b class="lg-logo">Lettersgo</b>
<form action="{{ route('home') }}" class="flex-fill"><input class="lg-search" name="q" value="{{ request('q') }}" placeholder="{{ __('Cari artikel, topik, atau penulis') }}" aria-label="{{ __('Cari artikel, topik, atau penulis') }}"></form>
@auth
<a class="lg-o" href="{{ route('tulis') }}">{{ __('+ Quick write') }}</a>
<a class="lg-o" href="{{ route('aktivitas') }}" aria-label="{{ __('Notifikasi') }}">🔔 {{ $au->activities()->whereNull('read_at')->count() }}</a>
<div class="dropdown"><button class="lg-me border-0" data-bs-toggle="dropdown">@include('partials.avatar',['u'=>$au])<span>{{ $au->name }}</span></button>
<ul class="dropdown-menu dropdown-menu-end"><li><a class="dropdown-item" href="{{ route('profil.edit') }}">{{ __('Ubah profil') }}</a></li>
<li><a class="dropdown-item" href="{{ route('pengaturan') }}">{{ __('Pengaturan') }}</a></li>
<li><form method="POST" action="{{ route('logout') }}">@csrf<button class="dropdown-item">{{ __('Keluar') }}</button></form></li></ul></div>
@else
<a class="lg-o" href="{{ request()->fullUrlWithQuery(['lang'=>app()->getLocale()==='en'?'id':'en']) }}">{{ app()->getLocale()==='en'?'ID':'EN' }}</a>
<a class="lg-o" href="{{ route('login') }}">{{ __('Masuk') }}</a><a class="lg-k" href="{{ route('register') }}">{{ __('Daftar') }}</a>
@endauth
</header>
<div class="lg-body"><main class="lg-main">
@if(session('ok'))<div class="alert alert-success py-2">{{ session('ok') }}</div>@endif
@if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif
@yield('main')</main><aside class="lg-panel">@yield('panel')</aside></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('js')</body></html>
