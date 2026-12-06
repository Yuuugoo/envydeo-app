<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A reaction pinned to a second of the title (a scream at 1:04:12), or a short text line. */
class WatchPartyReaction extends Model
{
    public const UPDATED_AT = null;

    /** key => [colour emoji (App\Support\Emoji), word used in summaries, button label]. */
    public const KINDS = [
        'scream' => ['scream', 'jumped', 'Scary'],
        'laugh' => ['joy', 'laughed', 'Funny'],
        'cry' => ['sob', 'cried', 'Sad'],
        'fire' => ['fire', 'loved it', 'Fire'],
        'mind' => ['mind-blown', 'mind blown', 'Mind blown'],
        'love' => ['heart', 'awww', 'Aww'],
    ];

    /** How a title page names the peak minute of each reaction. */
    public const PEAKS = [
        'scream' => 'Jumpiest moment',
        'laugh' => 'Biggest laugh',
        'cry' => 'Saddest moment',
        'fire' => 'Best scene',
        'mind' => 'Mind-blowing moment',
        'love' => 'Sweetest moment',
    ];

    protected $fillable = ['watch_party_id', 'watch_party_member_id', 'kind', 'body', 'position_s'];

    protected function casts(): array
    {
        return ['position_s' => 'integer', 'created_at' => 'datetime'];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(WatchPartyMember::class, 'watch_party_member_id');
    }

    public function emoji(): string
    {
        return self::KINDS[$this->kind][0] ?? 'speech';
    }
}
