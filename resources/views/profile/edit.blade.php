@extends('layouts.app')
@section('title','Pengaturan profil')
@section('main')<div style="max-width:640px"><h1>Pengaturan profil</h1>
<form method="POST" action="{{ route('profil.update') }}" enctype="multipart/form-data">@csrf @method('PUT')
<div class="lg-card mb-3"><h3>Foto dan sampul</h3>
<div class="d-flex align-items-center gap-3 mb-2">@include('partials.avatar',['u'=>$user,'cls'=>'lg-big','style'=>''])<div class="flex-fill"><label>Foto profil<input class="lg-f mb-0" type="file" name="avatar" accept="image/*"></label></div></div>
<div class="lg-cover mb-2" style="height:100px;@if($user->cover)background:url('/storage/{{ $user->cover }}') center/cover @endif"></div>
<label>Sampul profil<input class="lg-f mb-0" type="file" name="cover" accept="image/*"></label></div>
<div class="lg-card mb-3"><h3>Informasi dasar</h3>
<label>Nama<input class="lg-f" name="name" value="{{ old('name',$user->name) }}" required maxlength="60"></label>
<label>Username<input class="lg-f" name="username" value="{{ old('username',$user->username) }}" required maxlength="30"></label>
<label>Bio<textarea class="lg-f mb-0" name="bio" rows="3" maxlength="300">{{ old('bio',$user->bio) }}</textarea></label></div>
<div class="lg-card mb-3"><h3>URL profil</h3><p class="small text-muted">Alamat publik profilmu. Berubah mengikuti username.</p>
<div class="d-flex gap-2"><input class="lg-f mb-0" id="purl" readonly value="{{ route('profil.show',$user) }}"><button type="button" class="lg-o" onclick="navigator.clipboard&&navigator.clipboard.writeText(document.getElementById('purl').value);this.textContent='Tersalin'">Salin</button></div></div>
<div class="lg-card mb-3"><h3>Tautan sosial</h3><p class="small text-muted">Isi URL akunmu di platform yang ingin ditampilkan di profil. Kosongkan untuk menyembunyikan.</p>
@foreach(config('lettersgo.socials') as $k=>$s)<label>{{ $s[0] }}<input class="lg-f @error("social.$k") is-invalid @enderror" type="url" name="social[{{ $k }}]" value="{{ old("social.$k",$user->social_links[$k]??'') }}" placeholder="https://{{ $s[1][0]??'contoh.com' }}/{{ $k==='buku'?'judul-bukumu':'namamu' }}" maxlength="200"></label>
@error("social.$k")<div class="text-danger small mb-2">{{ $message }}</div>@enderror @endforeach</div>
<p class="small text-muted">Profil privat dan statistik diatur di <a href="{{ route('pengaturan','privasi') }}">Pengaturan, Privasi dan Keamanan</a>.</p>
<button class="lg-k">Simpan profil</button> <a class="lg-o" href="{{ route('profil.show',$user) }}">Batal</a></form></div>@endsection
