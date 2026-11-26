<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AvatarTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_big_phone_photo_is_saved_as_a_small_square_jpeg_with_a_relative_url(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        // 4000×3000 and reported as ~5 MB: bigger than the old 2 MB limit.
        $photo = UploadedFile::fake()->image('IMG_1234.jpg', 4000, 3000)->size(5000);

        $this->actingAs($user)->from('/profile')
            ->patch('/profile', ['name' => $user->name, 'email' => $user->email, 'avatar' => $photo])
            ->assertSessionHasNoErrors()->assertRedirect('/profile');

        $media = $user->fresh()->getFirstMedia('avatar');
        $this->assertNotNull($media);
        $this->assertStringStartsWith('/storage/', $user->fresh()->avatarUrl()); // works from any host (phone, domain, IP)

        $stored = Storage::disk('public')->path($media->getPathRelativeToRoot());
        [$w, $h, $type] = getimagesize($stored);
        $this->assertSame([512, 512, IMAGETYPE_JPEG], [$w, $h, $type]);
        $this->assertFalse(@exif_read_data($stored, 'GPS')); // no location data
    }

    public function test_replacing_an_avatar_keeps_only_the_new_one(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        foreach (['a.png', 'b.png'] as $name) {
            $this->actingAs($user)->patch('/profile', ['name' => $user->name, 'email' => $user->email, 'avatar' => UploadedFile::fake()->image($name, 300, 300)]);
        }
        $this->assertSame(1, $user->fresh()->getMedia('avatar')->count());
    }

    public function test_non_images_and_huge_files_show_an_error(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->from('/profile')
            ->patch('/profile', ['name' => $user->name, 'email' => $user->email, 'avatar' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf')])
            ->assertSessionHasErrors('avatar');
        $this->actingAs($user)->from('/profile')
            ->patch('/profile', ['name' => $user->name, 'email' => $user->email, 'avatar' => UploadedFile::fake()->image('huge.jpg')->size(20000)])
            ->assertSessionHasErrors('avatar');

        $this->get('/profile')->assertSee('Change Avatar')->assertDontSee('ui-avatars.com');
    }
}
