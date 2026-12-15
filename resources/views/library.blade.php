@extends('layouts.app')
@section('bodyclass','lg-library-page')
@section('main')<h1>Bacaan</h1>
<ul class="nav nav-pills my-3">@foreach(['Histori',__('Saran bacaan'),'Tersimpan','Koleksi'] as $i=>$t)<li class="nav-item"><button class="nav-link {{ $i?'':'active' }}" data-bs-toggle="pill" data-bs-target="#b{{ $i }}">{{ $t }}</button></li>@endforeach</ul>
<div class="tab-content">
<div class="tab-pane show active" id="b0">@forelse($history as $h)@include('partials.card',['a'=>$h->article,'hero'=>$loop->odd])@empty<p>{{ __('Belum ada riwayat bacaan.') }}</p>@endforelse</div>
<div class="tab-pane" id="b1">@forelse($reco as $a)@include('partials.card',['a'=>$a,'hero'=>$loop->odd])@empty<p>{{ __('Belum ada saran.') }}</p>@endforelse</div>
<div class="tab-pane" id="b2">@forelse($saved as $a)@include('partials.card',['a'=>$a,'hero'=>$loop->odd])
<form method="POST" action="{{ route('simpan',$a) }}">@csrf<button class="lg-o mb-2">{{ __('Hapus dari tersimpan') }}</button></form>@empty<p>{{ __('Belum ada artikel tersimpan.') }}</p>@endforelse</div>
<div class="tab-pane" id="b3"><form method="POST" action="{{ route('koleksi') }}" class="mb-4" style="max-width:520px">@csrf<input class="lg-f" name="name" required maxlength="60" placeholder="{{ __('mis. To Read, Inspirasi, Belajar Coding') }}"><button class="lg-k">{{ __('Buat koleksi') }}</button></form>
<div class="lg-grid">@forelse($lists as $k)<div class="lg-card"><div class="d-flex justify-content-between"><h3>{{ $k->name }}</h3>
<form method="POST" action="{{ route('koleksi.hapus',$k) }}" onsubmit="return confirm('{{ __('Hapus koleksi?') }}')">@csrf @method('DELETE')<button class="btn btn-link btn-sm p-0 text-muted">{{ __('Hapus') }}</button></form></div>
@forelse($k->articles as $a)<p class="mb-1"><a class="text-reset" href="{{ route('artikel',$a) }}">{{ $a->title }}</a></p>@empty<small class="text-muted">{{ __('Kosong. Tambahkan dari halaman artikel.') }}</small>@endforelse</div>@empty<p>{{ __('Belum ada koleksi.') }}</p>@endforelse</div></div>
</div>@endsection
