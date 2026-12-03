<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeder de la base CENTRALE (php artisan db:seed).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            FormuleSeeder::class,
        ]);
    }
}
