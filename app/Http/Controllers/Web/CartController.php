<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\RestaurantBranch;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
    ) {}

    public function show(Request $request): View
    {
        $contents = $this->cartService->contents($request->user());
        $branch = $contents['branch_id']
            ? RestaurantBranch::query()->with('restaurant')->find($contents['branch_id'])
            : null;

        return view('customer.cart', [
            'contents' => $contents,
            'branch' => $branch,
        ]);
    }

    public function addItem(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'menu_item_id' => ['required', 'integer', 'exists:menu_items,id'],
            'branch_id' => ['required', 'integer', 'exists:restaurant_branches,id'],
            'quantity' => ['nullable', 'integer', 'min:1'],
        ]);

        try {
            $this->cartService->setBranch($request->user(), (int) $data['branch_id']);
            $this->cartService->addItem(
                $request->user(),
                (int) $data['menu_item_id'],
                (int) ($data['quantity'] ?? 1),
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Added to cart.');
    }

    public function updateItem(Request $request, int $item): RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:0'],
        ]);

        try {
            $this->cartService->updateItem($request->user(), $item, (int) $data['quantity']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Cart updated.');
    }

    public function removeItem(Request $request, int $item): RedirectResponse
    {
        try {
            $this->cartService->removeItem($request->user(), $item);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Item removed.');
    }
}
