<?php

namespace App\Http\Controllers;

use App\Contracts\OrderServiceInterface;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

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

        $order = $this->orderService->create($user->id, $request->integer('restaurantId'),
            $request->validated('items'),);

        return (new OrderResource($order->load([
            'items.menuItem',
            'user',
            'restaurant'
        ])))->response()->setStatusCode(201);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $orders = Order::query()->with([
                'items.menuItem',
                'user',
                'restaurant'
            ])->when($user->role === UserRole::RESTAURANT,
                fn($query) => $query->whereIn('restaurant_id', $user->restaurants()->pluck('id')),
                fn($query) => $query->where('user_id', $user->id),)->latest()->get();

        return OrderResource::collection($orders);
    }

    public function show(Request $request, Order $order): OrderResource|JsonResponse
    {
        if (!$this->canView($request->user(), $order)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return new OrderResource($order->load(['items.menuItem', 'user', 'restaurant']));
    }

    public function update(UpdateOrderStatusRequest $request, Order $order): OrderResource|JsonResponse
    {
        if (!$this->ownsRestaurant($request->user(), $order)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $newStatus = $request->enum('status', OrderStatus::class);

        if (!$order->status->canTransitionTo($newStatus)) {
            return response()->json([
                'message' => "Cannot change status from {$order->status->value} to {$newStatus->value}.",
            ], 409);
        }

        $order->update(['status' => $newStatus]);

        return new OrderResource($order->load(['items.menuItem', 'user', 'restaurant']));
    }

    private function ownsRestaurant(User $user, Order $order): bool
    {
        return $user->role === UserRole::RESTAURANT && $order->restaurant->user_id === $user->id;
    }

    private function canView(User $user, Order $order): bool
    {
        return $order->user_id === $user->id || $this->ownsRestaurant($user, $order);
    }
}
