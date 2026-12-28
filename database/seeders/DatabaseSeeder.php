<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Both seeders are idempotent, so this is safe to run on every
     * Docker container start (see docker/entrypoint.sh).
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            KostSeeder::class,
        ]);
    }
}
