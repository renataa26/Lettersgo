<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Community extends Model
{
    protected $fillable = ['owner_id','name','slug','description','cover','avatar','category','rules','members_count','posts_count','last_activity_at'];

    protected function casts(): array
    {
        return ['last_activity_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members()
    {
        return $this->belongsToMany(User::class, 'community_members')->withPivot('role')->withTimestamps();
    }

    public function posts()
    {
        return $this->hasMany(CommunityPost::class);
    }

    public function coverUrl(): ?string
    {
        return $this->cover ? route('media', ['path' => $this->cover]) : null;
    }

    /** Peran pengguna di komunitas ini: owner, moderator, member, atau null. */
    public function roleOf(?User $u): ?string
    {
        if (!$u) {
            return null;
        }

        return $this->members()->where('users.id', $u->id)->first()?->pivot->role;
    }

    public function canModerate(?User $u): bool
    {
        if (!$u) {
            return false;
        }

        return in_array($this->roleOf($u), ['owner', 'moderator'], true);
    }

    /** Daftar aturan: satu aturan per baris. */
    public function ruleList(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)$this->rules))));
    }

    /** Hitung ulang penghitung anggota dan postingan. */
    public function refreshCounts(bool $touchActivity = false): void
    {
        $this->members_count = $this->members()->count();
        $this->posts_count = $this->posts()->count();
        if ($touchActivity) {
            $this->last_activity_at = now();
        }
        $this->save();
    }

    /** Membuat slug unik dari nama komunitas. */
    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'komunitas';
        if ($base === 'buat') {
            $base = 'buat-komunitas';
        }
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
