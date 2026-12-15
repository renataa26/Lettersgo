<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Klien tipis untuk Midtrans Snap + Status API (Sandbox/Simulator secara default). */
class Midtrans
{
    public static function configured(): bool
    {
        return filled(config('services.midtrans.server_key')) && filled(config('services.midtrans.client_key'));
    }
    public static function production(): bool
    {
        return (bool)config('services.midtrans.is_production');
    }
    public static function snapJs(): string
    {
        return self::production() ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }
    private static function snapUrl(): string
    {
        return self::production() ? 'https://app.midtrans.com/snap/v1/transactions' : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }
    private static function apiUrl(): string
    {
        return self::production() ? 'https://api.midtrans.com/v2' : 'https://api.sandbox.midtrans.com/v2';
    }
    private static function http()
    {
        return Http::withBasicAuth((string)config('services.midtrans.server_key'), '')->acceptJson()->asJson()->timeout(20);
    }

    /** Buat transaksi Snap, kembalikan ['token'=>..., 'redirect_url'=>...]. */
    public static function createSnap(array $payload): array
    {
        $r = self::http()->post(self::snapUrl(), $payload);
        if (!$r->successful() || !$r->json('token')) {
            throw new RuntimeException('Midtrans: '.($r->json('error_messages.0') ?? $r->body()));
        }
        return $r->json();
    }

    /** Status transaksi; null bila belum ada (Midtrans membalas status_code 404). */
    public static function status(string $orderId): ?array
    {
        $r = self::http()->get(self::apiUrl().'/'.rawurlencode($orderId).'/status');
        $j = $r->json();
        if (!is_array($j) || ($j['status_code'] ?? null) === '404' || $r->status() === 404) {
            return null;
        }
        if (!isset($j['transaction_status'])) {
            throw new RuntimeException('Midtrans: '.($j['status_message'] ?? $r->body()));
        }
        return $j;
    }

    /** signature_key = SHA512(order_id + status_code + gross_amount + server_key) */
    public static function validSignature(array $n): bool
    {
        $sig = hash('sha512', ($n['order_id'] ?? '').($n['status_code'] ?? '').($n['gross_amount'] ?? '').config('services.midtrans.server_key'));
        return isset($n['signature_key']) && hash_equals($sig, (string)$n['signature_key']);
    }
}
