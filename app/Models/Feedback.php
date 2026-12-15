<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Feedback extends Model
{
    protected $table = 'feedback';
    protected $fillable = ['user_id','type','title','message','attachment','status'];
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
