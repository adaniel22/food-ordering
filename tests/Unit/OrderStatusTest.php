<?php

namespace Tests\Unit;

use App\Enums\OrderStatus;
use PHPUnit\Framework\TestCase;

class OrderStatusTest extends TestCase
{
    public function test_status_can_move_to_the_next_step(): void
    {
        $this->assertTrue(OrderStatus::RECEIVED->canTransitionTo(OrderStatus::PREPARING));
        $this->assertTrue(OrderStatus::PREPARING->canTransitionTo(OrderStatus::READY));
        $this->assertTrue(OrderStatus::READY->canTransitionTo(OrderStatus::DELIVERED));
    }

    public function test_status_cannot_skip_steps_or_go_back(): void
    {
        $this->assertFalse(OrderStatus::RECEIVED->canTransitionTo(OrderStatus::DELIVERED));
        $this->assertFalse(OrderStatus::READY->canTransitionTo(OrderStatus::PREPARING));
        $this->assertFalse(OrderStatus::DELIVERED->canTransitionTo(OrderStatus::DELIVERED));
    }
}
