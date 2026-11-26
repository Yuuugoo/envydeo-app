<?php

namespace App\Notifications;

use App\Models\CheckIn;
use App\Models\Comment;
use App\Models\DiaryEntry;
use App\Models\User;
use Illuminate\Support\Str;

/** "Ben commented on your Dune check-in: “no way, I’m in”" */
class CommentReceived extends SocialNotification
{
    public function __construct(User $actor, public Comment $comment, public CheckIn|DiaryEntry $target)
    {
        parent::__construct($actor);
    }

    protected function text(): string
    {
        $title = $this->target->movie['title'] ?? 'a movie';
        $what = $this->target instanceof CheckIn ? "your {$title} check-in" : "your take on {$title}";

        return "commented on {$what}: “" . Str::limit($this->comment->body, 60) . '”';
    }

    protected function url(): string
    {
        if ($this->target instanceof CheckIn) {
            return $this->target->isLive()
                ? route('movie.index', ['tonight' => $this->target->id])
                : ($this->target->user->profileUrl() ?? route('movie.index'));
        }

        return $this->target->titleUrl() . '#reviews';
    }

    protected function tag(): ?string
    {
        return 'comment:' . class_basename($this->target) . ':' . $this->target->id;
    }
}
