<?php

namespace App\Livewire\Social;

use App\Models\CheckIn;
use App\Models\Comment;
use App\Models\DiaryEntry;
use App\Notifications\CommentReceived;
use App\Services\SocialGraph;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Comments under a check-in or a verdict/take. Who can read or write follows the post:
 * check-ins → friends only; takes → whoever can see the author's profile (writing needs a profile).
 * Comments from people you've blocked (or who blocked you) are hidden. The post's owner can
 * delete any comment on it; everyone can delete their own.
 */
class Comments extends Component
{
    #[Locked]
    public string $type;

    #[Locked]
    public int $targetId;

    public bool $open = false;

    public string $body = '';

    public function mount(string $type, int $targetId): void
    {
        abort_unless(isset(Comment::TYPES[$type]), 404);
        $this->type = $type;
        $this->targetId = $targetId;
    }

    public function toggle(): void
    {
        $this->open = !$this->open;
    }

    public function post(SocialGraph $graph): void
    {
        $viewer = auth()->user();
        abort_unless($viewer?->username, 403);
        $target = $this->target($graph);
        abort_if($graph->isBlockedBetween($viewer, $target->user), 403);

        $data = $this->validate(['body' => ['required', 'string', 'max:' . Comment::MAX_LENGTH]], [], ['body' => 'comment']);
        $text = trim(preg_replace('/\s+/u', ' ', $data['body']));
        if ($text === '') {
            $this->addError('body', 'Write something first.');

            return;
        }

        $key = 'comment:' . $viewer->id;
        if (RateLimiter::tooManyAttempts($key, 20)) {
            $this->addError('body', 'You’re commenting a lot. Take a breather and try again in a few minutes.');

            return;
        }
        RateLimiter::hit($key, 600);

        $comment = $target->comments()->create(['user_id' => $viewer->id, 'body' => $text]);
        if (!$target->user->is($viewer)) {
            $target->user->notify(new CommentReceived($viewer, $comment, $target));
        }

        $this->body = '';
        $this->open = true;
    }

    public function delete(int $commentId, SocialGraph $graph): void
    {
        $target = $this->target($graph);
        $comment = $target->comments()->findOrFail($commentId);
        $viewerId = auth()->id();
        abort_unless($viewerId && ($comment->user_id === $viewerId || $target->user_id === $viewerId), 403);
        $comment->delete();
    }

    /** The post, after checking the viewer may see it. */
    private function target(SocialGraph $graph): CheckIn|DiaryEntry
    {
        /** @var CheckIn|DiaryEntry $target */
        $target = (Comment::TYPES[$this->type])::with('user')->findOrFail($this->targetId);
        $viewer = auth()->user();

        $visible = $target instanceof CheckIn
            ? $graph->canViewFriendsContent($viewer, $target->user) && !$target->isGone()
            : $graph->canViewProfile($viewer, $target->user);
        abort_unless($visible, 403);

        return $target;
    }

    public function render(SocialGraph $graph)
    {
        $target = $this->target($graph);
        $viewer = auth()->user();
        $hidden = $viewer ? $graph->hiddenIds($viewer) : [];

        $query = $target->comments()->whereNotIn('user_id', $hidden);
        $count = (clone $query)->count();

        return view('livewire.social.comments', [
            'count' => $count,
            'comments' => $this->open ? $query->with('user')->oldest('id')->limit(100)->get() : collect(),
            'canPost' => (bool) $viewer?->username && !$graph->isBlockedBetween($viewer, $target->user),
            'isPostOwner' => $viewer && $target->user_id === $viewer->id,
        ]);
    }
}
