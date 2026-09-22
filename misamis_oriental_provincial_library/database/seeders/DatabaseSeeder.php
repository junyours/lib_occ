<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     * Run in dependency order:
     *   1. Categories
     *   2. Floor layouts
     *   3. Shelves + shelf sections
     *   4. Books + book copies
     */
    public function run(): void
    {
        // Create a default admin user
        \App\Models\User::updateOrCreate(
            ['email' => 'admin@library.com'],
            [
                'name'     => 'Admin User',
                'email'    => 'admin@library.com',
                'password' => Hash::make('password'),
                'role'     => 'admin',
            ]
        );

        $this->call([
            CategorySeeder::class,
            FloorLayoutSeeder::class,
            ShelfSeeder::class,
            BookSeeder::class,
            BorrowerSeeder::class,
            UserSeeder::class,
        ]);
    }
}