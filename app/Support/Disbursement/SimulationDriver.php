<?php

namespace App\Support\Disbursement;

use App\Models\Payout;

/** Mode uji coba: langsung "berhasil" tanpa memindahkan uang sungguhan. */
class SimulationDriver implements Driver
{
    public function send(Payout $payout): array
    {
        return ['ok' => true, 'reference' => 'SIM-'.str_pad((string)$payout->id, 6, '0', STR_PAD_LEFT)];
    }

    public function isReal(): bool
    {
        return false;
    }
}
