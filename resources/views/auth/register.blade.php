@extends('layouts.app')
@section('title', __('Buat akun Lettersgo'))
@section('bodyclass', 'lg-auth-page')
@section('main')
<div class="lg-auth-shell">
    <section class="lg-auth-card" aria-labelledby="auth-title">
        <div class="lg-auth-heading">
            <h1 id="auth-title">{{ __('Buat akun Lettersgo') }}</h1>
            <p>{{ __('Bergabunglah untuk membaca, berbagi cerita, dan menemukan komunitas.') }}</p>
        </div>
        @include('partials.auth-notice')

        <form class="lg-auth-form" method="POST" action="{{ route('register') }}">
            @csrf
            <label>{{ __('Nama') }}
                <input class="lg-f@error('name') is-error@enderror" name="name" value="{{ old('name') }}" autocomplete="name" required autofocus @error('name') aria-invalid="true" aria-describedby="err-name"@enderror>
                @include('partials.field-error',['f'=>'name'])
            </label>
            <label>{{ __('Username') }}
                <input class="lg-f@error('username') is-error@enderror" name="username" value="{{ old('username') }}" autocomplete="username" required pattern="[A-Za-z0-9_\-]{3,30}" @error('username') aria-invalid="true" aria-describedby="err-username"@enderror>
                @include('partials.field-error',['f'=>'username'])
            </label>
            <label>{{ __('Email') }}
                <input class="lg-f@error('email') is-error@enderror" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required @error('email') aria-invalid="true" aria-describedby="err-email"@enderror>
                @include('partials.field-error',['f'=>'email'])
            </label>
            <label>{{ __('Kata sandi (min. 8 karakter)') }}
                <input class="lg-f@error('password') is-error@enderror" type="password" name="password" autocomplete="new-password" required minlength="8" @error('password') aria-invalid="true" aria-describedby="err-password"@enderror>
                @include('partials.field-error',['f'=>'password'])
            </label>
            <label>{{ __('Ulangi kata sandi') }}
                <input class="lg-f" type="password" name="password_confirmation" autocomplete="new-password" required minlength="8">
            </label>
            <button class="lg-k lg-auth-submit" type="submit">{{ __('Daftar') }}</button>
        </form>

        <p class="lg-auth-switch">{{ __('Sudah punya akun?') }} <a href="{{ route('login') }}">{{ __('Masuk') }}</a></p>
    </section>
</div>
@endsection
