@extends('layouts.app')
@section('title',__('Pengaturan'))
@section('bodyclass',$menu==='pembayaran'?'lg-payment-page':'lg-settings-page')
@section('main')
@if($menu==='pembayaran')<div class="lg-crumb"><a class="lg-backlink" href="{{ route('pengaturan') }}">{{ __('Kembali ke pengaturan') }}</a></div>@else<h1>{{ __('Pengaturan') }}</h1>@endif
<div class="row g-4 mt-1">
@if($menu!=='pembayaran')<div class="col-lg-4"><div class="list-group">
@foreach($menus as $k=>$t)<a class="list-group-item list-group-item-action {{ $k===$menu?'active':'' }}" href="{{ route('pengaturan',$k) }}">{{ __($t) }}</a>@endforeach
<button type="button" class="list-group-item list-group-item-action text-danger" data-bs-toggle="modal" data-bs-target="#keluar">{{ __('Keluar') }}</button></div></div>@endif
<div class="{{ $menu==='pembayaran'?'col-12':'col-lg-8' }}">@include('settings.'.$menu)</div></div>
<div class="modal fade" id="keluar" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content p-3">
<h3>{{ __('Yakin ingin keluar?') }}</h3><p>{{ __('Mengakhiri sesi login pada perangkat saat ini.') }} {{ __('Data profil dan artikelmu tetap tersimpan.') }}</p>
<form method="POST" action="{{ route('logout') }}" class="d-flex gap-2">@csrf<button class="lg-k">{{ __('Ya, keluar') }}</button><button type="button" class="lg-o" data-bs-dismiss="modal">{{ __('Batal') }}</button></form></div></div></div>
@endsection
