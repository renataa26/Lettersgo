<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public function handle(Request $r, Closure $next)
    {
        if (in_array($r->query('lang'), ['id','en'])) {
            session(['lang' => $r->query('lang')]);
        }
        $l = $r->user()?->setting('bahasa.language') ?? session('lang', 'id');
        app()->setLocale(in_array($l, ['id','en']) ? $l : 'id');
        return $next($r);
    }
}
