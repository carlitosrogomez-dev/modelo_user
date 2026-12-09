<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_returns_paginated_first_ten_users(): void
    {
        User::factory()->count(15)->create();

        $response = $this->getJson('/api/users');

        $response->assertOk()
            ->assertJsonPath('per_page', 10)
            ->assertJsonPath('total', 15)
            ->assertJsonPath('current_page', 1)
            ->assertJsonCount(10, 'data');

        $secondPage = $this->getJson('/api/users?page=2');

        $secondPage->assertOk()
            ->assertJsonPath('current_page', 2)
            ->assertJsonCount(5, 'data');
    }

    public function test_create_creates_a_user_with_hashed_password(): void
    {
        $response = $this->postJson('/api/users', [
            'username' => 'carlos_dev',
            'email' => 'carlos@example.com',
            'password' => 'secret123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.username', 'carlos_dev')
            ->assertJsonPath('user.email', 'carlos@example.com')
            ->assertJsonMissingPath('user.password');

        $user = User::where('email', 'carlos@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('secret123', $user->password));
    }

    public function test_login_returns_user_data_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'username' => 'ana_user',
            'email' => 'ana@example.com',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/users/login', [
            'email' => 'ana@example.com',
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.username', 'ana_user')
            ->assertJsonPath('user.email', 'ana@example.com')
            ->assertJsonMissingPath('user.password');
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'ana@example.com',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/users/login', [
            'email' => 'ana@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertUnauthorized();
    }

    public function test_update_username_updates_username_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'username' => 'old_name',
            'email' => 'user@example.com',
            'password' => 'password123',
        ]);

        $response = $this->putJson('/api/users/username', [
            'email' => 'user@example.com',
            'password' => 'password123',
            'new_username' => 'new_name',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.username', 'new_name');

        $this->assertSame('new_name', $user->fresh()->username);
    }

    public function test_update_username_rejects_wrong_password(): void
    {
        $user = User::factory()->create([
            'username' => 'old_name',
            'email' => 'user@example.com',
            'password' => 'password123',
        ]);

        $response = $this->putJson('/api/users/username', [
            'email' => 'user@example.com',
            'password' => 'invalid',
            'new_username' => 'new_name',
        ]);

        $response->assertUnauthorized();
        $this->assertSame('old_name', $user->fresh()->username);
    }

    public function test_update_email_updates_email_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'old@example.com',
            'password' => 'password123',
        ]);

        $response = $this->putJson('/api/users/email', [
            'email' => 'old@example.com',
            'password' => 'password123',
            'new_email' => 'new@example.com',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.email', 'new@example.com');

        $this->assertSame('new@example.com', $user->fresh()->email);
    }

    public function test_update_password_updates_password_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
            'password' => 'oldpass123',
        ]);

        $response = $this->putJson('/api/users/password', [
            'email' => 'user@example.com',
            'password' => 'oldpass123',
            'new_password' => 'newpass456',
        ]);

        $response->assertOk();
        $this->assertTrue(Hash::check('newpass456', $user->fresh()->password));
    }

    public function test_delete_removes_user_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'delete@example.com',
            'password' => 'password123',
        ]);

        $response = $this->deleteJson('/api/users', [
            'email' => 'delete@example.com',
            'password' => 'password123',
        ]);

        $response->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_delete_rejects_invalid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'delete@example.com',
            'password' => 'password123',
        ]);

        $response = $this->deleteJson('/api/users', [
            'email' => 'delete@example.com',
            'password' => 'wrongpass',
        ]);

        $response->assertUnauthorized();
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_user_seeder_creates_at_least_two_users(): void
    {
        $this->seed(UserSeeder::class);

        $this->assertGreaterThanOrEqual(2, User::count());
        $this->assertDatabaseHas('users', [
            'username' => 'usuario1',
            'email' => 'usuario1@example.com',
        ]);
        $this->assertDatabaseHas('users', [
            'username' => 'usuario2',
            'email' => 'usuario2@example.com',
        ]);
    }
}
