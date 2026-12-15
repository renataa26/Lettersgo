<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Support\Midtrans;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    private const TTL = 60; // menit

    /** Buat atau lanjutkan transaksi Snap untuk Plus 1 bulan. */
    public function checkout()
    {
        $u = auth()->user();

        if ($u->hasPlus()) {
            return response()->json(['message' => __('Masa berlangganan Anda masih aktif.')], 409);
        }

        if (!Midtrans::configured()) {
            return response()->json([
                'message' => __('Layanan pembayaran belum dikonfigurasi. Hubungi pengelola.')
            ], 503);
        }

        $p = $u->payments()
            ->where('status', 'pending')
            ->whereNotNull('order_id')
            ->latest()
            ->first();

        try {
            if ($p) {
                $this->sync($p);

                if ($p->status === 'approved') {
                    return response()->json(['paid' => true]);
                }
            }

            if (
                $p &&
                $p->status === 'pending' &&
                $p->snap_token &&
                $p->created_at->gt(now()->subMinutes(self::TTL - 5))
            ) {
                return response()->json([
                    'token' => $p->snap_token,
                    'payment' => $p->id,
                ]);
            }

            $amount = (int) config('lettersgo.plus_price');

            $order = 'LG-' . $u->id . '-' .
                now()->format('ymdHis') . '-' .
                Str::upper(Str::random(4));

            $snap = Midtrans::createSnap([
                'transaction_details' => [
                    'order_id' => $order,
                    'gross_amount' => $amount,
                ],

                'item_details' => [
                    [
                        'id' => 'plus-1m',
                        'price' => $amount,
                        'quantity' => 1,
                        'name' => __('Langganan Lettersgo Plus 1 bulan'),
                    ],
                ],

                'customer_details' => [
                    'first_name' => Str::limit($u->name, 40, ''),
                    'email' => $u->email,
                ],

                'expiry' => [
                    'unit' => 'minutes',
                    'duration' => self::TTL,
                ],
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'message' => __('Tidak dapat menghubungi layanan pembayaran. Coba lagi sebentar.')
            ], 502);
        }

        $p = $u->payments()->create([
            'method' => 'Midtrans',
            'amount' => $amount,
            'order_id' => $order,
            'snap_token' => $snap['token'],
        ]);

        return response()->json([
            'token' => $snap['token'],
            'payment' => $p->id,
        ]);
    }

    /** Periksa status pembayaran dari Midtrans. */
    public function status(Payment $payment)
    {
        abort_unless(
            $payment->user_id === auth()->id() && $payment->isGateway(),
            403
        );

        try {
            $this->sync($payment);
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'status' => $payment->status,
            'label' => $payment->label(),
        ]);
    }

    /** Webhook notifikasi pembayaran Midtrans. */
    public function notification(Request $r)
    {
        $n = $r->all();

        abort_unless(Midtrans::validSignature($n), 403);

        $p = Payment::where('order_id', $n['order_id'] ?? '')->first();

        if ($p) {
            $p->applyGateway($n);
        }

        return response()->json(['ok' => true]);
    }

    /** Sinkronisasi status pembayaran. */
    private function sync(Payment $p): void
    {
        if ($p->status !== 'pending') {
            return;
        }

        $s = Midtrans::status($p->order_id);

        if ($s === null) {
            if ($p->created_at->lt(now()->subMinutes(self::TTL))) {
                $p->applyGateway([
                    'transaction_status' => 'expire'
                ]);
            }

            return;
        }

        $p->applyGateway($s);
    }

    /** Tampilkan bukti pembayaran. */
    public function proof(Payment $payment)
    {
        abort_unless(auth()->id() === $payment->user_id, 403);
        abort_unless($payment->proof, 404);

        return Storage::response($payment->proof);
    }

    /** Tampilkan tanda terima pembayaran. */
    public function receipt(Payment $payment)
    {
        abort_unless(
            auth()->id() === $payment->user_id &&
            $payment->status === 'approved',
            403
        );

        return view('receipt', [
            'p' => $payment->load('user')
        ]);
    }
}
