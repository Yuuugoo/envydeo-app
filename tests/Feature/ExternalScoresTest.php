<?php

namespace Tests\Feature;

use App\Services\ExternalScores;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExternalScoresTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['services.omdb.key' => 'test-key']);
    }

    public function test_scores_are_fetched_once_and_cached_for_a_day(): void
    {
        Http::fake(['www.omdbapi.com/*' => Http::response(['Response' => 'True', 'imdbRating' => '8.8', 'Ratings' => [['Source' => 'Rotten Tomatoes', 'Value' => '79%']]])]);
        $scores = app(ExternalScores::class);

        $this->assertSame(['8.8', '79%'], [$scores->forImdbId('tt0137523')['imdb'], $scores->forImdbId('tt0137523')['rotten_tomatoes']]);
        Http::assertSentCount(1);
    }

    public function test_hitting_the_daily_limit_pauses_omdb_and_caches_nothing(): void
    {
        Http::fake(['www.omdbapi.com/*' => Http::response(['Response' => 'False', 'Error' => 'Request limit reached!'], 401)]);
        $scores = app(ExternalScores::class);

        $this->assertNull($scores->forImdbId('tt0137523'));
        $this->assertTrue(Cache::has('omdb:paused'));
        $this->assertFalse(Cache::has('omdb:tt0137523'), 'a quota error must not be remembered as "no scores"');

        $scores->forImdbIds(['tt0944947', 'tt0137523']);
        Http::assertSentCount(1); // paused: no more calls until it resets
    }

    public function test_without_a_key_nothing_is_called(): void
    {
        config(['services.omdb.key' => null]);
        Http::fake();

        $this->assertNull(app(ExternalScores::class)->forImdbId('tt0137523'));
        Http::assertNothingSent();
    }
}
