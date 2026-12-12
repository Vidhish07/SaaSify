<?php

namespace App\Http\Controllers\Web;

use App\Enums\OrderStatus;
use App\Enums\RestaurantStatus;
use App\Http\Controllers\Controller;
use App\Models\DeliveryPartner;
use App\Models\Order;
use App\Models\Restaurant;
use App\Services\DeliveryService;
use App\Services\RestaurantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class AdminController extends Controller
{
    public function __construct(
        private readonly RestaurantService $restaurantService,
        private readonly DeliveryService $deliveryService,
    ) {}

    public function pendingRestaurants(): View
    {
        $restaurants = Restaurant::query()
            ->where('status', RestaurantStatus::Pending)
            ->with('owner')
            ->orderBy('id')
            ->get();

        return view('admin.restaurants-pending', compact('restaurants'));
    }

    public function approve(Request $request, Restaurant $restaurant): RedirectResponse
    {
        try {
            $this->restaurantService->approve($restaurant, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Restaurant approved.');
    }

    public function reject(Request $request, Restaurant $restaurant): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $this->restaurantService->reject($restaurant, $request->user(), $data['reason']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Restaurant rejected.');
    }

    public function orders(): View
    {
        $orders = Order::query()
            ->with(['restaurant', 'customer', 'deliveryAssignment'])
            ->latest('id')
            ->paginate(20);

        $partners = DeliveryPartner::query()
            ->with('user')
            ->where('is_available', true)
            ->orderBy('id')
            ->get();

        return view('admin.orders', compact('orders', 'partners'));
    }

    public function assignDelivery(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'delivery_partner_id' => ['required', 'integer', 'exists:delivery_partners,id'],
        ]);

        try {
            $this->deliveryService->assign($order, (int) $data['delivery_partner_id'], $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Delivery partner assigned.');
    }
}
