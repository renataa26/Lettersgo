<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UploadController extends Controller
{
    /** Unggah gambar editor dan kembalikan URL yang sesuai dengan root instalasi aplikasi. */
    public function image(Request $r)
    {
        $r->validate(
            ['image' => 'required|image|mimes:jpg,jpeg,png,webp,gif|max:5120'],
            [
                'image.required' => __('Pilih sebuah gambar terlebih dahulu.'),
                'image.image' => __('Berkas harus berupa gambar (JPG, PNG, WEBP, atau GIF).'),
                'image.mimes' => __('Berkas harus berupa gambar (JPG, PNG, WEBP, atau GIF).'),
                'image.max' => __('Ukuran gambar maksimal 5 MB.'),
                'image.uploaded' => __('Unggahan gagal. Ukuran gambar melebihi batas PHP (upload_max_filesize di php.ini).'),
            ]
        );
        Storage::disk('public')->makeDirectory('uploads');
        $path = $r->file('image')->store('uploads', 'public');
        if (!$path || !Storage::disk('public')->exists($path)) {
            return response()->json(['message' => __('Gambar tidak bisa disimpan. Periksa izin tulis folder storage/app/public.')], 500);
        }

        $base = rtrim($r->getBaseUrl(), '/');
        $url = $r->getSchemeAndHttpHost().$base.'/media/'.implode('/', array_map('rawurlencode', explode('/', $path)));

        return ['url' => $url];
    }
}
