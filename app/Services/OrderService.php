<?php

namespace App\Services;

use App\Contracts\OrderServiceInterface;
use App\Enums\OrderStatus;
use App\Models\MenuItem;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderService implements OrderServiceInterface
{
    /**
     * @throws Throwable
     */
    public function create(int $customerId, int $restaurantId, array $items): Order
    {
        $menuItems = MenuItem::query()->where('restaurant_id', $restaurantId)->whereIn('id',
                array_column($items, 'itemId'))->get()->keyBy('id');

        if ($menuItems->count() !== count($items)) {
            throw ValidationException::withMessages([
                'items' => 'All items must belong to the selected restaurant.',
            ]);
        }

        $lines = array_map(fn(array $item) => [
            'menu_item_id' => $item['itemId'],
            'quantity' => $item['quantity'],
            'unit_price' => $menuItems[$item['itemId']]->price,
            'special_instructions' => $item['specialInstructions'] ?? null,
        ], $items);

        return DB::transaction(function () use ($customerId, $restaurantId, $lines) {
            $order = Order::query()->create([
                'user_id' => $customerId,
                'restaurant_id' => $restaurantId,
                'status' => OrderStatus::RECEIVED,
                'total_price' => $this->calculateTotal($lines),
            ]);

            $order->items()->createMany($lines);

            return $order;
        });
    }

    public function calculateTotal(array $lines): int
    {
        return array_sum(array_map(fn(array $line) => $line['unit_price'] * $line['quantity'], $lines));
    }
}