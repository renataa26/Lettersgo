<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Support\Revenue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class SubscriptionController extends Controller {
 public function index(){ $u=auth()->user();
  return view('subscription',['sub'=>$u->subscriptions()->where('ends_at','>',now())->latest()->first(),'rev'=>Revenue::forAuthor($u),'payouts'=>$u->payouts()->latest()->take(10)->get()]); }
 public function cancel(){ auth()->user()->subscriptions()->where('ends_at','>',now())->update(['status'=>'canceled']);
  return back()->with('ok','Perpanjangan dibatalkan. Plus aktif sampai periode berakhir.'); }
 public function withdraw(Request $r){
  $d=$r->validate(['jumlah'=>'required|integer|min:'.config('lettersgo.min_withdraw'),'bank'=>'required|max:40','rekening'=>'required|digits_between:5,20']);
  return DB::transaction(function() use($d){ $u=User::lockForUpdate()->find(auth()->id());
   if($d['jumlah']>Revenue::forAuthor($u)['balance']) return back()->withErrors(['jumlah'=>'Jumlah melebihi saldo'])->withInput();
   $u->payouts()->create(['amount'=>$d['jumlah'],'bank_account'=>$d['bank'].' '.$d['rekening'],'status'=>'pending']);
   return back()->with('ok','Penarikan diajukan dan menunggu diproses admin'); }); }
}
