<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginThrottleTest extends TestCase
{
    use RefreshDatabase;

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
}
