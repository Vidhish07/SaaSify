<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(?User $user, Order $order): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->role === UserRole::PlatformAdmin) {
            return true;
        }

        if ((int) $order->customer_id === (int) $user->id) {
            return true;
        }

        $restaurant = $order->restaurant;

        if ($restaurant === null) {
            return false;
        }

        return (new RestaurantPolicy)->viewOrders($user, $restaurant);
    }

    public function cancel(?User $user, Order $order): bool
    {
        return $user !== null && (int) $order->customer_id === (int) $user->id;
    }

    public function manageRestaurant(?User $user, Order $order): bool
    {
        if ($user === null) {
            return false;
        }

        $restaurant = $order->restaurant;

        return $restaurant !== null && (new RestaurantPolicy)->viewOrders($user, $restaurant);
    }
}