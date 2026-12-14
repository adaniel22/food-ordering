<?php

namespace Tests\Unit;

use App\Services\OrderService;
use PHPUnit\Framework\TestCase;

class OrderServiceTest extends TestCase
{
    public function test_total_is_sum_of_unit_price_times_quantity(): void
    {
        $total = (new OrderService())->calculateTotal([
            ['unit_price' => 2000, 'quantity' => 2],
            ['unit_price' => 1500, 'quantity' => 1],
        ]);

        $this->assertSame(5500, $total);
    }

    public function test_total_of_empty_order_is_zero(): void
    {
        $this->assertSame(0, (new OrderService())->calculateTotal([]));
    }
}
