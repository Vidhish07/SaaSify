<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\RestaurantStatus;
use App\Http\Controllers\Concerns\HandlesServiceValidation;
use App\Http\Controllers\Controller;
use App\Http\Resources\RestaurantResource;
use App\Models\Restaurant;
use App\Services\RestaurantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RestaurantController extends Controller
{
    use HandlesServiceValidation;

    public function __construct(
        private readonly RestaurantService $restaurantService,
    ) {}

    public function pending(): AnonymousResourceCollection
    {
        $restaurants = Restaurant::query()
            ->where('status', RestaurantStatus::Pending)
            ->orderBy('id')
            ->paginate(20);

        return RestaurantResource::collection($restaurants);
    }

    public function approve(Request $request, Restaurant $restaurant): JsonResponse
    {
        return $this->fromService(function () use ($request, $restaurant) {
            $updated = $this->restaurantService->approve($restaurant, $request->user());

            return ['data' => new RestaurantResource($updated)];
        });
    }

    public function reject(Request $request, Restaurant $restaurant): JsonResponse
    {
        return $this->fromService(function () use ($request, $restaurant) {
            $data = $request->validate([
                'reason' => ['required', 'string', 'max:1000'],
            ]);

            $updated = $this->restaurantService->reject($restaurant, $request->user(), $data['reason']);

            return ['data' => new RestaurantResource($updated)];
        });
    }
}