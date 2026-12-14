<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\Restaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestaurantTest extends TestCase
{
    use RefreshDatabase;
    public function test_lists_all_restaurants(): void
    {
        Restaurant::factory()->count(3)->create();

        $this->getJson('/api/restaurants')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_restaurant_details_include_the_menu(): void
    {
        $restaurant = Restaurant::factory()->has(MenuItem::factory()->count(3))->create();

        $this->getJson("/api/restaurants/{$restaurant->id}")
            ->assertOk()
            ->assertJsonCount(3, 'data.menu');
    }

    public function test_menu_contains_only_that_restaurants_items(): void
    {
        $restaurant = Restaurant::factory()->has(MenuItem::factory()->count(2))->create();
        MenuItem::factory()->create();

        $this->getJson("/api/restaurants/{$restaurant->id}/menu")
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_unknown_restaurant_returns_404(): void
    {
        $this->getJson('/api/restaurants/1010101')->assertNotFound();
    }
}
