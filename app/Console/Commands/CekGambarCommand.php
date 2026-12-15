<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/** Diagnosa gambar: izin tulis, batas unggah PHP, dan berkas gambar yang tercatat di database tetapi tidak ada di disk. */
class CekGambarCommand extends Command
{
    protected $signature = 'lettersgo:cek-gambar';
    protected $description = 'Periksa penyimpanan gambar (avatar, sampul, gambar artikel)';

    public function handle(): int
    {
        $root = storage_path('app/public');
        $this->line('Folder gambar      : '.$root.(is_dir($root) ? '' : '  (BELUM ADA)'));
        $this->line('Bisa ditulis       : '.(is_writable($root) ? 'ya' : 'TIDAK'));
        $this->line('Ekstensi fileinfo  : '.(extension_loaded('fileinfo') ? 'aktif' : 'TIDAK AKTIF (aktifkan di php.ini)'));
        $this->line('upload_max_filesize: '.ini_get('upload_max_filesize').'   post_max_size: '.ini_get('post_max_size').'  (minimal 6M agar gambar 5 MB bisa diunggah)');

        $disk = Storage::disk('public');
        $missing = [];
        foreach (User::whereNotNull('avatar')->get(['id', 'username', 'avatar']) as $u) {
            if ($u->avatar && !$disk->exists($u->avatar)) {
                $missing[] = ['avatar @'.$u->username, $u->avatar];
            }
        }
        foreach (User::whereNotNull('cover')->get(['id', 'username', 'cover']) as $u) {
            if ($u->cover && !$disk->exists($u->cover)) {
                $missing[] = ['sampul profil @'.$u->username, $u->cover];
            }
        }
        foreach (Article::whereNotNull('cover')->get(['id', 'title', 'cover']) as $a) {
            if ($a->cover && !$disk->exists($a->cover)) {
                $missing[] = ['sampul artikel #'.$a->id, $a->cover];
            }
        }
        foreach (Article::get(['id', 'body']) as $a) {
            if (preg_match_all('#src="/(?:media|storage)/([^"]+)"#', (string)$a->getRawOriginal('body'), $m)) {
                foreach ($m[1] as $f) {
                    if (!$disk->exists($f)) {
                        $missing[] = ['gambar di artikel #'.$a->id, $f];
                    }
                }
            }
        }
        if ($missing) {
            $this->warn(count($missing).' gambar tercatat di database tetapi berkasnya tidak ada di '.$root.':');
            $this->table(['Untuk', 'Berkas'], $missing);
            $this->line('Salin folder storage/app/public dari proyek lama, atau unggah ulang gambarnya.');
        } else {
            $this->info('Semua gambar yang tercatat ada di disk.');
        }

        return self::SUCCESS;
    }
}
