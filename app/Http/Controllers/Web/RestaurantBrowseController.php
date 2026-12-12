<?php

namespace App\Http\Controllers\Web;

use App\Enums\RestaurantStatus;
use App\Http\Controllers\Controller;
use App\Models\MenuCategory;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RestaurantBrowseController extends Controller
{
    public function index(Request $request): View
    {
        $query = Restaurant::query()
            ->where('status', RestaurantStatus::Approved)
            ->withCount(['branches as active_branches_count' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name');

        if ($search = trim((string) $request->get('q', ''))) {
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('cuisine', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        return view('customer.restaurants', [
            'restaurants' => $query->paginate(12)->withQueryString(),
            'search' => $search ?? '',
        ]);
    }

    public function show(Restaurant $restaurant): View
    {
        abort_unless($restaurant->status === RestaurantStatus::Approved, 404);

        $restaurant->load(['branches' => fn ($q) => $q->where('is_active', true)->orderBy('name')]);

        return view('customer.restaurant', [
            'restaurant' => $restaurant,
        ]);
    }

    public function menu(Restaurant $restaurant, RestaurantBranch $branch): View
    {
        abort_unless($restaurant->status === RestaurantStatus::Approved, 404);
        abort_unless((int) $branch->restaurant_id === (int) $restaurant->id && $branch->is_active, 404);

        $categories = MenuCategory::query()
            ->where('restaurant_id', $restaurant->id)
            ->where('is_active', true)
            ->with(['items' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
            ->orderBy('sort_order')
            ->get();

        return view('customer.menu', [
            'restaurant' => $restaurant,
            'branch' => $branch,
            'categories' => $categories,
        ]);
    }
}
