@extends('layouts.app')
@section('title', __('Lupa kata sandi'))
@section('bodyclass', 'lg-auth-page')
@section('main')
<div class="lg-auth-shell">
    <section class="lg-auth-card" aria-labelledby="auth-title">
        <div class="lg-auth-heading">
            <h1 id="auth-title">{{ __('Lupa kata sandi') }}</h1>
            <p>{{ __('Masukkan email akunmu. Kami akan mengirim tautan untuk mengatur ulang kata sandi.') }}</p>
        </div>
        @include('partials.auth-notice')
        <form class="lg-auth-form" method="POST" action="{{ route('password.email') }}">
            @csrf
            <label>{{ __('Email') }}
                <input class="lg-f@error('email') is-error@enderror" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus @error('email') aria-invalid="true" aria-describedby="err-email"@enderror>
                @include('partials.field-error',['f'=>'email'])
            </label>
            <button class="lg-k lg-auth-submit" type="submit">{{ __('Kirim tautan') }}</button>
        </form>
        <p class="lg-auth-switch"><a href="{{ route('login') }}">{{ __('Kembali ke halaman masuk') }}</a></p>
    </section>
</div>
@endsection
