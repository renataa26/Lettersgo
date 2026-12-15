<?php

namespace App\Support;

use App\Models\{Activity,Payout,User};
use App\Support\Disbursement\{Driver,GatewayDriver,SimulationDriver};
use Illuminate\Support\Facades\DB;

/**
 * Penarikan saldo penulis yang diproses sistem sepenuhnya (tanpa persetujuan manusia dan tanpa masa tunggu).
 * Pengaman yang tetap ada: saldo dikunci saat dihitung (tidak bisa ditarik dua kali bersamaan),
 * jumlah tidak boleh melebihi saldo, dan penarikan gagal otomatis mengembalikan saldo.
 */
class Payouts
{
    /** Pilihan nominal penarikan: kelipatan Rp50.000 sampai Rp500.000. */
    public static function options(): array
    {
        $step = (int)config('lettersgo.withdraw_step', 50000);

        return range($step, (int)config('lettersgo.withdraw_max', 500000), $step);
    }

    public static function driver(): Driver
    {
        return config('lettersgo.payout_driver') === 'gateway' ? new GatewayDriver() : new SimulationDriver();
    }

    /** @return array{ok:bool,message:string} */
    public static function request(User $u, int $amount, string $bank, string $account): array
    {
        // 1) Catat penarikan di dalam transaksi dengan kunci baris agar saldo tidak bisa dipakai dua kali.
        $payout = DB::transaction(function () use ($u, $amount, $bank, $account) {
            $locked = User::lockForUpdate()->find($u->id);
            if ($amount > Revenue::forAuthor($locked)['balance']) {
                return null;
            }

            return $locked->payouts()->create(['amount' => $amount, 'bank_account' => $bank.' '.$account, 'status' => 'processing']);
        });
        if (!$payout) {
            return ['ok' => false, 'message' => __('Jumlah melebihi saldo')];
        }

        // 2) Kirim dana lewat driver (di luar transaksi agar panggilan jaringan tidak menahan kunci).
        $driver = static::driver();
        try {
            $res = $driver->send($payout);
        } catch (\Throwable $e) {
            report($e);
            $res = ['ok' => false, 'error' => $e->getMessage()];
        }

        $fmt = 'Rp'.number_format($amount, 0, ',', '.');
        if (!empty($res['ok'])) {
            $payout->update(['status' => 'paid', 'reference' => $res['reference'] ?? null, 'processed_at' => now()]);
            $msg = __('Penarikan :a berhasil diproses.', ['a' => $fmt]).($driver->isReal() ? '' : ' '.__('(Mode simulasi: tidak ada uang sungguhan yang dikirim.)'));
            $ok = true;
        } else {
            $payout->update(['status' => 'failed', 'failure_reason' => mb_substr((string)($res['error'] ?? 'Gagal'), 0, 200), 'processed_at' => now()]);
            $msg = __('Penarikan :a gagal dikirim. Saldomu dikembalikan.', ['a' => $fmt]);
            $ok = false;
        }
        if ($u->wants('subscription')) {
            Activity::create(['user_id' => $u->id, 'type' => 'subscription', 'message' => $msg]);
        }

        return ['ok' => $ok, 'message' => $msg];
    }
}
