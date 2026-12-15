<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModerationLog extends Model
{
    protected $fillable = ['subject_type','subject_id','action','reason','score'];

    public static function record(string $type, int $id, string $action, ?string $reason = null, int $score = 0): void
    {
        static::create(['subject_type' => $type, 'subject_id' => $id, 'action' => $action, 'reason' => $reason ? mb_substr($reason, 0, 255) : null, 'score' => $score]);
    }
}
