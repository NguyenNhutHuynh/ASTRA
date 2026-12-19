<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    public function test_user_can_register_with_valid_payload_and_activity_is_logged(): void
    {
        $res = $this->postJson('/api/v1/auth/register', [
            'name' => 'Lê Thu Hà',
            'email' => 'thuha@example.com',
            'password' => 'Secret1234',
            'password_confirmation' => 'Secret1234',
            'disclaimer_accepted' => true,
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'thuha@example.com')
            ->assertJsonPath('data.user.role', 'USER')
            ->assertHeader('X-Request-Id');

        $this->assertDatabaseHas('activity_logs', [
            'category' => 'AUTH',
            'action' => 'USER_REGISTERED',
        ]);
    }

    public function test_register_requires_disclaimer_acceptance(): void
    {
        $res = $this->postJson('/api/v1/auth/register', [
            'name' => 'Test User',
            'email' => 'nodisclaimer@example.com',
            'password' => 'Secret1234',
            'password_confirmation' => 'Secret1234',
            'disclaimer_accepted' => false,
        ]);

        $res->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::create([
            'name' => 'Hoàng Nam',
            'email' => 'hoangnam@example.com',
            'password' => Hash::make('Password123'),
            'role' => 'USER',
            'status' => 'ACTIVE',
        ]);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'hoangnam@example.com',
            'password' => 'Password123',
        ]);

        $login->assertOk()->assertJsonPath('success', true);
        $token = $login->json('data.token');
        $this->assertNotEmpty($token);

        $logout = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/auth/logout');

        $logout->assertOk()->assertJsonPath('data.logged_out', true);
        $this->assertSame(0, $user->fresh()->tokens()->count());
    }

    public function test_suspended_user_cannot_login(): void
    {
        User::create([
            'name' => 'Suspended User',
            'email' => 'blocked@example.com',
            'password' => Hash::make('Password123'),
            'role' => 'USER',
            'status' => 'SUSPENDED',
        ]);

        $res = $this->postJson('/api/v1/auth/login', [
            'email' => 'blocked@example.com',
            'password' => 'Password123',
        ]);

        $res->assertStatus(403)
            ->assertJsonPath('error.code', 'ACCOUNT_INACTIVE');
    }

    public function test_forgot_and_reset_password_flow_works_and_revokes_tokens(): void
    {
        $user = User::create([
            'name' => 'Reset User',
            'email' => 'reset@example.com',
            'password' => Hash::make('OldPass123'),
            'role' => 'USER',
            'status' => 'ACTIVE',
        ]);
        $user->createToken('old-device');

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'reset@example.com'])
            ->assertOk()
            ->assertJsonPath('success', true);

        $token = Password::broker()->createToken($user);

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $token,
            'email' => 'reset@example.com',
            'password' => 'NewPass456',
            'password_confirmation' => 'NewPass456',
        ])->assertOk()->assertJsonPath('data.password_reset', true);

        $this->assertTrue(Hash::check('NewPass456', $user->fresh()->password));
        $this->assertSame(0, $user->fresh()->tokens()->count());
    }
}
