<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_credentials_issue_a_sanctum_token(): void
    {
        User::factory()->create(['email' => 'admin@example.test', 'password' => Hash::make('correct-password')]);

        $this->postJson('/api/v1/auth/login', ['email' => 'admin@example.test', 'password' => 'correct-password', 'device_name' => 'test-suite'])
            ->assertOk()
            ->assertJsonStructure(['data' => ['user' => ['id', 'email'], 'token']]);
    }

    public function test_invalid_credentials_do_not_issue_a_token(): void
    {
        User::factory()->create(['email' => 'admin@example.test', 'password' => Hash::make('correct-password')]);

        $this->postJson('/api/v1/auth/login', ['email' => 'admin@example.test', 'password' => 'wrong-password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }
}
