<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CheckInReaction extends Model
{
    /** key => [colour emoji (App\Support\Emoji), label, notification verb]. "in" also adds the title to the reactor's watchlist. */
    public const REACTIONS = [
        'popcorn' => ['popcorn', 'Popcorn time', 'reacted to'],
        'laugh' => ['joy', 'Funny', 'laughed at'],
        'cry' => ['sob', 'Sad', 'cried at'],
        'scream' => ['scream', 'Scary', 'screamed at'],
        'love' => ['heart', 'Love it', 'loved'],
        'in' => ['raised-hand', 'I’m in', 'is in for'],
    ];

    protected $fillable = ['check_in_id', 'user_id', 'reaction'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function checkIn(): BelongsTo
    {
        return $this->belongsTo(CheckIn::class);
    }

    public function emoji(): string
    {
        return self::REACTIONS[$this->reaction][0] ?? 'thumbs-up';
    }

    public function label(): string
    {
        return self::REACTIONS[$this->reaction][1] ?? 'Reacted';
    }
}
