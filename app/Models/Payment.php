<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Payment extends Model
{
    protected $fillable = ['user_id','method','amount','sender','proof','status','note','reviewed_at','subscription_id','order_id','snap_token','transaction_id','payment_type','gateway_status'];
    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function isGateway(): bool
    {
        return $this->order_id !== null;
    }
    public function label(): string
    {
        return ['pending' => $this->isGateway() ? __('Menunggu pembayaran') : __('Menunggu verifikasi'),'approved' => $this->isGateway() ? __('Berhasil') : __('Disetujui'),'rejected' => $this->isGateway() ? __('Gagal / kedaluwarsa') : __('Ditolak')][$this->status] ?? $this->status;
    }

    /** Buat langganan Plus 1 bulan (menyambung bila masih aktif) dan tandai pembayaran disetujui. Panggil di dalam transaksi, lalu save(). */
    public function activate(): void
    {
        $cur = $this->user->subscriptions()->where('status', 'active')->where('ends_at', '>', now())->latest('ends_at')->first();
        $start = $cur ? $cur->ends_at->copy() : now();
        $s = Subscription::create(['user_id' => $this->user_id,'plan' => 'plus','price' => config('lettersgo.plus_price'),'started_at' => $start,'ends_at' => $start->copy()->addMonth(),'status' => 'active']);
        $this->fill(['status' => 'approved','subscription_id' => $s->id,'reviewed_at' => now()]);
    }

    /** Tanyakan status ke Midtrans dan terapkan. Dipakai penyapu otomatis agar tidak bergantung pada browser/webhook. */
    public function syncGateway(int $ttlMinutes = 60): void
    {
        if ($this->status !== 'pending' || !$this->isGateway()) {
            return;
        }
        $s = \App\Support\Midtrans::status($this->order_id);
        if ($s === null) {
            if ($this->created_at->lt(now()->subMinutes($ttlMinutes))) {
                $this->applyGateway(['transaction_status' => 'expire']);
            }

            return;
        }
        $this->applyGateway($s);
    }

    /** Terapkan status dari Midtrans (notifikasi atau Status API). Aman dipanggil berulang. */
    public function applyGateway(array $s): void
    {
        $msg = null;
        DB::transaction(function () use ($s, &$msg) {
            $p = static::lockForUpdate()->find($this->id);
            if (!$p || $p->status !== 'pending') {
                return;
            }
            if (isset($s['gross_amount']) && (int)round((float)$s['gross_amount']) !== (int)$p->amount) {
                return;
            } // nominal tidak cocok: abaikan
            $ts = $s['transaction_status'] ?? '';
            $fraud = $s['fraud_status'] ?? 'accept';
            $p->fill(['gateway_status' => $ts,'payment_type' => $s['payment_type'] ?? $p->payment_type,'transaction_id' => $s['transaction_id'] ?? $p->transaction_id]);
            if ($ts === 'settlement' || ($ts === 'capture' && $fraud === 'accept')) {
                $p->activate();
                $msg = __('Pembayaran Plus berhasil. Langgananmu aktif.');
            } elseif (in_array($ts, ['deny','cancel','expire','failure'])) {
                $p->fill(['status' => 'rejected','reviewed_at' => now(),'note' => ['deny' => __('Ditolak penyedia pembayaran'),'cancel' => __('Dibatalkan'),'expire' => __('Kedaluwarsa'),'failure' => __('Gagal diproses')][$ts]]);
                $msg = __('Pembayaran Plus tidak berhasil (:note).', ['note' => $p->note]);
            }
            $p->save();
        });
        $this->refresh();
        if ($msg && $this->user->wants('subscription')) {
            Activity::create(['user_id' => $this->user_id,'type' => 'subscription','message' => $msg]);
        }
    }
}
