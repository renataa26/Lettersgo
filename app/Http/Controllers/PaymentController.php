<?php
namespace App\Http\Controllers;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
class PaymentController extends Controller {
 public function store(Request $r){ $u=auth()->user();
  if($u->payments()->where('status','pending')->exists()) return back()->withErrors(['proof'=>'Masih ada pembayaran yang menunggu verifikasi']);
  $d=$r->validate(['method'=>'required|in:'.implode(',',config('lettersgo.ewallet.methods')),'sender'=>'required|max:80','proof'=>'required|image|max:3072']);
  $u->payments()->create(['method'=>$d['method'],'amount'=>config('lettersgo.plus_price'),'sender'=>$d['sender'],'proof'=>$r->file('proof')->store('proofs')]);
  return redirect()->route('pengaturan','pembayaran')->with('ok','Bukti pembayaran terkirim. Admin akan memverifikasinya secara manual.'); }
 public function proof(Payment $payment){ abort_unless(auth()->id()===$payment->user_id||auth()->user()->isAdmin(),403); return Storage::response($payment->proof); }
 public function receipt(Payment $payment){ abort_unless((auth()->id()===$payment->user_id||auth()->user()->isAdmin())&&$payment->status==='approved',403);
  return view('receipt',['p'=>$payment->load('user')]); }
}
