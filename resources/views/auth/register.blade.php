@extends('layouts.app')
@section('main')<div style="max-width:380px"><h1>Buat akun Lettersgo</h1>
<form method="POST" action="{{ route('register') }}">@csrf
<label>Nama<input class="lg-f" name="name" value="{{ old('name') }}" required></label>
<label>Username<input class="lg-f" name="username" value="{{ old('username') }}" required pattern="[A-Za-z0-9_\-]{3,30}"></label>
<label>Email<input class="lg-f" type="email" name="email" value="{{ old('email') }}" required></label>
<label>Kata sandi (min. 8 karakter)<input class="lg-f" type="password" name="password" required minlength="8"></label>
<label>Ulangi kata sandi<input class="lg-f" type="password" name="password_confirmation" required></label>
<button class="lg-k">Daftar</button> <a href="{{ route('login') }}" class="ms-2">Sudah punya akun?</a></form></div>@endsection
