<?php

namespace App\Http\Controllers\Api\V1\Restaurant;

use App\Http\Controllers\Controller;
use App\Http\Resources\RestaurantResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DashboardController extends Controller
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $owned = $request->user()
            ->restaurantsOwned()
            ->withCount('branches')
            ->latest('id')
            ->get();

        $staffRestaurantIds = $request->user()
            ->staffMemberships()
            ->where('status', 'active')
            ->pluck('restaurant_id');

        $staffed = \App\Models\Restaurant::query()
            ->whereIn('id', $staffRestaurantIds)
            ->whereNotIn('id', $owned->pluck('id'))
            ->withCount('branches')
            ->get();

        return RestaurantResource::collection($owned->concat($staffed));
    }
}