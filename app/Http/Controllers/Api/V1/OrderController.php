<?php

namespace App\Http\Controllers\Api\V1;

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
        $orders = $request->user()
            ->orders()
            ->with(['items', 'restaurant', 'branch'])
            ->latest('id')
            ->paginate(20);

        return OrderResource::collection($orders);
    }

    public function show(Request $request, Order $order): OrderResource
    {
        $this->authorize('view', $order);

        $order->load(['items', 'payment', 'restaurant', 'branch']);

        return new OrderResource($order);
    }

    public function cancel(Request $request, Order $order): JsonResponse
    {
        $this->authorize('cancel', $order);

        return $this->fromService(function () use ($request, $order) {
            $data = $request->validate([
                'reason' => ['nullable', 'string', 'max:500'],
            ]);

            $updated = $this->orderService->customerCancel(
                $order,
                $request->user(),
                $data['reason'] ?? null,
            );

            $updated->load(['items']);

            return ['data' => new OrderResource($updated)];
        });
    }
}