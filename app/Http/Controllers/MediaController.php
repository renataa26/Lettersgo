<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

/**
 * Menyajikan gambar (sampul, gambar di artikel, avatar) langsung dari storage/app/public.
 * Tidak bergantung pada tautan simbolik public/storage (yang sering rusak di Windows/XAMPP).
 * Bila berkas tidak ada di storage/app/public, dicari juga di lokasi lama (storage/app, storage/app/private, public/storage).
 */
class MediaController extends Controller
{
    private const MIME = [
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'jfif' => 'image/jpeg', 'png' => 'image/png',
        'webp' => 'image/webp', 'gif' => 'image/gif', 'svg' => 'image/svg+xml', 'avif' => 'image/avif',
    ];

    public function show(string $path)
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');
        abort_if($path === '' || str_contains($path, '..'), 404);

        $file = null;
        foreach ([storage_path('app/public'), storage_path('app'), storage_path('app/private'), public_path('storage')] as $root) {
            $candidate = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path);
            if (is_file($candidate)) {
                $file = $candidate;
                break;
            }
        }
        abort_unless($file, 404);

        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $mime = self::MIME[$ext] ?? null;
        abort_unless($mime, 404); // hanya sajikan gambar
        // SVG dari pengguna tidak disajikan agar tidak bisa menyisipkan skrip.
        abort_if($ext === 'svg', 404);

        return response()->file($file, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
