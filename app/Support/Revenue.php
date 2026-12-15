<?php

namespace App\Support;

use App\Models\{Read,Subscription,User};
use Illuminate\Support\Carbon;

class Revenue
{
    /**
     * Pendapatan penulis per bulan, dirinci per artikel.
     *
     * Dana penulis bulan itu = pelanggan Plus aktif x harga x 70%.
     * Pendapatan satu artikel = dana penulis x (pembaca artikel itu / total pembaca bulan itu).
     * Saldo penulis = jumlah seluruh pendapatan artikel di semua bulan dikurangi penarikan.
     *
     * @return array{earned:int,paid:int,balance:int,months:array<int,array>}
     */
    public static function forAuthor(User $u): array
    {
        $first = Read::min('created_at');
        $earned = 0;
        $months = [];
        if ($first) {
            $titles = $u->articles()->pluck('title', 'id')->all();
            $onlyPremium = (bool)config('lettersgo.revenue_premium_only', false);
            $premiumIds = $onlyPremium ? \App\Models\Article::where('access', 'premium')->pluck('id')->all() : null;
            $m = Carbon::parse($first)->startOfMonth();
            while ($m->lte(now())) {
                $s = $m->copy();
                $e = $m->copy()->endOfMonth();
                $subs = Subscription::where('started_at', '<=', $e)->where('ends_at', '>=', $s)->count();
                $reads = Read::whereBetween('created_at', [$s, $e])
                    ->when($premiumIds !== null, fn ($q) => $q->whereIn('article_id', $premiumIds))
                    ->selectRaw('article_id, count(*) as c')->groupBy('article_id')->pluck('c', 'article_id')->all();
                $total = array_sum($reads);
                $pool = (int)($subs * config('lettersgo.plus_price') * config('lettersgo.author_share'));
                $items = [];
                $sum = 0;
                foreach ($titles as $id => $title) {
                    $r = (int)($reads[$id] ?? 0);
                    if ($r < 1 || !$total) {
                        continue;
                    }
                    $amt = (int)floor($pool * $r / $total);
                    if ($amt < 1) {
                        continue; // artikel yang belum menghasilkan tidak ditampilkan
                    }
                    $items[] = ['id' => $id, 'title' => $title, 'reads' => $r, 'amount' => $amt];
                    $sum += $amt;
                }
                if ($items) {
                    usort($items, fn ($a, $b) => $b['amount'] <=> $a['amount']);
                    $earned += $sum;
                    $months[] = ['label' => $s->format('m/Y'), 'items' => $items, 'amount' => $sum];
                }
                $m->addMonth();
            }
        }
        // Penarikan yang sedang diproses atau berhasil mengurangi saldo; yang gagal mengembalikannya.
        $paid = (int)$u->payouts()->whereIn('status', ['pending', 'processing', 'paid'])->sum('amount');

        return ['earned' => $earned, 'paid' => $paid, 'balance' => max(0, $earned - $paid), 'months' => array_reverse($months)];
    }
}
