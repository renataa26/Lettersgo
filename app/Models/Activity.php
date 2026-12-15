<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    protected $fillable = ['user_id','actor_id','type','article_id','read_at','message','community_id','ref_id'];

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function article()
    {
        return $this->belongsTo(Article::class);
    }

    public function community()
    {
        return $this->belongsTo(Community::class);
    }

    /**
     * Membuat notifikasi untuk pengguna $to jika dia mengizinkan jenis notifikasi tersebut.
     * Parameter $community dan $ref dipakai oleh notifikasi komunitas.
     */
    public static function send(int $to, string $type, ?int $article = null, ?int $community = null, ?int $ref = null): void
    {
        if ($to !== auth()->id() && User::find($to)?->wants($type)) {
            static::create([
                'user_id' => $to,
                'actor_id' => auth()->id(),
                'type' => $type,
                'article_id' => $article,
                'community_id' => $community,
                'ref_id' => $ref,
            ]);
        }
    }

    /**
     * Teks notifikasi. Memakai placeholder :n dan :t (bukan interpolasi variabel di dalam
     * tanda kutip lengkung) supaya tidak memicu "Undefined variable".
     */
    public function text(): string
    {
        $n = $this->actor?->name ?? __('Seseorang');
        $t = $this->article?->title ?? '';
        $c = $this->community?->name ?? '';
        $p = ['n' => $n, 't' => $t, 'c' => $c];

        return match ($this->type) {
            'like' => __(':n menyukai “:t”', $p),
            'comment' => __(':n mengomentari “:t”', $p),
            'reply' => __(':n membalas komentarmu', $p),
            'follow' => __(':n mulai mengikutimu', $p),
            'new_article' => __(':n menerbitkan “:t”', $p),
            'feedback' => __(':n memberi feedback pada “:t”', $p),
            'subscription', 'moderation' => $this->message ?? __('Pembaruan langganan'),
            'mention' => $this->community_id ? __('Kamu ditandai oleh :n di komunitas “:c”', $p) : __('Kamu ditandai oleh :n di komentar pada “:t”', $p),
            'c_like' => __(':n menyukai postinganmu di “:c”', $p),
            'c_comment' => __(':n mengomentari postinganmu di “:c”', $p),
            'c_post' => __(':n memposting di “:c”', $p),
            'c_join' => __(':n bergabung ke komunitas “:c”', $p),
            'c_mod' => __(':n menjadikanmu moderator di komunitas “:c”. Kamu bisa melepas peran ini kapan saja dari daftar anggota.', $p),
            'c_demod' => __('Peran moderatormu di komunitas “:c” dicabut oleh :n', $p),
            'c_step' => __(':n melepas perannya sebagai moderator di komunitas “:c”', $p),
            default => __('Notifikasi baru'),
        };
    }

    /** Tautan tujuan saat notifikasi diklik. */
    public function url(): string
    {
        if ($this->community_id && $this->community) {
            return route('komunitas.show', $this->community).($this->ref_id ? '#p'.$this->ref_id : '');
        }
        if ($this->article_id && $this->article) {
            return route('artikel', $this->article);
        }
        if ($this->type === 'follow' && $this->actor) {
            return route('profil.show', $this->actor);
        }

        return route('aktivitas');
    }
}
