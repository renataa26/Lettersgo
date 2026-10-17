<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Activity extends Model {
 protected $fillable=['user_id','actor_id','type','article_id','read_at','message'];
 public function actor(){ return $this->belongsTo(User::class,'actor_id'); }
 public function article(){ return $this->belongsTo(Article::class); }
 public static function send(int $to,string $type,?int $article=null): void {
  if($to!==auth()->id()&&User::find($to)?->wants($type)) static::create(['user_id'=>$to,'actor_id'=>auth()->id(),'type'=>$type,'article_id'=>$article]); }
 public function text(): string { $n=$this->actor?->name??'Seseorang'; $t=$this->article?->title;
  return match($this->type){'like'=>"$n menyukai “$t”",'comment'=>"$n mengomentari “$t”",'reply'=>"$n membalas komentarmu",'follow'=>"$n mulai mengikutimu",
   'new_article'=>"$n menerbitkan “$t”",'feedback'=>"$n memberi feedback pada “$t”",'subscription'=>$this->message??'Pembaruan langganan',default=>'Notifikasi baru'}; }
}
