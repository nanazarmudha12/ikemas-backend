<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register()
    {
        $this->postJson('/api/register', [
            'name' => 'Budi',
            'email' => 'budi@mail.com',
            'password' => 'rahasia123',
        ])->assertStatus(201);

        $this->assertDatabaseHas('users', ['email' => 'budi@mail.com']);
    }

    public function test_user_can_verify_otp()
    {
        User::factory()->create([
            'email' => 'budi@mail.com',
            'email_verified_at' => null,
            'otp' => Hash::make('123456'),
            'otp_expires_at' => now()->addMinutes(5),
        ]);

        $this->postJson('/api/verify-otp', [
            'email' => 'budi@mail.com',
            'otp' => '123456',
        ])->assertStatus(200)->assertJsonStructure(['token']);

        $this->assertNotNull(User::where('email', 'budi@mail.com')->first()->email_verified_at);
    }

    public function test_wrong_otp_is_rejected()
    {
        User::factory()->create([
            'email' => 'budi@mail.com',
            'email_verified_at' => null,
            'otp' => Hash::make('123456'),
            'otp_expires_at' => now()->addMinutes(5),
        ]);

        $this->postJson('/api/verify-otp', [
            'email' => 'budi@mail.com',
            'otp' => '000000',
        ])->assertStatus(422);
    }

    public function test_unverified_user_cannot_login()
    {
        User::factory()->create([
            'email' => 'budi@mail.com',
            'email_verified_at' => null,
        ]);

        $this->postJson('/api/login', [
            'email' => 'budi@mail.com',
            'password' => 'password',
        ])->assertStatus(403);
    }

    public function test_verified_user_can_login()
    {
        User::factory()->create(['email' => 'budi@mail.com']);

        $this->postJson('/api/login', [
            'email' => 'budi@mail.com',
            'password' => 'password',
        ])->assertStatus(200)->assertJsonStructure(['token']);
    }

    public function test_login_with_wrong_password_fails()
    {
        User::factory()->create(['email' => 'budi@mail.com']);

        $this->postJson('/api/login', [
            'email' => 'budi@mail.com',
            'password' => 'salah',
        ])->assertStatus(401);
    }

    public function test_user_can_logout()
    {
        $user = User::factory()->create();
        $token = $user->createToken('auth')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/logout')
            ->assertStatus(200);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}