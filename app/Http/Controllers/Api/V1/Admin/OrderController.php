<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Concerns\HandlesServiceValidation;
use App\Http\Controllers\Controller;
use App\Http\Resources\DeliveryAssignmentResource;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\DeliveryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    use HandlesServiceValidation;

    public function __construct(
        private readonly DeliveryService $deliveryService,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        $orders = Order::query()
            ->with(['items', 'restaurant', 'branch', 'customer'])
            ->latest('id')
            ->paginate(30);

        return OrderResource::collection($orders);
    }

    public function assignDelivery(Request $request, Order $order): JsonResponse
    {
        return $this->fromService(function () use ($request, $order) {
            $data = $request->validate([
                'delivery_partner_id' => ['required', 'integer', 'exists:delivery_partners,id'],
            ]);

            $assignment = $this->deliveryService->assign(
                $order,
                (int) $data['delivery_partner_id'],
                $request->user(),
            );

            $assignment->load('order');

            return [
                'data' => new DeliveryAssignmentResource($assignment),
            ];
        });
    }
}