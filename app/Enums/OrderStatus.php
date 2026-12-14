<?php

namespace App\Enums;

enum OrderStatus: string
{
    case RECEIVED = 'received';
    case PREPARING = 'preparing';
    case READY = 'ready';
    case DELIVERED = 'delivered';

    public function canTransitionTo(self $next): bool
    {
        $flow = self::cases();

        return array_search($next, $flow, true) === array_search($this, $flow, true) + 1;
    }
}

