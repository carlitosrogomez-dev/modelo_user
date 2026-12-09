<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'usuario1@example.com'],
            [
                'username' => 'usuario1',
                'password' => 'password123',
            ]
        );

        User::firstOrCreate(
            ['email' => 'usuario2@example.com'],
            [
                'username' => 'usuario2',
                'password' => 'password123',
            ]
        );

        $currentCount = User::count();
        if ($currentCount < 12) {
            User::factory(12 - $currentCount)->create();
        }
    }
}
