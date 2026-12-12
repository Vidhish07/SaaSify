<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\MenuItem;
use App\Models\RestaurantBranch;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CartService
{
    public function getOrCreate(User $user): Cart
    {
        return Cart::query()->firstOrCreate(['user_id' => $user->id]);
    }

    public function setBranch(User $user, int $branchId): Cart
    {
        $branch = RestaurantBranch::query()
            ->whereKey($branchId)
            ->where('is_active', true)
            ->firstOrFail();

        $cart = $this->getOrCreate($user);

        if ($cart->restaurant_id !== null && (int) $cart->restaurant_id !== (int) $branch->restaurant_id) {
            throw new InvalidArgumentException(
                'Branch must belong to the same restaurant as items in your cart.',
            );
        }

        $cart->update([
            'branch_id' => $branch->id,
            'restaurant_id' => $branch->restaurant_id,
        ]);

        return $cart->fresh(['items.menuItem']);
    }

    public function addItem(User $user, int $menuItemId, int $quantity): Cart
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('Quantity must be at least 1.');
        }

        $menuItem = MenuItem::query()
            ->whereKey($menuItemId)
            ->where('is_active', true)
            ->firstOrFail();

        return DB::transaction(function () use ($user, $menuItem, $quantity): Cart {
            $cart = $this->getOrCreate($user);

            if ($cart->restaurant_id !== null && (int) $cart->restaurant_id !== (int) $menuItem->restaurant_id) {
                throw new InvalidArgumentException(
                    'Cart already contains items from another restaurant. Remove them before adding new items.',
                );
            }

            if ($cart->restaurant_id === null) {
                $cart->update(['restaurant_id' => $menuItem->restaurant_id]);
            }

            $cartItem = CartItem::query()->firstOrNew([
                'cart_id' => $cart->id,
                'menu_item_id' => $menuItem->id,
            ]);

            $cartItem->quantity = ($cartItem->exists ? $cartItem->quantity : 0) + $quantity;
            $cartItem->save();

            return $cart->fresh(['items.menuItem']);
        });
    }

    public function updateItem(User $user, int $cartItemId, int $quantity): Cart
    {
        if ($quantity < 1) {
            return $this->removeItem($user, $cartItemId);
        }

        $cart = $this->getOrCreate($user);

        $cartItem = CartItem::query()
            ->where('cart_id', $cart->id)
            ->whereKey($cartItemId)
            ->firstOrFail();

        $cartItem->update(['quantity' => $quantity]);

        return $cart->fresh(['items.menuItem']);
    }

    public function removeItem(User $user, int $cartItemId): Cart
    {
        $cart = $this->getOrCreate($user);

        CartItem::query()
            ->where('cart_id', $cart->id)
            ->whereKey($cartItemId)
            ->delete();

        $cart->refresh();
        $cart->load('items');

        if ($cart->items->isEmpty()) {
            $cart->update(['restaurant_id' => null, 'branch_id' => null]);
        }

        return $cart->fresh(['items.menuItem']);
    }

    /**
     * @return array{
     *     cart: Cart,
     *     items: list<array{cart_item_id: int, menu_item_id: int, name: string, quantity: int, unit_price_paise: int, line_total_paise: int}>,
     *     subtotal_paise: int,
     *     restaurant_id: int|null,
     *     branch_id: int|null
     * }
     */
    public function contents(User $user): array
    {
        $cart = $this->getOrCreate($user);
        $cart->load('items.menuItem');

        return $this->recalculate($cart);
    }

    /**
     * @return array{
     *     cart: Cart,
     *     items: list<array{cart_item_id: int, menu_item_id: int, name: string, quantity: int, unit_price_paise: int, line_total_paise: int}>,
     *     subtotal_paise: int,
     *     restaurant_id: int|null,
     *     branch_id: int|null
     * }
     */
    public function recalculate(Cart $cart): array
    {
        $cart->loadMissing('items.menuItem');

        $items = [];
        $subtotal = 0;

        foreach ($cart->items as $cartItem) {
            $menuItem = $cartItem->menuItem;

            if ($menuItem === null || ! $menuItem->is_active) {
                throw new InvalidArgumentException('Cart contains an unavailable menu item.');
            }

            $unitPrice = (int) $menuItem->price_paise;
            $lineTotal = $unitPrice * (int) $cartItem->quantity;
            $subtotal += $lineTotal;

            $items[] = [
                'cart_item_id' => $cartItem->id,
                'menu_item_id' => $menuItem->id,
                'name' => $menuItem->name,
                'quantity' => (int) $cartItem->quantity,
                'unit_price_paise' => $unitPrice,
                'line_total_paise' => $lineTotal,
            ];
        }

        return [
            'cart' => $cart,
            'items' => $items,
            'subtotal_paise' => $subtotal,
            'restaurant_id' => $cart->restaurant_id,
            'branch_id' => $cart->branch_id,
        ];
    }
}
