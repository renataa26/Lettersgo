<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory;
    use Notifiable;
    protected $fillable = ['name','username','email','password','bio','avatar','cover','is_private','blocked_at','settings','social_links','deactivated_at'];
    protected $hidden = ['password','remember_token'];
    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime','password' => 'hashed','is_private' => 'boolean','blocked_at' => 'datetime','deactivated_at' => 'datetime','settings' => 'array','social_links' => 'array'];
    }
    public function getRouteKeyName(): string
    {
        return 'username';
    }
    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }
    public function setting(string $key, $default = null)
    {
        return data_get($this->settings, $key, $default);
    }
    public function wants(string $type): bool
    {
        $k = ['reply' => 'comment','feedback' => 'comment','c_like' => 'community','c_comment' => 'community','c_post' => 'community','c_join' => 'community','mention' => 'comment'][$type] ?? $type;
        return (bool)$this->setting('notifikasi.web', true) && (bool)$this->setting("notifikasi.$k", true);
    }
    public function communities()
    {
        return $this->belongsToMany(Community::class, 'community_members')->withPivot('role')->withTimestamps();
    }
    public function articles()
    {
        return $this->hasMany(Article::class);
    }
    public function comments()
    {
        return $this->hasMany(Comment::class);
    }
    public function reads()
    {
        return $this->hasMany(Read::class);
    }
    public function collections()
    {
        return $this->hasMany(Koleksi::class);
    }
    public function activities()
    {
        return $this->hasMany(Activity::class);
    }
    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
    public function payouts()
    {
        return $this->hasMany(Payout::class, 'author_id');
    }
    public function followers()
    {
        return $this->belongsToMany(User::class, 'follows', 'author_id', 'follower_id')->withTimestamps();
    }
    public function following()
    {
        return $this->belongsToMany(User::class, 'follows', 'follower_id', 'author_id')->withTimestamps();
    }
    public function blocks()
    {
        return $this->belongsToMany(User::class, 'blocks', 'user_id', 'blocked_id')->withTimestamps();
    }
    public function mutes()
    {
        return $this->belongsToMany(User::class, 'mutes', 'user_id', 'muted_id')->withTimestamps();
    }
    public function likes()
    {
        return $this->belongsToMany(Article::class, 'likes')->withTimestamps();
    }
    public function saves()
    {
        return $this->belongsToMany(Article::class, 'saves')->withTimestamps();
    }
    public function hasPlus(): bool
    {
        $now = now();

        return $this->subscriptions()
            ->where('plan', 'plus')
            ->where('status', 'active')
            ->where('started_at', '<=', $now)
            ->where('ends_at', '>', $now)
            ->exists();
    }
    public function hasBlocked(User $u): bool
    {
        return $this->blocks()->where('blocked_id', $u->id)->exists();
    }
    public function avatarUrl(): ?string
    {
        return $this->avatar ? route('media', ['path' => $this->avatar]) : null;
    }
    public function initials(): string
    {
        return mb_strtoupper(collect(explode(' ', trim($this->name)))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->join(''));
    }
}
