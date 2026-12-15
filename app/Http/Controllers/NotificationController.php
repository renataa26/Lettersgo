<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Endpoint pembaruan notifikasi hampir realtime. Browser memanggilnya tiap beberapa detik
 * (lihat skrip di layouts/app.blade.php) dan memutar bunyi saat ada notifikasi baru.
 */
class NotificationController extends Controller
{
    public function poll(Request $r)
    {
        $u = $r->user();
        $after = max(0, (int)$r->query('after', 0));

        $items = $u->activities()->with(['actor', 'article', 'community'])
            ->where('id', '>', $after)->orderBy('id')->take(10)->get();

        $last = max($after, (int)($items->last()?->id ?? 0));

        return response()->json([
            'last' => $last,
            'unread' => $u->activities()->whereNull('read_at')->count(),
            'sound' => (bool)$u->setting('notifikasi.sound', true),
            'items' => $items->map(fn ($a) => [
                'id' => $a->id,
                'type' => $a->type,
                'text' => $a->text(),
                'url' => $a->url(),
            ])->values(),
        ])->header('Cache-Control', 'no-store');
    }
}
