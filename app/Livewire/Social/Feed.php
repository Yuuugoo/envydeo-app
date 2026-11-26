<?php

namespace App\Livewire\Social;

use App\Models\MatchRoom;
use App\Models\User;
use App\Models\Watchlist;
use App\Models\WatchParty;
use App\Notifications\MovieNightInvite;
use App\Services\Feed as FeedService;
use App\Services\MovieNightRooms;
use App\Services\SocialGraph;
use App\Services\Tmdb;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use RuntimeException;

/**
 * The signed-in Home (home + friends in one page):
 *  - a "What are you watching tonight?" bar (opens the check-in sheet),
 *  - friends' "Tonight" stories (with the story viewer), your rooms (only ones with other people),
 *  - the friends feed with comments and "Load more",
 *  - sidebar (below the feed on phones): "You both want to watch" (one tap starts a
 *    Watchlist Showdown) and people to follow.
 */
class Feed extends Component
{
    /** Opens the Tonight viewer at this check-in (used by notification links). */
    #[Url]
    public ?int $tonight = null;

    public int $limit = 10; // small first page so the bottom (phones: "You both want to watch") stays reachable

    public function loadMore(): void
    {
        $this->limit = min($this->limit + 10, 150);
    }

    #[On('social-changed')]
    public function refreshFeed(): void
    {
        // re-render after follows/unfollows from suggestions
    }

    /** Start a Watchlist Showdown room and invite the people who also saved this movie. */
    public function startNight(int $tmdbId, SocialGraph $graph, MovieNightRooms $rooms)
    {
        $viewer = auth()->user();
        abort_unless($viewer?->username, 403);

        $people = $this->overlapPeople($viewer, $graph, $tmdbId);
        if ($people->isEmpty()) {
            return null;
        }
        if (RateLimiter::tooManyAttempts('tonight-night:' . $viewer->id, 10)) {
            $this->addError('night', 'Slow down a little: try again in a few minutes.');

            return null;
        }
        RateLimiter::hit('tonight-night:' . $viewer->id, 3600);

        try {
            $room = $rooms->create(['source' => 'watchlist'], $viewer->name, $viewer);
        } catch (RuntimeException $e) {
            $this->addError('night', $e->getMessage());

            return null;
        }

        Notification::send($people, new MovieNightInvite($viewer, $room));

        return $this->redirectRoute('movie-night.show', $room->code);
    }

    public function render(FeedService $feed, SocialGraph $graph, Tmdb $tmdb)
    {
        $viewer = auth()->user();
        $groups = $feed->tonight($viewer);
        $activities = $feed->activities($viewer, $this->limit);

        $openGroup = null;
        $openIndex = 0;
        if ($this->tonight) {
            foreach ($groups as $g => $group) {
                $i = $group['checkIns']->search(fn ($c) => $c->id === $this->tonight);
                if ($i !== false) {
                    [$openGroup, $openIndex] = [$g, $i];
                    break;
                }
            }
        }

        return view('livewire.social.feed', [
            'viewer' => $viewer,
            'groups' => $groups,
            'activities' => $activities,
            'hasMore' => $activities->count() >= $this->limit && $this->limit < 150,
            'suggestions' => $feed->suggestions($viewer),
            'openGroup' => $openGroup,
            'openIndex' => $openIndex,
            'overlaps' => $this->overlaps($viewer, $graph, $tmdb),
            'rooms' => $this->rooms($viewer),
            'parties' => $this->parties($viewer),
            'friendCount' => count($graph->friendIds($viewer)),
        ]);
    }

    // ------------------------------------------------------------------ helpers

    /** People you follow (not hidden) who also have movie $tmdbId on their watchlist. */
    private function overlapPeople(User $viewer, SocialGraph $graph, int $tmdbId): Collection
    {
        if (!Watchlist::movies()->where('user_id', $viewer->id)->where('tmdb_id', $tmdbId)->exists()) {
            return collect();
        }
        $ids = array_diff($graph->followingIds($viewer), $graph->hiddenIds($viewer));

        return User::whereIn('id', Watchlist::movies()->whereIn('user_id', $ids)->where('tmdb_id', $tmdbId)->pluck('user_id'))
            ->whereNotNull('username')->get();
    }

    /**
     * Movies and shows on your watchlist that people you follow also saved, most shared first.
     * [['movie' => tmdb detail, 'type' => movie|tv, 'people' => Collection<User>], ...]
     */
    private function overlaps(User $viewer, SocialGraph $graph, Tmdb $tmdb): Collection
    {
        $ids = array_diff($graph->followingIds($viewer), $graph->hiddenIds($viewer));
        if (!$ids) {
            return collect();
        }

        $mine = Watchlist::where('user_id', $viewer->id)->get(['tmdb_id', 'media_type'])
            ->map(fn ($w) => $w->media_type . '-' . $w->tmdb_id)->flip();
        $rows = Watchlist::whereIn('user_id', $ids)
            ->whereIn('tmdb_id', Watchlist::where('user_id', $viewer->id)->select('tmdb_id'))
            ->get(['user_id', 'tmdb_id', 'media_type', 'created_at'])
            ->filter(fn ($w) => isset($mine[$w->media_type . '-' . $w->tmdb_id]));
        if ($rows->isEmpty()) {
            return collect();
        }

        $top = $rows->groupBy(fn ($w) => $w->media_type . '-' . $w->tmdb_id)
            ->sortByDesc(fn ($g) => [$g->count(), $g->max('created_at')])
            ->take(4);

        $users = User::whereIn('id', $top->flatten()->pluck('user_id')->unique())->whereNotNull('username')->get()->keyBy('id');
        $details = $tmdb->many($top->map(fn ($g) => [$g->first()->tmdbPath()])->all(), Tmdb::DAY);

        return $top->map(fn ($g, $key) => [
            'movie' => $details[$key] ?? [],
            'type' => $g->first()->media_type,
            'people' => $g->pluck('user_id')->unique()->map(fn ($uid) => $users[$uid] ?? null)->filter()->values(),
        ])->filter(fn ($o) => !empty($o['movie']['id']) && $o['people']->isNotEmpty())->values();
    }

    /**
     * Movie Night rooms other people are in with you. Solo "Decide for me" rooms are throwaway and
     * never listed; your own lobbies show while they're fresh (waiting for friends).
     */
    private function rooms(User $viewer): Collection
    {
        return MatchRoom::active()
            ->where('status', '!=', 'matched')
            ->whereHas('participants', fn ($q) => $q->where('user_id', $viewer->id))
            ->where(fn ($q) => $q->has('participants', '>=', 2)
                ->orWhere(fn ($q) => $q->where('status', 'lobby')->where('created_at', '>', now()->subHours(12))))
            ->withCount('participants')->latest()->limit(4)->get();
    }

    private function parties(User $viewer): Collection
    {
        return WatchParty::active()
            ->whereHas('members', fn ($q) => $q->where('user_id', $viewer->id))
            ->where(fn ($q) => $q->has('members', '>=', 2)->orWhere('created_at', '>', now()->subHours(6)))
            ->withCount('members')->latest()->limit(4)->get();
    }
}
