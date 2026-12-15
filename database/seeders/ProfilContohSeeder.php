<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Foto profil dan sampul untuk penulis contoh. Foto profil dan sampul tiap penulis berbeda, tetapi warnanya senada. Foto profil 400x400 (persegi), sampul 1600x400 (4:1).
 * Hanya mengisi bila akunnya belum punya foto/sampul sendiri. Aman dijalankan berulang.
 */
class ProfilContohSeeder extends Seeder
{
    public const AKUN = [
        'nadia@lettersgo.test' => 'nadia',
        'raka.mahendra@lettersgo.test' => 'rakamahendra',
        'alya@lettersgo.test' => 'alya',
        'dimas@lettersgo.test' => 'dimas',
    ];

    public function run(): void
    {
        $disk = Storage::disk('public');
        foreach (self::AKUN as $email => $nama) {
            $u = User::where('email', $email)->first();
            if (!$u) {
                continue;
            }
            $upd = [];
            foreach (['avatar' => ['profil', 'avatars'], 'cover' => ['sampul', 'covers']] as $kolom => [$awalan, $folder]) {
                $src = database_path("seeders/demo-images/{$awalan}-{$nama}.jpg");
                $to = "{$folder}/demo-{$nama}-v3.jpg";
                // isi bila kosong, atau ganti bila masih berupa foto contoh (demo-..., foto-N/cover-N bawaan artikel, atau file yang hilang); foto buatan pengguna tidak disentuh
                $sekarang = (string)$u->$kolom;
                if ($sekarang !== $to && ($sekarang === '' || $this->fotoContoh($disk, $sekarang, $folder)) && is_file($src)) {
                    $disk->put($to, file_get_contents($src));
                    $upd[$kolom] = $to;
                }
            }
            if ($upd) {
                $u->forceFill($upd)->save();
            }
        }
    }

    /** Apakah $path adalah foto contoh (bukan unggahan pengguna)? */
    private function fotoContoh($disk, string $path, string $folder): bool
    {
        if (str_starts_with($path, "{$folder}/demo-") || preg_match('~(^|/)(demo|foto|cover|inline|seed|sample|contoh)[-_.]~i', $path)) {
            return true;
        }
        if (!$disk->exists($path)) {
            return true;
        }
        // isinya sama persis dengan salah satu foto di demo-images (termasuk foto artikel)
        static $hash = null;
        if ($hash === null) {
            $hash = [];
            foreach (glob(database_path('seeders/demo-images') . '/{,*/}*.jpg', GLOB_BRACE) ?: [] as $f) {
                $hash[md5_file($f)] = true;
            }
        }
        return isset($hash[md5($disk->get($path))]);
    }
}
