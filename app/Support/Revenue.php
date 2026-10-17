<?php
namespace App\Support;
use App\Models\{Read,Subscription,User};
use Illuminate\Support\Carbon;
class Revenue {
 // Dana penulis per bulan = pelanggan Plus x harga x 70%. Bagian satu penulis = pembaca terdaftar artikelnya / total pembaca bulan itu.
 public static function forAuthor(User $u): array {
  $first=Read::min('created_at'); $earned=0; $months=[];
  if($first){ $m=Carbon::parse($first)->startOfMonth();
   while($m->lte(now())){ $s=$m->copy(); $e=$m->copy()->endOfMonth();
    $subs=Subscription::where('started_at','<=',$e)->where('ends_at','>=',$s)->count();
    $total=Read::whereBetween('created_at',[$s,$e])->count();
    $mine=Read::whereBetween('created_at',[$s,$e])->whereIn('article_id',$u->articles()->select('id'))->count();
    $pool=(int)($subs*config('lettersgo.plus_price')*config('lettersgo.author_share'));
    $amt=$total?(int)floor($pool*$mine/$total):0; $earned+=$amt;
    $months[]=['label'=>$s->format('m/Y'),'subs'=>$subs,'pool'=>$pool,'mine'=>$mine,'total'=>$total,'amount'=>$amt]; $m->addMonth(); } }
  $paid=(int)$u->payouts()->whereIn('status',['pending','paid'])->sum('amount');
  return ['earned'=>$earned,'paid'=>$paid,'balance'=>max(0,$earned-$paid),'months'=>array_reverse($months)]; }
}
