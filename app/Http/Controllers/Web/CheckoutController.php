<?php

namespace App\Http\Controllers\Web;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\CustomerAddress;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly OrderService $orderService,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        $contents = $this->cartService->contents($request->user());

        if ($contents['items'] === []) {
            return redirect()->route('cart.show')->with('error', 'Your cart is empty.');
        }

        $addresses = CustomerAddress::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('is_default')
            ->get();

        return view('customer.checkout', [
            'contents' => $contents,
            'addresses' => $addresses,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'address_id' => ['required', 'integer', 'exists:customer_addresses,id'],
            'payment_method' => ['required', 'in:cod'],
        ]);

        try {
            $order = $this->orderService->checkout(
                $request->user(),
                (int) $data['address_id'],
                PaymentMethod::from($data['payment_method']),
                'web-'.Str::uuid()->toString(),
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Order placed successfully.');
    }
}
