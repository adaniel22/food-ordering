<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        User::factory()->create([
            'name' => 'Test Customer',
            'email' => 'customer@example.com',
        ]);

        $owner = User::factory()->restaurant()->create([
            'name' => 'Test Restaurant Owner',
            'email' => 'restaurant@example.com',
        ]);

        Restaurant::factory()->for($owner)->has(MenuItem::factory()->count(5))->create(['name' => 'Pizza Place']);

        Restaurant::factory()->count(3)->has(MenuItem::factory()->count(5))->create();
    }
}
