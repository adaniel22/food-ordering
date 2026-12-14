<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_and_role_cannot_be_chosen(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'secret123',
            'role' => 'restaurant',
        ])->assertCreated()->assertJsonPath('user.role', 'customer')->assertJsonStructure([
                'user' => [
                    'id',
                    'name',
                    'email',
                    'role'
                ],
                'token'
            ]);
    }

    public function test_user_can_login(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/auth/login',
            ['email' => $user->email, 'password' => 'password'])->assertOk()->assertJsonStructure(['user', 'token']);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/auth/login',
            ['email' => $user->email, 'password' => 'wrong-password'])->assertUnauthorized();
    }

    public function test_who_am_i_returns_the_authenticated_user(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/auth/who-am-i')->assertOk()->assertJsonPath('data.email', $user->email);
    }

    public function test_who_am_i_requires_authentication(): void
    {
        $this->getJson('/api/auth/who-am-i')->assertUnauthorized();
    }
}
