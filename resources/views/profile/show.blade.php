@extends('layouts.app')
@section('title',$user->name)
@section('bodyclass','lg-profile-page')
@section('main')
<div class="lg-cover" @if($user->cover) style="--cv:url('{{ route('media',['path'=>$user->cover]) }}')" @endif></div>
@include('partials.avatar',['u'=>$user,'cls'=>'lg-big'])
<div class="d-flex justify-content-between flex-wrap gap-2 mt-2"><div><h1 class="mb-0">{{ $user->name }}</h1>&#64;{{ $user->username }}@if($user->is_private) {{ __('· Profil privat') }} @endif
@if($user->isBlocked()||$isBlocked)<span class="lg-pill err">{{ __('Diblokir') }}</span>@endif<p class="mt-2 mb-0">{{ $user->bio }}</p>@include('partials.social',['u'=>$user])</div>
<div class="lg-row align-self-start">
@if($self)<a class="lg-o" href="{{ route('profil.edit') }}">{{ __('Pengaturan profil') }}</a>
@else @auth @unless($blockedMe)<form method="POST" action="{{ route('ikuti',$user) }}">@csrf<button class="lg-k">{{ $isFollowing?__('Mengikuti'):'Ikuti' }}</button></form>@endunless @endauth @endif
<button type="button" class="lg-o" data-share="" data-title="{{ $user->name }}" data-copied="{{ __('Tautan disalin') }}">{{ __('Bagikan profil') }}</button>
@auth @unless($self)<form method="POST" action="{{ route('blokir',$user) }}" onsubmit="return confirm('{{ __('Ubah status blokir akun ini?') }}')">@csrf<button class="lg-o">{{ $isBlocked?'Buka blokir':'Blokir' }}</button></form>
<form method="POST" action="{{ route('bisukan',$user) }}">@csrf<button class="lg-o">{{ auth()->user()->mutes()->whereKey($user->id)->exists()?'Bisu dibuka':'Bisukan' }}</button></form>
@include('partials.report',['type'=>'akun','id'=>$user->id])@endunless @endauth</div></div>
@if($self||$user->setting('privasi.show_stats',true))<div class="lg-grid my-3">@foreach([['Pengikut',$followers],[__('Mengikuti'),$following],[__('Pembaca'),$readers],['Like',$likes]] as $s)<div class="lg-card"><h2 class="mb-0">{{ number_format($s[1],0,',','.') }}</h2>{{ $s[0] }}</div>@endforeach</div>@endif
@if($isBlocked)<div class="lg-card lg-blocked-notice">{{ __('Kamu memblokir akun ini. Kontennya disembunyikan.') }}</div>
@elseif($blockedMe)<div class="lg-card">{{ __('Akun ini memblokirmu. Kontennya tidak tersedia.') }}</div>
@elseif(!$canSee)<div class="lg-card">{{ __('Profil ini privat. Ikuti penulis untuk melihat artikelnya.') }}</div>@else
<ul class="nav nav-pills mb-2"><li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#t1">{{ __('Diterbitkan') }}</button></li>
<li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#t2">{{ __('Premium') }}</button></li>
<li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#t5">{{ __('Koleksi') }}</button></li>
@if($self||$user->setting('privasi.show_likes',false))<li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#t6">{{ __('Disukai') }}</button></li>@endif
@if($self)<li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#t4">{{ __('Draf (') }}{{ $drafts->count() }})</button></li>@endif</ul>
@php $tabs=['t1'=>$pub,'t2'=>$pub->where('access','premium'),'t4'=>$drafts]; @endphp
<div class="tab-content">@foreach($tabs as $k=>$list)@continue($k==='t4'&&!$self)
<div class="tab-pane {{ $k==='t1'?'show active':'' }}" id="{{ $k }}">
@forelse($list as $a)@include('partials.card',['a'=>$a->setRelation('user',$user),'hero'=>$loop->odd])
@if($self)<div class="lg-row mb-2"><a class="lg-o" href="{{ route('artikel.edit',$a) }}">{{ __('Edit') }}</a>
@if($a->status==='published')<form method="POST" action="{{ route('sematkan',$a) }}">@csrf<button class="lg-o">{{ $a->pinned?'Lepas sematan':'Sematkan' }}</button></form>@endif
<form method="POST" action="{{ route('artikel.destroy',$a) }}" onsubmit="return confirm('{{ __('Hapus artikel ini?') }}')">@csrf @method('DELETE')<button class="lg-o">{{ __('Hapus') }}</button></form></div>@endif
@empty<p>{{ __('Belum ada artikel.') }}</p>@endforelse</div>@endforeach
<div class="tab-pane" id="t5">@forelse($lists as $k)<div class="lg-card mb-2"><h3>{{ $k->name }}</h3>@foreach($k->articles->filter(fn($x)=>$x->isLive()) as $x)<p class="mb-1"><a class="text-reset" href="{{ route('artikel',$x) }}">{{ $x->title }}</a></p>@endforeach</div>@empty<p>{{ __('Belum ada koleksi publik.') }}</p>@endforelse</div>
@if($self||$user->setting('privasi.show_likes',false))<div class="tab-pane" id="t6">@forelse($liked as $x)@include('partials.card',['a'=>$x,'hero'=>$loop->odd])@empty<p>{{ __('Belum ada artikel yang disukai.') }}</p>@endforelse</div>@endif
</div>@endif
@endsection
