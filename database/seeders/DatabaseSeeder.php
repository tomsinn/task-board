<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            RoleSeeder::class,
            UserSeeder::class,
            TeamSeeder::class,
            ProjectSeeder::class,
            ClientSeeder::class,
            EpicSeeder::class,
            TaskSeeder::class,
            SprintSeeder::class,
            TaskCollaborationSeeder::class,
            InvoiceSeeder::class,
            TimeEntrySeeder::class,
            WikiPageSeeder::class,
        ]);
    }
}
