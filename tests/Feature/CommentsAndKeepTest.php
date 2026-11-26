<?php

namespace Tests\Feature;

use App\Livewire\Social\CheckInCard;
use App\Livewire\Social\CheckInComposer;
use App\Livewire\Social\Comments;
use App\Livewire\Social\ReportModal;
use App\Models\Activity;
use App\Models\Block;
use App\Models\CheckIn;
use App\Models\Comment;
use App\Models\DiaryEntry;
use App\Models\Follow;
use App\Models\Report;
use App\Models\User;
use App\Notifications\CommentReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CommentsAndKeepTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Http::fake([
            'api.themoviedb.org/3/movie/*' => Http::response(['id' => 550, 'title' => 'Fight Club', 'poster_path' => '/p.jpg', 'release_date' => '1999-10-15']),
            'api.themoviedb.org/*' => Http::response(['results' => []]),
        ]);
    }

    private function user(string $username, bool $private = false): User
    {
        return User::factory()->create(['name' => ucfirst($username), 'username' => $username, 'is_private' => $private]);
    }

    private function friends(User $a, User $b): void
    {
        Follow::create(['follower_id' => $a->id, 'followee_id' => $b->id, 'status' => 'accepted']);
        Follow::create(['follower_id' => $b->id, 'followee_id' => $a->id, 'status' => 'accepted']);
    }

    private function checkIn(User $owner, bool $keep = false, bool $expired = false, bool $photo = false): CheckIn
    {
        $path = null;
        if ($photo) {
            $path = "check-ins/{$owner->id}/x.jpg";
            Storage::disk('local')->put($path, 'jpeg');
        }
        $checkIn = CheckIn::create([
            'user_id' => $owner->id, 'tmdb_id' => 550, 'media_type' => 'movie',
            'movie' => ['id' => 550, 'title' => 'Fight Club', 'type' => 'movie', 'poster_path' => '/p.jpg'],
            'photo_path' => $path, 'keep' => $keep, 'expires_at' => $expired ? now()->subHour() : now()->addDay(),
        ]);
        Activity::record($owner, 'checked_in', $checkIn, ['movie' => $checkIn->movie], 'friends');

        return $checkIn;
    }

    // ------------------------------------------------------------------ "Just tonight" vs "Keep it"

    public function test_the_composer_saves_the_choice_and_defaults_to_just_tonight(): void
    {
        $ana = $this->user('ana');
        $sheet = Livewire::actingAs($ana)->test(CheckInComposer::class)->call('openSheet')->call('choose', 550, 'movie');
        $sheet->call('share');
        $this->assertFalse(CheckIn::latest('id')->first()->keep);

        $sheet->call('openSheet')->call('choose', 550, 'movie')->set('keep', true)->call('share');
        $this->assertTrue(CheckIn::latest('id')->first()->keep);
    }

    public function test_just_tonight_check_ins_vanish_after_24h_and_are_deleted_with_their_photo(): void
    {
        [$ana, $ben] = [$this->user('ana'), $this->user('ben')];
        $this->friends($ana, $ben);
        $gone = $this->checkIn($ana, keep: false, expired: true, photo: true);
        $kept = $this->checkIn($ana, keep: true, expired: true);
        $gone->comments()->create(['user_id' => $ben->id, 'body' => 'nice']);

        // Hidden right away, before any cleanup runs.
        $this->actingAs($ben)->get(route('check-ins.photo', $gone))->assertNotFound();
        $this->actingAs($ben)->get('/@ana')->assertOk()->assertSee('Tonights');
        $this->assertSame([$kept->id], CheckIn::visible()->pluck('id')->all());
        Livewire::actingAs($ben)->test(CheckInCard::class, ['checkInId' => $kept->id])->assertSee('Kept');

        // The hourly prune deletes it for good: row, photo, comments and feed post.
        $this->artisan('model:prune', ['--model' => [CheckIn::class]]);
        $this->assertNull(CheckIn::find($gone->id));
        Storage::disk('local')->assertMissing($gone->photo_path);
        $this->assertSame(0, Comment::count());
        $this->assertSame(1, Activity::where('type', 'checked_in')->count());
        $this->assertNotNull(CheckIn::find($kept->id), '"Keep it" check-ins stay');
    }

    public function test_only_the_owner_can_switch_keep_while_it_is_live(): void
    {
        [$ana, $ben] = [$this->user('ana'), $this->user('ben')];
        $this->friends($ana, $ben);
        $checkIn = $this->checkIn($ana);

        Livewire::actingAs($ben)->test(CheckInCard::class, ['checkInId' => $checkIn->id])->call('toggleKeep')->assertForbidden();
        Livewire::actingAs($ana)->test(CheckInCard::class, ['checkInId' => $checkIn->id])->call('toggleKeep');
        $this->assertTrue($checkIn->fresh()->keep);
    }

    // ------------------------------------------------------------------ comments

    public function test_friends_comment_on_check_ins_and_the_owner_is_notified(): void
    {
        Notification::fake();
        [$ana, $ben, $stranger] = [$this->user('ana'), $this->user('ben'), $this->user('stranger')];
        $this->friends($ana, $ben);
        $checkIn = $this->checkIn($ana);

        Livewire::actingAs($ben)->test(Comments::class, ['type' => 'check_in', 'targetId' => $checkIn->id])
            ->set('body', '  no way,   I’m in  ')->call('post')->assertHasNoErrors()
            ->assertSee('no way, I’m in')->assertSee('1 comment');
        $this->assertSame('no way, I’m in', Comment::first()->body);
        Notification::assertSentTo($ana, CommentReceived::class, fn ($n) => str_contains($n->toArray($ana)['text'], 'commented on your Fight Club check-in'));

        // Check-ins are friends-only: strangers can't read or write.
        Livewire::actingAs($stranger)->test(Comments::class, ['type' => 'check_in', 'targetId' => $checkIn->id])->assertForbidden();

        // Commenting on your own post doesn't notify you.
        Livewire::actingAs($ana)->test(Comments::class, ['type' => 'check_in', 'targetId' => $checkIn->id])->set('body', 'thanks!')->call('post');
        Notification::assertSentToTimes($ana, CommentReceived::class, 1);
    }

    public function test_comments_on_takes_follow_profile_privacy_and_blocks(): void
    {
        [$ana, $ben, $priv] = [$this->user('ana'), $this->user('ben'), $this->user('priv', private: true)];
        $take = DiaryEntry::create(['user_id' => $ana->id, 'tmdb_id' => 550, 'media_type' => 'movie', 'movie' => ['id' => 550, 'title' => 'Fight Club'], 'verdict' => 'loved', 'review' => 'Rules 1 and 2.', 'watched_on' => now()]);
        $hidden = DiaryEntry::create(['user_id' => $priv->id, 'tmdb_id' => 550, 'media_type' => 'movie', 'movie' => ['id' => 550, 'title' => 'Fight Club'], 'verdict' => 'good', 'watched_on' => now()]);

        // Public profile: anyone with a profile can comment; guests can read.
        Livewire::actingAs($ben)->test(Comments::class, ['type' => 'diary_entry', 'targetId' => $take->id])->set('body', 'Same!')->call('post')->assertHasNoErrors();
        auth()->logout();
        Livewire::test(Comments::class, ['type' => 'diary_entry', 'targetId' => $take->id])->call('toggle')->assertSee('Same!')->assertSee('Sign in');

        // Private profile you don't follow: nothing.
        Livewire::actingAs($ben)->test(Comments::class, ['type' => 'diary_entry', 'targetId' => $hidden->id])->assertForbidden();

        // Blocked: can't comment, and their comments are hidden from the blocker.
        Block::create(['blocker_id' => $ana->id, 'blocked_id' => $ben->id]);
        $this->app->forgetScopedInstances();
        Livewire::actingAs($ben)->test(Comments::class, ['type' => 'diary_entry', 'targetId' => $take->id])->assertForbidden(); // can't even see it
        $this->app->forgetScopedInstances();
        Livewire::actingAs($ana)->test(Comments::class, ['type' => 'diary_entry', 'targetId' => $take->id])->call('toggle')->assertDontSee('Same!');
    }

    public function test_who_can_delete_and_report_comments(): void
    {
        [$ana, $ben, $cara] = [$this->user('ana'), $this->user('ben'), $this->user('cara')];
        $this->friends($ana, $ben);
        $this->friends($ana, $cara);
        $checkIn = $this->checkIn($ana);
        $bens = $checkIn->comments()->create(['user_id' => $ben->id, 'body' => 'from ben']);
        $caras = $checkIn->comments()->create(['user_id' => $cara->id, 'body' => 'from cara']);

        // Someone else's comment on someone else's post: no.
        Livewire::actingAs($cara)->test(Comments::class, ['type' => 'check_in', 'targetId' => $checkIn->id])->call('delete', $bens->id)->assertForbidden();
        // Your own comment: yes. Any comment on your own post: yes.
        Livewire::actingAs($cara)->test(Comments::class, ['type' => 'check_in', 'targetId' => $checkIn->id])->call('delete', $caras->id);
        Livewire::actingAs($ana)->test(Comments::class, ['type' => 'check_in', 'targetId' => $checkIn->id])->call('delete', $bens->id);
        $this->assertSame(0, Comment::count());

        $bad = $checkIn->comments()->create(['user_id' => $ben->id, 'body' => 'spam spam']);
        Livewire::actingAs($cara)->test(ReportModal::class)->call('openSheet', 'comment', $bad->id)->call('submit')->assertSet('sent', true);
        $this->assertSame(1, Report::where('reportable_type', $bad->getMorphClass())->count());
    }

    public function test_deleting_a_post_or_an_account_removes_its_comments(): void
    {
        [$ana, $ben] = [$this->user('ana'), $this->user('ben')];
        $this->friends($ana, $ben);
        $checkIn = $this->checkIn($ana);
        $checkIn->comments()->create(['user_id' => $ben->id, 'body' => 'one']);
        $other = $this->checkIn($ben);
        $other->comments()->create(['user_id' => $ana->id, 'body' => 'two']);

        $checkIn->delete();
        $this->assertSame(1, Comment::count());
        $ana->delete();
        $this->assertSame(0, Comment::count());
    }
}
