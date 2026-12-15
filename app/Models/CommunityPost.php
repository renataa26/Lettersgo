<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommunityPost extends Model
{
    protected $fillable = ['community_id','user_id','body','article_id','likes_count','comments_count'];

    public function community()
    {
        return $this->belongsTo(Community::class);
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
        return $this->belongsToMany(User::class, 'community_post_likes', 'community_post_id', 'user_id')->withTimestamps();
    }

    public function comments()
    {
        return $this->hasMany(CommunityPostComment::class);
    }
}
