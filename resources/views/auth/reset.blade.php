@extends('layouts.app')
@section('title', __('Atur ulang kata sandi'))
@section('bodyclass', 'lg-auth-page')
@section('main')
<div class="lg-auth-shell">
    <section class="lg-auth-card" aria-labelledby="auth-title">
        <div class="lg-auth-heading">
            <h1 id="auth-title">{{ __('Atur ulang kata sandi') }}</h1>
            <p>{{ __('Buat kata sandi baru untuk kembali masuk ke akunmu.') }}</p>
        </div>
        @include('partials.auth-notice')
        <form class="lg-auth-form" method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label>{{ __('Email') }}
                <input class="lg-f@error('email') is-error@enderror" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required autofocus @error('email') aria-invalid="true" aria-describedby="err-email"@enderror>
                @include('partials.field-error',['f'=>'email'])
            </label>
            <label>{{ __('Kata sandi baru (min. 8 karakter)') }}
                <input class="lg-f@error('password') is-error@enderror" type="password" name="password" autocomplete="new-password" required minlength="8" @error('password') aria-invalid="true" aria-describedby="err-password"@enderror>
                @include('partials.field-error',['f'=>'password'])
            </label>
            <label>{{ __('Ulangi kata sandi baru') }}
                <input class="lg-f" type="password" name="password_confirmation" autocomplete="new-password" required minlength="8">
            </label>
            <button class="lg-k lg-auth-submit" type="submit">{{ __('Simpan kata sandi baru') }}</button>
        </form>
        <p class="lg-auth-switch"><a href="{{ route('login') }}">{{ __('Kembali ke halaman masuk') }}</a></p>
    </section>
</div>
@endsection
