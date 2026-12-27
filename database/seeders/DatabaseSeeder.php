<?php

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
            DomainExtensionSeeder::class,
            CustomerSeeder::class,
            ContactSeeder::class,
            DomainSeeder::class,
        ]);
    }
}
