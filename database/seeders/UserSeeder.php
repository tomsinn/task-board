<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Hardcoded users
        $users = [
            [
                'name' => 'Super Admin',
                'email' => 'super@example.com',
                'role' => 'super-admin',
            ],
            [
                'name' => 'Admin User',
                'email' => 'admin@example.com',
                'role' => 'admin',
            ],
            [
                'name' => 'Editor User',
                'email' => 'editor@example.com',
                'role' => 'editor',
            ],
            [
                'name' => 'Member User',
                'email' => 'member@example.com',
                'role' => 'member',
            ],
            [
                'name' => 'Viewer User',
                'email' => 'viewer@example.com',
                'role' => 'viewer',
            ],
        ];

        foreach ($users as $userData) {
            $user = User::firstOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            );

            $user->syncRoles([$userData['role']]);
        }

        // Random Members (only when fewer than 30 users exist, to stay idempotent)
        if (User::count() < 30) {
            User::factory()
                ->count(30 - User::count())
                ->create()
                ->each(function (User $user): void {
                    $user->assignRole('member');
                });
        }
    }
}
