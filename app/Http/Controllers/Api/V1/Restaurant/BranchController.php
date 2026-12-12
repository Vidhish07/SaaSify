<?php

namespace App\Http\Controllers\Api\V1\Restaurant;

use App\Http\Controllers\Controller;
use App\Http\Resources\BranchResource;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Services\RestaurantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BranchController extends Controller
{
    public function __construct(
        private readonly RestaurantService $restaurantService,
    ) {}

    public function index(Restaurant $restaurant): AnonymousResourceCollection
    {
        $this->authorize('manageBranches', $restaurant);

        return BranchResource::collection(
            $restaurant->branches()->orderBy('name')->get(),
        );
    }

    public function store(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('manageBranches', $restaurant);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address_line' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:128'],
            'state' => ['nullable', 'string', 'max:128'],
            'postal_code' => ['nullable', 'string', 'max:32'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'phone' => ['nullable', 'string', 'max:32'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $branch = $this->restaurantService->createBranch($restaurant, $data);

        return (new BranchResource($branch))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Restaurant $restaurant, RestaurantBranch $branch): BranchResource
    {
        $this->authorize('manageBranches', $restaurant);
        $this->assertBranchBelongs($restaurant, $branch);

        return new BranchResource($branch);
    }

    public function update(Request $request, Restaurant $restaurant, RestaurantBranch $branch): BranchResource
    {
        $this->authorize('manageBranches', $restaurant);
        $this->assertBranchBelongs($restaurant, $branch);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'address_line' => ['sometimes', 'string', 'max:500'],
            'city' => ['sometimes', 'string', 'max:128'],
            'state' => ['nullable', 'string', 'max:128'],
            'postal_code' => ['nullable', 'string', 'max:32'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'phone' => ['nullable', 'string', 'max:32'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return new BranchResource($this->restaurantService->updateBranch($branch, $data));
    }

    public function destroy(Restaurant $restaurant, RestaurantBranch $branch): JsonResponse
    {
        $this->authorize('manageBranches', $restaurant);
        $this->assertBranchBelongs($restaurant, $branch);

        $branch->delete();

        return response()->json(null, 204);
    }

    public function syncHours(Request $request, Restaurant $restaurant, RestaurantBranch $branch): JsonResponse
    {
        $this->authorize('manageBranches', $restaurant);
        $this->assertBranchBelongs($restaurant, $branch);

        $data = $request->validate([
            'hours' => ['required', 'array', 'min:1'],
            'hours.*.weekday' => ['required', 'integer', 'between:0,6'],
            'hours.*.opens_at' => ['nullable', 'date_format:H:i'],
            'hours.*.closes_at' => ['nullable', 'date_format:H:i'],
            'hours.*.is_closed' => ['sometimes', 'boolean'],
        ]);

        $this->restaurantService->syncHours($branch, $data['hours']);

        return response()->json([
            'hours' => $branch->hours()->orderBy('weekday')->get(),
        ]);
    }

    private function assertBranchBelongs(Restaurant $restaurant, RestaurantBranch $branch): void
    {
        if ((int) $branch->restaurant_id !== (int) $restaurant->id) {
            abort(404);
        }
    }
}