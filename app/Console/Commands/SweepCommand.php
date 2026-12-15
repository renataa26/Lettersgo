<?php

namespace App\Console\Commands;

use App\Support\AutoModerator;
use Illuminate\Console\Command;

class SweepCommand extends Command
{
    protected $signature = 'lettersgo:sweep';
    protected $description = 'Pemeriksaan otomatis: pulihkan konten, sinkronkan pembayaran Midtrans, pilih artikel pilihan';

    public function handle(): int
    {
        AutoModerator::sweep();
        $this->info('Selesai.');

        return self::SUCCESS;
    }
}
