<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotBlocked
{
    public function handle(Request $r, Closure $next)
    {
        if ($r->user()?->isBlocked()) {
            Auth::logout();
            $r->session()->invalidate();
            $r->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['email' => __('Akun ini diblokir oleh moderator')]);
        }
        return $next($r);
    }
}
