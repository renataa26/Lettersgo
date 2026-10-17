<?php
namespace App\Http\Controllers;
use App\Models\{Article,Comment,Report,User};
use Illuminate\Http\Request;
class ReportController extends Controller {
 public function store(Request $r){ $d=$r->validate(['type'=>'required|in:artikel,komentar,akun','id'=>'required|integer','reason'=>'required|max:500']);
  $cls=['artikel'=>Article::class,'komentar'=>Comment::class,'akun'=>User::class][$d['type']]; $cls::findOrFail($d['id']);
  Report::firstOrCreate(['reporter_id'=>auth()->id(),'reportable_type'=>$cls,'reportable_id'=>$d['id'],'status'=>'open'],['reason'=>$d['reason']]);
  return back()->with('ok','Laporan terkirim ke moderator'); }
}
