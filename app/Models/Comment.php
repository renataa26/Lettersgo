<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    protected $fillable = ['user_id','article_id','parent_id','body','is_feedback','hidden_at','held','auto_hidden_until','auto_reason'];
    protected function casts(): array
    {
        return ['is_feedback' => 'boolean','hidden_at' => 'datetime','auto_hidden_until' => 'datetime'];
    }
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function article()
    {
        return $this->belongsTo(Article::class);
    }
    public function likers()
    {
        return $this->belongsToMany(User::class, 'comment_likes')->withTimestamps();
    }
    public function replies()
    {
        return $this->hasMany(Comment::class, 'parent_id')->oldest();
    }
}
