<?php

namespace App\Http\Controllers\Api\V1\Restaurant;

use App\Enums\OrderStatus;
use App\Http\Controllers\Concerns\HandlesServiceValidation;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    use HandlesServiceValidation;

    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $restaurantIds = $request->user()->restaurantsOwned()->pluck('id')
            ->merge(
                $request->user()->staffMemberships()->where('status', 'active')->pluck('restaurant_id'),
            )
            ->unique()
            ->values();

        $orders = Order::query()
            ->whereIn('restaurant_id', $restaurantIds)
            ->with(['items', 'customer', 'branch'])
            ->latest('id')
            ->paginate(20);

        return OrderResource::collection($orders);
    }

    public function accept(Request $request, Order $order): JsonResponse
    {
        return $this->transitionRestaurantOrder($request, $order, OrderStatus::Accepted, 'Order accepted.');
    }

    public function reject(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        return $this->transitionRestaurantOrder(
            $request,
            $order,
            OrderStatus::Rejected,
            $data['reason'] ?? 'Order rejected.',
        );
    }

    public function startPreparation(Request $request, Order $order): JsonResponse
    {
        return $this->transitionRestaurantOrder($request, $order, OrderStatus::Preparing, 'Preparation started.');
    }

    public function ready(Request $request, Order $order): JsonResponse
    {
        return $this->transitionRestaurantOrder($request, $order, OrderStatus::ReadyForPickup, 'Order ready for pickup.');
    }

    private function transitionRestaurantOrder(
        Request $request,
        Order $order,
        OrderStatus $status,
        string $note,
    ): JsonResponse {
        $this->authorize('manageRestaurant', $order);

        return $this->fromService(function () use ($request, $order, $status, $note) {
            $updated = $this->orderService->transition($order, $status, $request->user(), $note);
            $updated->load(['items']);

            return ['data' => new OrderResource($updated)];
        });
    }
}