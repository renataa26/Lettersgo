<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Payment extends Model { protected $fillable=['user_id','method','amount','sender','proof','status','note','reviewed_at','subscription_id'];
 protected function casts(): array { return ['reviewed_at'=>'datetime']; }
 public function user(){ return $this->belongsTo(User::class); }
 public function label(): string { return ['pending'=>'Menunggu verifikasi','approved'=>'Disetujui','rejected'=>'Ditolak'][$this->status]??$this->status; } }
