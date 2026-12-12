<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\MenuCategory;
use App\Models\Restaurant;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RestaurantMenuController extends Controller
{
    public function index(Request $request): View
    {
        $restaurant = $this->primaryRestaurant($request);

        abort_if($restaurant === null, 404, 'No restaurant assigned to this account.');

        $this->authorize('manageMenu', $restaurant);

        $categories = MenuCategory::query()
            ->where('restaurant_id', $restaurant->id)
            ->with(['items' => fn ($q) => $q->orderBy('name')])
            ->orderBy('sort_order')
            ->get();

        return view('restaurant.menu', compact('restaurant', 'categories'));
    }

    private function primaryRestaurant(Request $request): ?Restaurant
    {
        $owned = $request->user()->restaurantsOwned()->orderBy('id')->first();

        if ($owned !== null) {
            return $owned;
        }

        $membership = $request->user()->staffMemberships()
            ->where('status', 'active')
            ->with('restaurant')
            ->first();

        return $membership?->restaurant;
    }
}
