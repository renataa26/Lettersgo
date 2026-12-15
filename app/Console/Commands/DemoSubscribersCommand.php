<?php

namespace App\Console\Commands;

use App\Models\{Subscription,User};
use Illuminate\Console\Command;

/** Khusus mode simulasi: menambah langganan Plus demo agar dana penulis cukup untuk mencoba penarikan. */
class DemoSubscribersCommand extends Command
{
    protected $signature = 'lettersgo:demo-langganan {jumlah=20 : Jumlah langganan demo yang ditambahkan}';
    protected $description = 'Tambah langganan Plus demo (hanya saat Midtrans bukan production dan driver penarikan = simulation)';

    public function handle(): int
    {
        if (config('services.midtrans.is_production') || config('lettersgo.payout_driver') !== 'simulation') {
            $this->error('Ditolak: perintah ini hanya untuk mode simulasi.');

            return self::FAILURE;
        }
        $user = User::first();
        $n = max(1, min(200, (int)$this->argument('jumlah')));
        for ($i = 0; $i < $n; $i++) {
            Subscription::create(['user_id' => $user->id, 'plan' => 'plus', 'price' => config('lettersgo.plus_price'), 'started_at' => now(), 'ends_at' => now()->addMonth(), 'status' => 'active']);
        }
        $this->info("Ditambahkan {$n} langganan Plus demo (uang simulasi, bukan uang sungguhan).");

        return self::SUCCESS;
    }
}
