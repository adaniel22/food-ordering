<?php

namespace App\Enums;

enum OrderStatus: string
{
    case RECEIVED = 'received';
    case PREPARING = 'preparing';
    case READY = 'ready';
    case DELIVERED = 'delivered';
}
