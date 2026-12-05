<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create(['username' => 'ana']);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('movie.index', absolute: false));
    }

    public function test_users_without_a_profile_go_straight_to_profile_setup_after_login(): void
    {
        $user = User::factory()->create(['username' => null]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('welcome', ['next' => route('movie.index', absolute: false)]));
    }

    public function test_profile_setup_keeps_the_page_they_were_heading_to(): void
    {
        $user = User::factory()->create(['username' => null]);

        $this->get('/profile')->assertRedirect('/login'); // remembers /profile as the intended page
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('welcome', ['next' => url('/profile')]));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
