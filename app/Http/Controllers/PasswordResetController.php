<?php

namespace App\Http\Controllers;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/** Lupa kata sandi: kirim tautan ke email, lalu atur kata sandi baru. */
class PasswordResetController extends Controller
{
    public function request()
    {
        return view('auth.forgot');
    }

    public function email(Request $r)
    {
        $r->validate(['email' => 'required|email']);
        try {
            Password::sendResetLink($r->only('email'));
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->withErrors(['email' => __('Email belum bisa dikirim. Pengaturan email server belum benar atau sedang bermasalah, coba lagi nanti.')]);
        }

        // Pesan sama untuk email terdaftar maupun tidak, agar daftar email tidak bisa ditebak.
        return back()->with('ok', __('Jika email terdaftar, tautan untuk mengatur ulang kata sandi sudah dikirim. Periksa kotak masuk atau folder spam.'));
    }

    public function form(Request $r, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $r->query('email')]);
    }

    public function update(Request $r)
    {
        $r->validate(['token' => 'required', 'email' => 'required|email', 'password' => 'required|min:8|confirmed']);
        $status = Password::reset($r->only('email', 'password', 'password_confirmation', 'token'), function ($user, $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('ok', __('Kata sandi berhasil diubah. Silakan masuk.'))
            : back()->withErrors(['email' => __('Tautan tidak valid atau sudah kedaluwarsa. Minta tautan baru.')]);
    }
}
