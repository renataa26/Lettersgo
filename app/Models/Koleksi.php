<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Koleksi extends Model
{
    protected $table = 'collections';
    protected $fillable = ['user_id','name','is_public'];
    public function articles()
    {
        return $this->belongsToMany(Article::class, 'collection_article', 'collection_id', 'article_id')->withTimestamps();
    }
}
