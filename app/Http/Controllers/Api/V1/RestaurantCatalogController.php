<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RestaurantStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\BranchResource;
use App\Http\Resources\MenuItemResource;
use App\Http\Resources\RestaurantResource;
use App\Models\MenuCategory;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RestaurantCatalogController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $restaurants = Restaurant::query()
            ->where('status', RestaurantStatus::Approved)
            ->orderBy('name')
            ->paginate(20);

        return RestaurantResource::collection($restaurants);
    }

    public function show(Restaurant $restaurant): RestaurantResource
    {
        if ($restaurant->status !== RestaurantStatus::Approved) {
            abort(404);
        }

        $restaurant->load(['branches' => fn ($q) => $q->where('is_active', true)]);

        return new RestaurantResource($restaurant);
    }

    public function branches(Restaurant $restaurant): AnonymousResourceCollection
    {
        if ($restaurant->status !== RestaurantStatus::Approved) {
            abort(404);
        }

        $branches = $restaurant->branches()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return BranchResource::collection($branches);
    }

    public function branchMenu(RestaurantBranch $branch): AnonymousResourceCollection
    {
        $branch->load('restaurant');

        if ($branch->restaurant === null
            || $branch->restaurant->status !== RestaurantStatus::Approved
            || ! $branch->is_active) {
            abort(404);
        }

        $categories = MenuCategory::query()
            ->where('restaurant_id', $branch->restaurant_id)
            ->where('is_active', true)
            ->with(['items' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
            ->orderBy('sort_order')
            ->get();

        $items = $categories->flatMap(fn (MenuCategory $category) => $category->items);

        return MenuItemResource::collection($items);
    }
}