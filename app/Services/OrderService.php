<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RestaurantStatus;
use App\Jobs\SendOrderNotification;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\RestaurantBranch;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class OrderService
{
    private const TAX_RATE_BPS = 500;

    private const DELIVERY_FEE_PAISE = 3000;

    private const PLATFORM_FEE_PAISE = 500;

    /** @var array<string, list<OrderStatus>> */
    private const TRANSITIONS = [
        'placed' => [
            OrderStatus::Accepted,
            OrderStatus::Rejected,
            OrderStatus::Cancelled,
        ],
        'accepted' => [
            OrderStatus::Preparing,
            OrderStatus::Cancelled,
        ],
        'rejected' => [],
        'preparing' => [OrderStatus::ReadyForPickup],
        'ready_for_pickup' => [OrderStatus::PickedUp],
        'picked_up' => [OrderStatus::Delivered],
        'delivered' => [],
        'cancelled' => [],
    ];

    public function __construct(
        private readonly CartService $cartService,
    ) {}

    public function checkout(
        User $user,
        int $addressId,
        PaymentMethod $paymentMethod,
        ?string $idempotencyKey = null,
    ): Order {
        if ($idempotencyKey !== null) {
            $existing = Order::query()
                ->where('idempotency_key', $idempotencyKey)
                ->where('customer_id', $user->id)
                ->first();

            if ($existing !== null) {
                return $existing;
            }
        }

        $cartPayload = $this->cartService->contents($user);
        $cart = $cartPayload['cart'];

        if ($cart->items->isEmpty()) {
            throw new InvalidArgumentException('Cart is empty.');
        }

        if ($cart->branch_id === null) {
            throw new InvalidArgumentException('Select a delivery branch before checkout.');
        }

        $branch = RestaurantBranch::query()
            ->with('restaurant')
            ->whereKey($cart->branch_id)
            ->firstOrFail();

        if (! $branch->is_active) {
            throw new InvalidArgumentException('This branch is not accepting orders.');
        }

        $restaurant = $branch->restaurant;

        if ($restaurant === null || $restaurant->status !== RestaurantStatus::Approved) {
            throw new InvalidArgumentException('Restaurant is not approved for orders.');
        }

        if ($paymentMethod === PaymentMethod::Cod && ! $restaurant->accepts_cod) {
            throw new InvalidArgumentException('Cash on delivery is not available for this restaurant.');
        }

        $address = CustomerAddress::query()
            ->where('user_id', $user->id)
            ->whereKey($addressId)
            ->firstOrFail();

        $subtotal = $cartPayload['subtotal_paise'];
        $tax = intdiv($subtotal * self::TAX_RATE_BPS, 10000);
        $deliveryFee = self::DELIVERY_FEE_PAISE;
        $platformFee = self::PLATFORM_FEE_PAISE;
        $discount = 0;
        $grandTotal = $subtotal + $tax + $deliveryFee + $platformFee - $discount;

        if ($paymentMethod !== PaymentMethod::Cod) {
            throw new InvalidArgumentException('Only cash on delivery is supported.');
        }

        $order = DB::transaction(function () use (
            $user,
            $cart,
            $cartPayload,
            $branch,
            $restaurant,
            $address,
            $subtotal,
            $tax,
            $deliveryFee,
            $platformFee,
            $discount,
            $grandTotal,
            $idempotencyKey,
        ): Order {
            $order = Order::query()->create([
                'order_number' => $this->generateOrderNumber(),
                'idempotency_key' => $idempotencyKey,
                'customer_id' => $user->id,
                'restaurant_id' => $restaurant->id,
                'branch_id' => $branch->id,
                'status' => OrderStatus::Placed,
                'payment_status' => PaymentStatus::CodPending,
                'payment_method' => PaymentMethod::Cod,
                'currency' => 'INR',
                'subtotal_paise' => $subtotal,
                'discount_paise' => $discount,
                'tax_paise' => $tax,
                'delivery_fee_paise' => $deliveryFee,
                'platform_fee_paise' => $platformFee,
                'grand_total_paise' => $grandTotal,
                'delivery_address_snapshot' => $this->addressSnapshot($address),
                'placed_at' => now(),
            ]);

            foreach ($cartPayload['items'] as $line) {
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'menu_item_id' => $line['menu_item_id'],
                    'item_name' => $line['name'],
                    'unit_price_paise' => $line['unit_price_paise'],
                    'quantity' => $line['quantity'],
                    'line_total_paise' => $line['line_total_paise'],
                ]);
            }

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => OrderStatus::Placed,
                'actor_id' => $user->id,
                'note' => 'Order placed (cash on delivery).',
            ]);

            $cart->items()->delete();
            $cart->update(['restaurant_id' => null, 'branch_id' => null]);

            return $order->fresh(['items']);
        });

        SendOrderNotification::dispatch(
            $order->id,
            'Your COD order was placed successfully.',
        );

        return $order;
    }

    public function transition(Order $order, OrderStatus $toStatus, ?User $actor = null, ?string $note = null): Order
    {
        $from = $order->status instanceof OrderStatus ? $order->status : OrderStatus::from((string) $order->status);

        if (! $this->canTransition($from, $toStatus)) {
            throw new InvalidArgumentException("Cannot transition order from {$from->value} to {$toStatus->value}.");
        }

        $updated = DB::transaction(function () use ($order, $from, $toStatus, $actor, $note): Order {
            $order->status = $toStatus;
            $this->touchStatusTimestamp($order, $toStatus);
            $order->save();

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status' => $from,
                'to_status' => $toStatus,
                'actor_id' => $actor?->id,
                'note' => $note,
            ]);

            return $order->fresh();
        });

        SendOrderNotification::dispatch(
            $updated->id,
            'Order '.$updated->order_number.' is now '.$updated->status->value.'.',
        );

        return $updated;
    }

    public function customerCancel(Order $order, User $customer, ?string $reason = null): Order
    {
        if ((int) $order->customer_id !== (int) $customer->id) {
            throw new InvalidArgumentException('You can only cancel your own orders.');
        }

        $status = $order->status instanceof OrderStatus ? $order->status : OrderStatus::from((string) $order->status);

        if (! in_array($status, [OrderStatus::Placed, OrderStatus::Accepted], true)) {
            throw new InvalidArgumentException('This order can no longer be cancelled by the customer.');
        }

        $order->cancellation_reason = $reason;
        $order->save();

        return $this->transition($order, OrderStatus::Cancelled, $customer, $reason);
    }

    public function canTransition(OrderStatus $from, OrderStatus $to): bool
    {
        $allowed = self::TRANSITIONS[$from->value] ?? [];

        return in_array($to, $allowed, true);
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'FF'.strtoupper(Str::random(10));
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }

    /**
     * @return array<string, mixed>
     */
    private function addressSnapshot(CustomerAddress $address): array
    {
        return [
            'label' => $address->label,
            'recipient_name' => $address->recipient_name,
            'phone' => $address->phone,
            'address_line' => $address->address_line,
            'city' => $address->city,
            'state' => $address->state,
            'postal_code' => $address->postal_code,
            'delivery_instructions' => $address->delivery_instructions,
        ];
    }

    private function touchStatusTimestamp(Order $order, OrderStatus $status): void
    {
        match ($status) {
            OrderStatus::Placed => $order->placed_at = $order->placed_at ?? now(),
            OrderStatus::Accepted => $order->accepted_at = now(),
            OrderStatus::Preparing => $order->prepared_at = null,
            OrderStatus::ReadyForPickup => $order->prepared_at = now(),
            OrderStatus::PickedUp => $order->picked_up_at = now(),
            OrderStatus::Delivered => $order->delivered_at = now(),
            OrderStatus::Cancelled => $order->cancelled_at = now(),
            default => null,
        };
    }
}
