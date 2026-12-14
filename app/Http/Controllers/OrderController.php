<?php

namespace App\Http\Controllers;

use App\Contracts\OrderServiceInterface;
use App\Enums\UserRole;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    public function __construct(private readonly OrderServiceInterface $orderService)
    {
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== UserRole::CUSTOMER) {
            return response()->json(['message' => 'Only customers can place orders.'], 403);
        }

        if ($request->integer('customerId') !== $user->id) {
            return response()->json(['message' => 'You can only place orders for yourself.'], 403);
        }

        $order = $this->orderService->create(
            $user->id,
            $request->integer('restaurantId'),
            $request->validated('items'),
        );

        return (new OrderResource($order->load(['items.menuItem', 'user', 'restaurant'])))
            ->response()
            ->setStatusCode(201);
    }
}
