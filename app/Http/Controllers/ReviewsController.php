<?php

namespace App\Http\Controllers;

use App\Models\DiaryEntry;
use App\Services\ExternalScores;
use App\Services\Tmdb;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * /reviews — what critics and audiences are saying.
 *  - "Latest": recent TMDB reviews for this week's trending movies & shows.
 *  - "What you watched": the same for titles in your Envydeo diary, next to your own verdict.
 * Full review text comes from TMDB's API. IMDb and Rotten Tomatoes don't offer their reviews
 * to other sites, so we show their scores (via OMDb, when OMDB_API_KEY is set) and link out.
 */
class ReviewsController extends Controller
{
    private const TITLES = 20;

    public function index(Request $request, Tmdb $tmdb, ExternalScores $scores)
    {
        $user = $request->user();
        $tab = $request->query('tab') === 'watched' && $user ? 'watched' : 'latest';

        if ($tab === 'watched') {
            $entries = DiaryEntry::where('user_id', $user->id)->latest('watched_on')->latest()->get()
                ->unique(fn ($e) => $e->media_type . '-' . $e->tmdb_id)->take(self::TITLES)->values();
            $titles = $entries->map(fn ($e) => ['id' => $e->tmdb_id, 'type' => $e->media_type, 'entry' => $e]);
        } else {
            $trending = $tmdb->get('/trending/all/week', [], Tmdb::HOURS_6)['results'] ?? [];
            $titles = collect($trending)
                ->filter(fn ($t) => in_array($t['media_type'] ?? null, ['movie', 'tv'], true))
                ->take(self::TITLES)
                ->map(fn ($t) => ['id' => $t['id'], 'type' => $t['media_type'], 'entry' => null])
                ->values();
        }

        $items = $this->withReviews($titles, $tmdb, $scores);

        // Latest: one stream of reviews, newest first. Watched: grouped per title, in diary order.
        $stream = $tab === 'latest'
            ? $items->flatMap(fn ($item) => collect($item['reviews'])->map(fn ($r) => $r + ['item' => $item]))
                ->sortByDesc(fn ($r) => $r['date']?->timestamp ?? 0)->take(40)->values()
            : collect();

        return view('reviews.index', [
            'tab' => $tab,
            'items' => $items,
            'stream' => $stream,
            'scoresEnabled' => $scores->enabled(),
        ]);
    }

    /**
     * Title details + TMDB reviews (one request per title, fetched in parallel and cached)
     * + IMDb / Rotten Tomatoes / Metacritic scores.
     */
    private function withReviews(Collection $titles, Tmdb $tmdb, ExternalScores $scores): Collection
    {
        $details = $tmdb->many(
            $titles->mapWithKeys(fn ($t) => [$t['type'] . '-' . $t['id'] => ["/{$t['type']}/{$t['id']}", ['append_to_response' => 'reviews,external_ids']]])->all(),
            Tmdb::HOURS_6
        );

        $items = $titles->map(function ($t) use ($details) {
            $d = $details[$t['type'] . '-' . $t['id']] ?? [];
            if (empty($d['id'])) {
                return null;
            }
            $imdbId = $d['imdb_id'] ?? $d['external_ids']['imdb_id'] ?? null;
            $title = $d['title'] ?? $d['name'] ?? '';

            return [
                'id' => $d['id'],
                'type' => $t['type'],
                'title' => $title,
                'year' => substr($d['release_date'] ?? $d['first_air_date'] ?? '', 0, 4),
                'poster_path' => $d['poster_path'] ?? null,
                'tmdb' => !empty($d['vote_average']) ? round($d['vote_average'], 1) : null,
                'imdb_id' => $imdbId,
                'entry' => $t['entry'],
                'url' => route($t['type'] === 'tv' ? 'show.show' : 'movie.show', $d['id']),
                'links' => array_filter([
                    'IMDb reviews' => $imdbId ? "https://www.imdb.com/title/{$imdbId}/reviews/" : null,
                    'Rotten Tomatoes' => 'https://www.rottentomatoes.com/search?search=' . rawurlencode($title),
                    'Letterboxd' => $t['type'] === 'movie' ? "https://letterboxd.com/tmdb/{$d['id']}/reviews/" : null,
                ]),
                'reviews' => collect($d['reviews']['results'] ?? [])
                    ->map(fn ($r) => [
                        'id' => $r['id'] ?? Str::random(8),
                        'author' => $r['author_details']['username'] ?? $r['author'] ?? 'TMDB user',
                        'rating' => $r['author_details']['rating'] ?? null,
                        'content' => trim(strip_tags((string) ($r['content'] ?? ''))),
                        'url' => $r['url'] ?? null,
                        'date' => !empty($r['updated_at'] ?? $r['created_at'] ?? null) ? Carbon::parse($r['updated_at'] ?? $r['created_at']) : null,
                    ])
                    ->filter(fn ($r) => $r['content'] !== '')
                    ->sortByDesc(fn ($r) => $r['date']?->timestamp ?? 0)
                    ->values()->all(),
            ];
        })->filter()->values();

        $external = $scores->forImdbIds($items->pluck('imdb_id')->all());

        return $items->map(fn ($i) => $i + ['scores' => $external[$i['imdb_id']] ?? null]);
    }
}
