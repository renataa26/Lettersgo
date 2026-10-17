@extends('layouts.app')
@section('title',__('Pengaturan'))
@section('main')
<h1>{{ __('Pengaturan') }}</h1>
<div class="row g-4 mt-1"><div class="col-lg-4"><div class="list-group">
@foreach($menus as $k=>$t)<a class="list-group-item list-group-item-action {{ $k===$menu?'active':'' }}" href="{{ route('pengaturan',$k) }}">{{ __($t) }}</a>@endforeach
<button type="button" class="list-group-item list-group-item-action text-danger" data-bs-toggle="modal" data-bs-target="#keluar">{{ __('Keluar') }}</button></div></div>
<div class="col-lg-8">@include('settings.'.$menu)</div></div>
<div class="modal fade" id="keluar" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content p-3">
<h3>{{ __('Yakin ingin keluar?') }}</h3><p>{{ __('Mengakhiri sesi login pada perangkat saat ini.') }} Data profil dan artikelmu tetap tersimpan.</p>
<form method="POST" action="{{ route('logout') }}" class="d-flex gap-2">@csrf<button class="lg-k">{{ __('Ya, keluar') }}</button><button type="button" class="lg-o" data-bs-dismiss="modal">{{ __('Batal') }}</button></form></div></div></div>
@endsection
