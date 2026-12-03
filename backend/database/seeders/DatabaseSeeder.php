<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed only non-sensitive baseline configuration.
     * Never create default admin credentials here; use `php artisan app:provision-owner`.
     */
    public function run(): void
    {
        $this->call([
            SiteSettingsSeeder::class,
        ]);
    }
}
