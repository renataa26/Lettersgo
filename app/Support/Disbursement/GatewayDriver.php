<?php

namespace App\Support\Disbursement;

use App\Models\Payout;
use RuntimeException;

/**
 * Tempat menyambungkan layanan pengiriman dana sungguhan (disbursement/payout)
 * seperti Midtrans Iris, Xendit, Flip, atau Duitku. Belum diisi karena butuh akun bisnis,
 * kunci API, dan dokumentasi penyedia yang dipilih. Selama belum diisi, setiap penarikan
 * akan ditandai gagal dan saldo penulis dikembalikan (tidak ada uang yang hilang).
 */
class GatewayDriver implements Driver
{
    public function send(Payout $payout): array
    {
        throw new RuntimeException('Layanan pengiriman dana belum dikonfigurasi (LETTERSGO_PAYOUT_DRIVER=gateway).');
    }

    public function isReal(): bool
    {
        return true;
    }
}
