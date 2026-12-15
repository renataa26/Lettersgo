<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(Request $r)
    {
        $c = $r->validate(['email' => 'required|email','password' => 'required']);
        if (!User::where('email', $c['email'])->exists()) {
            return back()->withErrors(['email' => __('Email ini belum terdaftar')])->onlyInput('email');
        }
        if (!Auth::attempt($c, $r->boolean('ingat'))) {
            return back()->withErrors(['password' => __('Kata sandi salah')])->onlyInput('email');
        }
        if (Auth::user()->isBlocked()) {
            Auth::logout();
            $r->session()->invalidate();
            $r->session()->regenerateToken();
            return back()->withErrors(['email' => __('Akun ini diblokir oleh moderator')])->onlyInput('email');
        }
        if (Auth::user()->deactivated_at) {
            Auth::user()->update(['deactivated_at' => null]);
        }
        $r->session()->regenerate();
        return redirect()->intended(route('home'));
    }
    public function register(Request $r)
    {
        $r->merge(['username' => strtolower((string)$r->username)]);
        $d = $r->validate(['name' => 'required|max:60','username' => 'required|alpha_dash|max:30|unique:users','email' => 'required|email|unique:users','password' => 'required|min:8|confirmed']);
        Auth::login(User::create($d));
        $r->session()->regenerate();
        return redirect()->route('home');
    }
    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('home');
    }
}
