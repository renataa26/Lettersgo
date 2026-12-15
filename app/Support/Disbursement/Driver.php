<?php

namespace App\Support\Disbursement;

use App\Models\Payout;

/** Kontrak pengirim dana. Implementasi memutuskan bagaimana uang benar-benar sampai ke rekening penulis. */
interface Driver
{
    /** @return array{ok:bool,reference?:string,error?:string} */
    public function send(Payout $payout): array;

    /** True bila uang sungguhan dikirim; false untuk simulasi. */
    public function isReal(): bool;
}
