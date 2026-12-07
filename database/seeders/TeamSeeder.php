<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TeamSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Top up with a few realistic users when the database is sparse.
        if (User::query()->count() < 6) {
            $extras = [
                ['name' => 'Alice Johnson', 'email' => 'alice@example.com'],
                ['name' => 'Bob Smith', 'email' => 'bob@example.com'],
                ['name' => 'Carol Davis', 'email' => 'carol@example.com'],
                ['name' => 'David Lee', 'email' => 'david@example.com'],
                ['name' => 'Emma Martinez', 'email' => 'emma@example.com'],
                ['name' => 'Frank Wilson', 'email' => 'frank@example.com'],
            ];

            foreach ($extras as $userData) {
                $user = User::firstOrCreate(
                    ['email' => $userData['email']],
                    [
                        'name' => $userData['name'],
                        'password' => Hash::make('password'),
                        'email_verified_at' => now(),
                    ]
                );

                $user->assignRole('member');
            }
        }

        $teamNames = [
            'Platform Engineering',
            'Product Design',
            'Growth & Analytics',
        ];

        $members = User::query()->orderBy('id')->get();

        foreach ($teamNames as $index => $teamName) {
            $team = Team::firstOrCreate(['name' => $teamName]);

            // Deterministically distribute existing users across the teams.
            $team->users()->syncWithoutDetaching(
                $members->slice($index * 4, 4)->pluck('id')
            );
        }
    }
}
