<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A short comment on a check-in or a verdict/take. Who can read or write it follows the post:
 * check-ins are friends-only, takes follow the author's profile privacy.
 */
class Comment extends Model
{
    public const MAX_LENGTH = 280;

    /** commentable alias => model (used by the Comments component and reports). */
    public const TYPES = ['check_in' => CheckIn::class, 'diary_entry' => DiaryEntry::class];

    protected $fillable = ['user_id', 'body'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function commentable(): MorphTo
    {
        return $this->morphTo();
    }
}
