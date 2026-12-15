<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    protected $fillable = ['user_id','plan','price','started_at','ends_at','status'];
    protected function casts(): array
    {
        return ['started_at' => 'datetime','ends_at' => 'datetime'];
    }
}
