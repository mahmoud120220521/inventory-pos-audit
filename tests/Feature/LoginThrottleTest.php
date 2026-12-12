<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_array_instead_of_an_email_is_rejected_without_a_server_error(): void
    {
        $this->post(route('user.doLogin'), ['email' => ['a'], 'password' => 'whatever'])
            ->assertSessionHasErrors('email');
    }

    public function test_sixth_failed_login_is_blocked_even_with_the_right_password(): void
    {
        $user = User::factory()->create(['email_verified_at' => now(), 'password' => bcrypt('correct-horse')]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('user.doLogin'), ['email' => $user->email, 'password' => 'wrong-pass']);
        }

        $this->post(route('user.doLogin'), ['email' => $user->email, 'password' => 'correct-horse'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post(route('user.doLogin'), ['email' => $user->email, 'password' => 'correct-horse']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_sixth_password_reset_request_is_blocked(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('password.email'), ['email' => 'nobody@example.com']);
        }

        $this->post(route('password.email'), ['email' => 'nobody@example.com'])->assertSessionHasErrors('email');
        $this->assertStringStartsWith('Too many attempts', session('errors')->first('email'));
    }
}
