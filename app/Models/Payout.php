<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Payout extends Model { protected $fillable=['author_id','amount','bank_account','status']; }
