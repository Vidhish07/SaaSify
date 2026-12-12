<?php

namespace App\Http\Controllers\Web;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class RestaurantKitchenController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function index(Request $request): View
    {
        $restaurantIds = $this->restaurantIdsFor($request);

        $orders = Order::query()
            ->whereIn('restaurant_id', $restaurantIds)
            ->with(['items', 'customer', 'branch'])
            ->latest('id')
            ->paginate(20);

        return view('restaurant.kitchen', compact('orders'));
    }

    public function accept(Request $request, Order $order): RedirectResponse
    {
        return $this->transition($request, $order, OrderStatus::Accepted, 'Order accepted.');
    }

    public function reject(Request $request, Order $order): RedirectResponse
    {
        return $this->transition($request, $order, OrderStatus::Rejected, $request->input('reason', 'Order rejected.'));
    }

    public function startPreparation(Request $request, Order $order): RedirectResponse
    {
        return $this->transition($request, $order, OrderStatus::Preparing, 'Preparation started.');
    }

    public function ready(Request $request, Order $order): RedirectResponse
    {
        return $this->transition($request, $order, OrderStatus::ReadyForPickup, 'Ready for pickup.');
    }

    private function transition(Request $request, Order $order, OrderStatus $status, string $note): RedirectResponse
    {
        $this->authorize('manageRestaurant', $order);

        try {
            $this->orderService->transition($order, $status, $request->user(), $note);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $note);
    }

    /**
     * @return list<int>
     */
    private function restaurantIdsFor(Request $request): array
    {
        return $request->user()->restaurantsOwned()->pluck('id')
            ->merge(
                $request->user()->staffMemberships()->where('status', 'active')->pluck('restaurant_id'),
            )
            ->unique()
            ->values()
            ->all();
    }
}
