<?php

namespace App\Http\Controllers;

use App\Support\Payouts;
use App\Support\Revenue;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubscriptionController extends Controller
{
    public function index()
    {
        $u = auth()->user();
        return view('subscription', ['sub' => $u->subscriptions()->where('status', 'active')->where('ends_at', '>', now())->latest('ends_at')->first(),'rev' => Revenue::forAuthor($u),'payouts' => $u->payouts()->latest()->take(10)->get()]);
    }
    public function cancel()
    {
        auth()->user()->subscriptions()->where('status', 'active')->where('ends_at', '>', now())->update(['status' => 'canceled']);
        return back()->with('ok', __('Langganan dibatalkan. Akses Plus dihentikan saat ini. Pembayaran tidak dikembalikan.'));
    }
    public function withdraw(Request $r)
    {
        // Nominal hanya boleh salah satu pilihan: kelipatan Rp50.000 sampai Rp500.000.
        $d = $r->validate([
            'jumlah' => ['required', 'integer', Rule::in(Payouts::options())],
            'bank' => 'required|max:40',
            'rekening' => 'required|digits_between:5,20',
        ], ['jumlah.in' => __('Pilih nominal kelipatan Rp50.000 sampai Rp500.000.')]);
        $res = Payouts::request(auth()->user(), (int)$d['jumlah'], $d['bank'], $d['rekening']);
        if (!$res['ok']) {
            return back()->withErrors(['jumlah' => $res['message']])->withInput();
        }

        return back()->with('ok', $res['message']);
    }
}
