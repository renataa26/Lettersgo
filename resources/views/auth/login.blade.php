@extends('layouts.app')
@section('main')<div style="max-width:380px"><h1>Masuk ke Lettersgo</h1>
<form method="POST" action="{{ route('login') }}">@csrf
<label>Email<input class="lg-f" type="email" name="email" value="{{ old('email') }}" required autofocus></label>
<label>Kata sandi<input class="lg-f" type="password" name="password" required></label>
<label class="mb-3"><input type="checkbox" name="ingat" value="1"> Ingat saya</label><br>
<button class="lg-k">Masuk</button> <a href="{{ route('register') }}" class="ms-2">Belum punya akun?</a></form></div>@endsection
