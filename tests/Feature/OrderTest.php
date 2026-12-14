<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_place_order_and_total_is_calculated(): void
    {
        $customer = User::factory()->create();
        $restaurant = Restaurant::factory()->create();
        $pizza = MenuItem::factory()->for($restaurant)->create(['price' => 2000]);
        $soup = MenuItem::factory()->for($restaurant)->create(['price' => 1500]);

        Sanctum::actingAs($customer);

        $this->postJson('/api/orders', [
            'customerId' => $customer->id,
            'restaurantId' => $restaurant->id,
            'items' => [
                ['itemId' => $pizza->id, 'quantity' => 2, 'specialInstructions' => 'Extra cheese'],
                ['itemId' => $soup->id, 'quantity' => 1],
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('data.totalPrice', 5500)
            ->assertJsonPath('data.status', 'received')
            ->assertJsonCount(2, 'data.items');

        $this->assertDatabaseHas('order_items', [
            'menu_item_id' => $pizza->id,
            'quantity' => 2,
            'unit_price' => 2000,
            'special_instructions' => 'Extra cheese',
        ]);
    }

    public function test_order_fails_when_item_belongs_to_another_restaurant(): void
    {
        $customer = User::factory()->create();
        $restaurant = Restaurant::factory()->create();
        $foreignItem = MenuItem::factory()->create();

        Sanctum::actingAs($customer);

        $this->postJson('/api/orders', [
            'customerId' => $customer->id,
            'restaurantId' => $restaurant->id,
            'items' => [['itemId' => $foreignItem->id, 'quantity' => 1]],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_customer_cannot_place_order_for_someone_else(): void
    {
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $item = MenuItem::factory()->create();

        Sanctum::actingAs($customer);

        $this->postJson('/api/orders', [
            'customerId' => $otherCustomer->id,
            'restaurantId' => $item->restaurant_id,
            'items' => [['itemId' => $item->id, 'quantity' => 1]],
        ])->assertForbidden();
    }

    public function test_guest_cannot_place_order(): void
    {
        $this->postJson('/api/orders', [])->assertUnauthorized();
    }

    public function test_restaurant_sees_only_its_own_orders(): void
    {
        $owner = User::factory()->restaurant()->create();
        $restaurant = Restaurant::factory()->for($owner)->create();
        Order::factory()->count(2)->for($restaurant)->create();
        Order::factory()->create();

        Sanctum::actingAs($owner);

        $this->getJson('/api/orders')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $order = Order::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/orders/{$order->id}")->assertForbidden();
    }

    public function test_restaurant_can_move_order_to_the_next_status(): void
    {
        $owner = User::factory()->restaurant()->create();
        $order = Order::factory()->for(Restaurant::factory()->for($owner))->create();

        Sanctum::actingAs($owner);

        $this->patchJson("/api/orders/{$order->id}", ['status' => 'preparing'])
            ->assertOk()
            ->assertJsonPath('data.status', 'preparing');
    }

    public function test_status_cannot_skip_steps(): void
    {
        $owner = User::factory()->restaurant()->create();
        $order = Order::factory()->for(Restaurant::factory()->for($owner))->create();

        Sanctum::actingAs($owner);

        $this->patchJson("/api/orders/{$order->id}", ['status' => 'delivered'])->assertConflict();

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'received']);
    }

    public function test_invalid_status_value_is_rejected(): void
    {
        $owner = User::factory()->restaurant()->create();
        $order = Order::factory()->for(Restaurant::factory()->for($owner))->create();

        Sanctum::actingAs($owner);

        $this->patchJson("/api/orders/{$order->id}", ['status' => 'cancelled'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_customer_cannot_update_order_status(): void
    {
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer)->create();

        Sanctum::actingAs($customer);

        $this->patchJson("/api/orders/{$order->id}", ['status' => 'preparing'])->assertForbidden();
    }
}
