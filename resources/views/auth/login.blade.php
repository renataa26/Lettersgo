@extends('layouts.app')
@section('title', __('Masuk ke Lettersgo'))
@section('bodyclass', 'lg-auth-page')
@section('main')
<div class="lg-auth-shell">
    <section class="lg-auth-card" aria-labelledby="auth-title">
        <div class="lg-auth-heading">
            <h1 id="auth-title">{{ __('Masuk ke Lettersgo') }}</h1>
            <p>{{ __('Senang melihatmu kembali. Masuk untuk melanjutkan membaca dan menulis.') }}</p>
        </div>
        @include('partials.auth-notice')

        <form class="lg-auth-form" method="POST" action="{{ route('login') }}">
            @csrf
            <label>{{ __('Email') }}
                <input class="lg-f@error('email') is-error@enderror" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus @error('email') aria-invalid="true" aria-describedby="err-email"@enderror>
                @include('partials.field-error',['f'=>'email'])
            </label>
            <label>{{ __('Kata sandi') }}
                <input class="lg-f@error('password') is-error@enderror" type="password" name="password" autocomplete="current-password" required @error('password') aria-invalid="true" aria-describedby="err-password"@enderror>
                @include('partials.field-error',['f'=>'password'])
            </label>
            <div class="lg-auth-options">
                <label class="lg-auth-check"><input type="checkbox" name="ingat" value="1"> {{ __('Ingat saya') }}</label>
                <a href="{{ route('password.request') }}">{{ __('Lupa kata sandi?') }}</a>
            </div>
            <button class="lg-k lg-auth-submit" type="submit">{{ __('Masuk') }}</button>
        </form>

        <p class="lg-auth-switch">{{ __('Belum punya akun?') }} <a href="{{ route('register') }}">{{ __('Daftar') }}</a></p>
    </section>
</div>
@endsection
