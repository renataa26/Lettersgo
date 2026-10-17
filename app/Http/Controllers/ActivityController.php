<?php
namespace App\Http\Controllers;
class ActivityController extends Controller {
 public function index(){ $u=auth()->user();
  $d=['notifs'=>$u->activities()->with(['actor','article'])->latest()->take(40)->get(),
   'likes'=>$u->likes()->with('user')->latest('likes.created_at')->take(20)->get(),
   'comments'=>$u->comments()->with('article')->latest()->take(20)->get(),
   'saves'=>$u->saves()->with('user')->latest('saves.created_at')->take(20)->get(),
   'follows'=>$u->following()->latest('follows.created_at')->take(20)->get()];
  $u->activities()->whereNull('read_at')->update(['read_at'=>now()]); return view('activity',$d); }
}
