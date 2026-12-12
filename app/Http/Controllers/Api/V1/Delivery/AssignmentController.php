<?php

namespace App\Http\Controllers\Api\V1\Delivery;

use App\Http\Controllers\Concerns\HandlesServiceValidation;
use App\Http\Controllers\Controller;
use App\Http\Resources\DeliveryAssignmentResource;
use App\Models\DeliveryAssignment;
use App\Services\DeliveryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AssignmentController extends Controller
{
    use HandlesServiceValidation;

    public function __construct(
        private readonly DeliveryService $deliveryService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $partner = $request->user()->deliveryPartner;

        if ($partner === null) {
            return DeliveryAssignmentResource::collection(collect());
        }

        $assignments = DeliveryAssignment::query()
            ->where('delivery_partner_id', $partner->id)
            ->with(['order.items', 'order.restaurant'])
            ->latest('id')
            ->paginate(20);

        return DeliveryAssignmentResource::collection($assignments);
    }

    public function accept(Request $request, DeliveryAssignment $assignment): JsonResponse
    {
        return $this->mutate($request, $assignment, fn () => $this->deliveryService->accept($assignment, $request->user()));
    }

    public function pickup(Request $request, DeliveryAssignment $assignment): JsonResponse
    {
        return $this->mutate($request, $assignment, fn () => $this->deliveryService->pickup($assignment, $request->user()));
    }

    public function deliver(Request $request, DeliveryAssignment $assignment): JsonResponse
    {
        return $this->mutate($request, $assignment, fn () => $this->deliveryService->deliver($assignment, $request->user()));
    }

    /**
     * @param  callable(): \App\Models\DeliveryAssignment  $action
     */
    private function mutate(Request $request, DeliveryAssignment $assignment, callable $action): JsonResponse
    {
        return $this->fromService(function () use ($request, $action) {
            $updated = $action();
            $updated->load(['order.items']);

            return ['data' => new DeliveryAssignmentResource($updated)];
        });
    }
}