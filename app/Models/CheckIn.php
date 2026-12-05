<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Storage;

/**
 * "Tonight" check-in: what someone is watching right now. Friends-only.
 * Lives in friends' stories for 24h. Then:
 *  - "Just tonight" (keep = false): deleted completely, photo included (pruned daily, hidden immediately);
 *  - "Keep it" (keep = true): stays on the profile's "Tonights" grid and in friends' feed history.
 */
class CheckIn extends Model
{
    use Prunable;

    public const PHOTO_DISK = 'local'; // private (storage/app/private) - served only through CheckInPhotoController

    protected $fillable = ['user_id', 'tmdb_id', 'media_type', 'movie', 'caption', 'photo_path', 'keep', 'expires_at'];

    protected function casts(): array
    {
        return ['movie' => 'array', 'keep' => 'boolean', 'expires_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // Photos are personal data: remove the file with the check-in (incl. account deletion cascades handled in User).
        static::deleting(function (CheckIn $checkIn) {
            $checkIn->deletePhoto();
            $checkIn->comments()->delete();
            Activity::where('subject_type', $checkIn->getMorphClass())->where('subject_id', $checkIn->getKey())->delete();
        });
    }

    /** "Just tonight" check-ins older than 24h are deleted by `model:prune` (photo + activity go with them). */
    public function prunable(): Builder
    {
        return static::where('keep', false)->where('expires_at', '<', now());
    }

    /** Still visible: live, or kept. Expired "Just tonight" posts vanish right away, even before pruning. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->where('keep', true)->orWhere('expires_at', '>', now()));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(CheckInReaction::class);
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    public function isLive(): bool
    {
        return $this->expires_at->isFuture();
    }

    public function isGone(): bool
    {
        return !$this->keep && !$this->isLive();
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? route('check-ins.photo', $this) . '?v=' . $this->updated_at?->timestamp : null;
    }

    public function titleUrl(): string
    {
        return route($this->media_type === 'tv' ? 'show.show' : 'movie.show', $this->tmdb_id);
    }

    public function deletePhoto(): void
    {
        if ($this->photo_path) {
            Storage::disk(self::PHOTO_DISK)->delete($this->photo_path);
        }
    }
}
