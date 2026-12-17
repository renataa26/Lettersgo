<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    protected $fillable = ['user_id','title','subtitle','body','category','tags','cover','access','comments_on','status','publish_at','reading_time','pinned','featured','notified','hidden_at','views_count','auto_hidden_until','auto_reason','mod_score'];
    protected function casts(): array
    {
        return ['tags' => 'array','comments_on' => 'boolean','pinned' => 'boolean','featured' => 'boolean','notified' => 'boolean','publish_at' => 'datetime','hidden_at' => 'datetime','auto_hidden_until' => 'datetime'];
    }
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function comments()
    {
        return $this->hasMany(Comment::class);
    }
    public function likers()
    {
        return $this->belongsToMany(User::class, 'likes')->withTimestamps();
    }
    public function savers()
    {
        return $this->belongsToMany(User::class, 'saves')->withTimestamps();
    }
    /** Memuat penulis, jumlah suka/komentar, dan status simpan untuk kartu artikel. */
    public function scopeCards($q, ?User $u)
    {
        $q->with('user')->withCount(['likers','comments' => fn ($c) => $c->whereNull('hidden_at')->where('is_feedback', false)]);
        if ($u) {
            $q->withExists(['savers as saved' => fn ($s) => $s->where('users.id', $u->id)]);
        } return $q;
    }
    public function getBodyAttribute($v)
    {
        if (!$v) {
            return $v;
        }

        return preg_replace_callback('~src=(["\'])/(?:storage|media)/([^"\']+)\\1~i',
            fn ($match) => 'src="'.route('media', ['path' => $match[2]]).'"', $v);
    }

    public function coverUrl(): ?string
    {
        return $this->cover ? route('media', ['path' => $this->cover]) : null;
    }
    public function scopePublished($q)
    {
        return $q->whereNull('articles.hidden_at')->where(fn ($w) => $w->where('articles.status', 'published')
          ->orWhere(fn ($x) => $x->where('articles.status', 'scheduled')->where('articles.publish_at', '<=', now())));
    }
    public function scopeVisibleTo($q, ?User $u)
    {
        $q->published()->whereHas('user', fn ($w) => $w->whereNull('blocked_at')->whereNull('deactivated_at')
            ->when($u, fn ($author) => $author->whereDoesntHave('blocks', fn ($blocks) => $blocks->where('blocked_id', $u->id))));
        if ($u) {
            $q->whereNotIn('articles.user_id', $u->blocks()->pluck('users.id'));
        } return $q;
    }
    public function isLive(): bool
    {
        return $this->hidden_at === null && ($this->status === 'published' || ($this->status === 'scheduled' && $this->publish_at && $this->publish_at->isPast()));
    }
    /** Fail closed: every non-public access value requires an active Plus subscription. */
    public function requiresPlus(): bool
    {
        return strtolower(trim((string) $this->access)) !== 'public';
    }
    /** Full reading is limited to active Plus readers, including when viewing one's own article. */
    public function canRead(?User $u): bool
    {
        return $this->canView($u) && (!$this->requiresPlus() || ($u && $u->hasPlus()));
    }
    public function canView(?User $u): bool
    {
        if ($u && ($u->id === $this->user_id)) {
            return true;
        }
        $author = $this->user;
        if ($u && ($u->hasBlocked($author) || $author->hasBlocked($u))) {
            return false;
        }
        return $this->isLive() && !$author->isBlocked() && !$author->deactivated_at;
    }
    public static function recommendedFor(?User $u, int $n = 4)
    {
        $q = static::visibleTo($u)->with('user');
        if ($u) {
            $read = $u->reads()->pluck('article_id');
            $cats = static::whereIn('id', $read->merge($u->likes()->pluck('articles.id')))->pluck('category')->merge($u->setting('minat.interests', []))->unique();
            $fol = $u->following()->pluck('users.id');
            $q->whereNotIn('articles.id', $read)->where('articles.user_id', '!=', $u->id)->where(fn ($w) => $w->whereIn('category', $cats)->orWhereIn('articles.user_id', $fol));
        }
        $r = $q->orderByDesc('views_count')->take($n)->get();
        if ($r->count() < $n) {
            $r = $r->merge(static::visibleTo($u)->with('user')->orderByDesc('views_count')->take($n)->get())->unique('id')->take($n);
        }
        return $r;
    }
}
