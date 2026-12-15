<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payout extends Model
{
    protected $fillable = ['author_id','amount','bank_account','status','reference','processed_at','failure_reason'];

    protected function casts(): array
    {
        return ['processed_at' => 'datetime'];
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function label(): string
    {
        return ['pending' => __('Diproses'),'processing' => __('Diproses'),'paid' => __('Berhasil dikirim'),'failed' => __('Gagal'),'rejected' => __('Ditolak')][$this->status] ?? $this->status;
    }
}
