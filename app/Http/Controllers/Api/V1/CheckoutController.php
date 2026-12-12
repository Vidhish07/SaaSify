<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Concerns\HandlesServiceValidation;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    use HandlesServiceValidation;

    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function store(Request $request): JsonResponse
    {
        return $this->fromService(function () use ($request) {
            $data = $request->validate([
                'address_id' => ['required', 'integer', 'exists:customer_addresses,id'],
                'payment_method' => ['sometimes', 'string', 'in:cod'],
                'idempotency_key' => ['nullable', 'string', 'max:128'],
            ]);

            $order = $this->orderService->checkout(
                $request->user(),
                (int) $data['address_id'],
                PaymentMethod::Cod,
                $data['idempotency_key'] ?? null,
            );

            $order->load(['items']);

            return response()->json([
                'order' => new OrderResource($order),
            ], 201);
        });
    }
}
