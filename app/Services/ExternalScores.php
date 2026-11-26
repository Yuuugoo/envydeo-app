<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * IMDb / Rotten Tomatoes / Metacritic scores via the OMDb API (free key: https://www.omdbapi.com/apikey.aspx).
 * Set OMDB_API_KEY in .env. Without a key this quietly returns nothing and the UI hides the scores.
 * Results are cached for a day to stay within OMDb's daily limit.
 */
class ExternalScores
{
    /** Set when OMDb says the daily quota is used up (or the key is rejected). */
    private const PAUSED = 'omdb:paused';

    public function enabled(): bool
    {
        return filled(config('services.omdb.key'));
    }

    /** @return array{imdb: ?string, imdb_votes: ?string, rotten_tomatoes: ?string, metacritic: ?string}|null */
    public function forImdbId(?string $imdbId): ?array
    {
        return $this->forImdbIds([$imdbId])[$imdbId] ?? null;
    }

    /**
     * Scores for many titles at once: cache hits are read, misses are fetched concurrently.
     *
     * @param  array<int, ?string>  $imdbIds
     * @return array<string, array|null> keyed by IMDb id
     */
    public function forImdbIds(array $imdbIds): array
    {
        $ids = array_values(array_unique(array_filter($imdbIds, fn ($id) => $id && preg_match('/^tt\d+$/', $id))));
        if (!$this->enabled() || !$ids) {
            return [];
        }

        $out = [];
        $missing = [];
        foreach ($ids as $id) {
            if (Cache::has("omdb:{$id}")) {
                $out[$id] = Cache::get("omdb:{$id}");
            } else {
                $missing[] = $id;
            }
        }

        // Daily quota used up (free key: 1,000/day): serve only what's cached until it resets.
        if (Cache::has(self::PAUSED)) {
            return $out;
        }

        foreach (array_chunk($missing, 10) as $chunk) {
            try {
                $responses = Http::pool(fn ($pool) => array_map(
                    fn ($id) => $pool->as($id)->timeout(5)->get('https://www.omdbapi.com/', ['i' => $id, 'apikey' => config('services.omdb.key')]),
                    $chunk
                ));
            } catch (\Throwable $e) {
                Log::warning('OMDb requests failed', ['error' => $e->getMessage()]);
                continue;
            }
            foreach ($chunk as $id) {
                $response = $responses[$id] ?? null;
                if (!$response instanceof \Illuminate\Http\Client\Response) {
                    continue; // connection failure: not cached, try again next time
                }
                $data = $response->json() ?? [];
                $error = (string) ($data['Error'] ?? '');

                // Quota reached or key rejected: stop calling OMDb for a while, and don't cache "no scores".
                if ($response->status() === 401 || stripos($error, 'limit') !== false || stripos($error, 'api key') !== false) {
                    Cache::put(self::PAUSED, true, stripos($error, 'limit') !== false ? now()->addHours(6) : now()->addHour());
                    Log::warning('OMDb paused', ['status' => $response->status(), 'error' => $error]);

                    return $out;
                }
                if (!$response->successful()) {
                    continue;
                }
                // A real answer ("found" or "no such title") is cached for a day.
                $out[$id] = $this->parse($data);
                Cache::put("omdb:{$id}", $out[$id], Tmdb::DAY);
            }
        }

        return $out;
    }

    private function parse(array $data): ?array
    {
        if (($data['Response'] ?? 'False') !== 'True') {
            return null;
        }

        $ratings = collect($data['Ratings'] ?? [])->pluck('Value', 'Source');
        $clean = fn ($v) => $v && $v !== 'N/A' ? $v : null;

        return [
            'imdb' => $clean($data['imdbRating'] ?? null),
            'imdb_votes' => $clean($data['imdbVotes'] ?? null),
            'rotten_tomatoes' => $clean($ratings['Rotten Tomatoes'] ?? null),
            'metacritic' => $clean($ratings['Metacritic'] ?? null),
        ];
    }
}
