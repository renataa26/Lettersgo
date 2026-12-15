<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminOnly
{
    public function handle(Request $r, Closure $next)
    {
        abort_unless($r->user()?->isAdmin(), 403);
        return $next($r);
    }
}
