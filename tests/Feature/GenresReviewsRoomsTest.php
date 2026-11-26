<?php

namespace Tests\Feature;

use App\Livewire\Social\Feed;
use App\Models\DiaryEntry;
use App\Models\MatchRoom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class GenresReviewsRoomsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        $review = fn ($author, $text, $date, $rating = 8) => ['id' => md5($author . $text), 'author' => $author, 'author_details' => ['username' => $author, 'rating' => $rating], 'content' => $text, 'created_at' => $date, 'updated_at' => $date, 'url' => 'https://www.themoviedb.org/review/x'];
        Http::fake([
            'api.themoviedb.org/3/genre/movie/list*' => Http::response(['genres' => [['id' => 28, 'name' => 'Action'], ['id' => 35, 'name' => 'Comedy']]]),
            'api.themoviedb.org/3/genre/tv/list*' => Http::response(['genres' => [['id' => 18, 'name' => 'Drama']]]),
            'api.themoviedb.org/3/discover/movie*' => Http::response(['page' => 1, 'total_pages' => 3, 'results' => [['id' => 1, 'title' => 'Action Hero', 'poster_path' => '/a.jpg', 'genre_ids' => [28]]]]),
            'api.themoviedb.org/3/movie/now_playing*' => Http::response(['page' => 1, 'total_pages' => 1, 'results' => [['id' => 2, 'title' => 'In Cinemas Now', 'poster_path' => '/b.jpg', 'genre_ids' => [35]]]]),
            'api.themoviedb.org/3/discover/tv*' => Http::response(['page' => 1, 'total_pages' => 1, 'results' => [['id' => 3, 'name' => 'Drama Show', 'poster_path' => '/c.jpg', 'genre_ids' => [18]]]]),
            'api.themoviedb.org/3/trending/tv/day*' => Http::response(['page' => 1, 'total_pages' => 1, 'results' => [['id' => 4, 'name' => 'Trending Show', 'poster_path' => '/d.jpg', 'genre_ids' => []]]]),
            'api.themoviedb.org/3/trending/all/week*' => Http::response(['results' => [['id' => 550, 'media_type' => 'movie'], ['id' => 1399, 'media_type' => 'tv'], ['id' => 9, 'media_type' => 'person']]]),
            'api.themoviedb.org/3/movie/550*' => Http::response(['id' => 550, 'title' => 'Fight Club', 'release_date' => '1999-10-15', 'poster_path' => '/fc.jpg', 'vote_average' => 8.4, 'imdb_id' => 'tt0137523',
                'reviews' => ['results' => [$review('oldfan', 'Old but gold.', '2020-01-01T00:00:00Z'), $review('newfan', 'Still sharp in 2026.', '2026-11-20T00:00:00Z')]]]),
            'api.themoviedb.org/3/tv/1399*' => Http::response(['id' => 1399, 'name' => 'Game of Thrones', 'first_air_date' => '2011-04-17', 'poster_path' => '/got.jpg', 'vote_average' => 8.5,
                'external_ids' => ['imdb_id' => 'tt0944947'], 'reviews' => ['results' => [$review('dragonfan', 'Seasons 1–4 are perfect.', '2025-06-01T00:00:00Z', null)]]]),
            'www.omdbapi.com/*' => fn (HttpRequest $r) => Http::response(['Response' => 'True', 'imdbRating' => $r['i'] === 'tt0137523' ? '8.8' : '9.2',
                'Ratings' => [['Source' => 'Rotten Tomatoes', 'Value' => '79%'], ['Source' => 'Metacritic', 'Value' => '67/100']]]),
            'api.themoviedb.org/*' => Http::response(['results' => []]),
        ]);
    }

    // ------------------------------------------------------------------ genre filters

    public function test_movies_can_be_filtered_by_genre_and_pages_keep_it(): void
    {
        $this->get('/movies')->assertOk()->assertSee('Movies in theaters')->assertSee('In Cinemas Now')->assertSee('Action');

        $this->get('/movies?genre=28')->assertOk()
            ->assertSee('Action movies')->assertSee('Action Hero')->assertDontSee('In Cinemas Now')
            ->assertSee(route('movie.list', ['genre' => 28, 'page' => 2])); // pagination keeps the genre
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), '/discover/movie') && $r['with_genres'] == 28);

        $this->get('/movies?genre=99999')->assertOk()->assertSee('Movies in theaters'); // unknown genre → no filter
    }

    public function test_tv_shows_can_be_filtered_by_genre(): void
    {
        $this->get('/shows')->assertOk()->assertSee('Trending Show');
        $this->get('/shows?genre=18')->assertOk()->assertSee('Drama shows')->assertSee('Drama Show')->assertDontSee('Trending Show');
    }

    // ------------------------------------------------------------------ reviews

    public function test_latest_reviews_are_newest_first_with_outside_scores(): void
    {
        config(['services.omdb.key' => 'test-key']);

        $this->get('/reviews')->assertOk()
            ->assertSeeInOrder(['Still sharp in 2026.', 'Seasons 1–4 are perfect.', 'Old but gold.'])
            ->assertSee('IMDb <strong class="text-white">8.8</strong>', false)
            ->assertSee('79%')
            ->assertSee('https://www.imdb.com/title/tt0137523/reviews/', false)
            ->assertSee('https://letterboxd.com/tmdb/550/reviews/', false)
            ->assertDontSee('scores appear once an OMDb key is configured');
    }

    public function test_what_you_watched_shows_your_titles_next_to_their_reviews(): void
    {
        $user = User::factory()->create(['username' => 'ana']);
        DiaryEntry::create(['user_id' => $user->id, 'tmdb_id' => 1399, 'media_type' => 'tv', 'movie' => ['id' => 1399, 'title' => 'Game of Thrones', 'type' => 'tv'], 'verdict' => 'loved', 'watched_on' => now()->subDay()]);

        $this->get('/reviews?tab=watched')->assertOk()->assertSee('Still sharp in 2026.'); // guests just get Latest

        $this->actingAs($user)->get('/reviews?tab=watched')->assertOk()
            ->assertSee('Game of Thrones')->assertSee('You watched it last night')->assertSee('Loved it')
            ->assertSee('Seasons 1–4 are perfect.')->assertDontSee('Fight Club');
    }

    // ------------------------------------------------------------------ "Your rooms"

    public function test_your_rooms_skips_solo_decide_for_me_rooms(): void
    {
        $ana = User::factory()->create(['name' => 'Ana', 'username' => 'ana']);
        $room = fn (string $code, string $status) => MatchRoom::create([
            'code' => $code, 'status' => $status, 'source' => 'discover', 'filters' => ['region' => 'US'],
            'candidates' => [['id' => 1, 'title' => 'A']], 'expires_at' => now()->addDay(),
        ]);

        $solo = $room('SOLO22', 'voting');
        $solo->addParticipant('Ana', true, $ana->id);
        $group = $room('GROUP2', 'voting');
        $group->addParticipant('Ana', true, $ana->id);
        $group->addParticipant('Ben');
        $lobby = $room('LOBBY2', 'lobby');
        $lobby->addParticipant('Ana', true, $ana->id);

        Livewire::actingAs($ana)->test(Feed::class)
            ->assertSee('GROUP2')->assertSee('LOBBY2')->assertDontSee('SOLO22');
    }
}
