<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Comment extends Model {
 protected $fillable=['user_id','article_id','parent_id','body','is_feedback','hidden_at','held'];
 protected function casts(): array { return ['is_feedback'=>'boolean','hidden_at'=>'datetime']; }
 public function user(){ return $this->belongsTo(User::class); }
 public function article(){ return $this->belongsTo(Article::class); }
 public function replies(){ return $this->hasMany(Comment::class,'parent_id')->oldest(); }
}
