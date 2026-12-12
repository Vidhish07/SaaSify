<?php

namespace App\Policies;

use App\Models\Restaurant;
use App\Models\User;

class RestaurantPolicy
{
    public function view(?User $user, Restaurant $restaurant): bool
    {
        return $this->manages($user, $restaurant);
    }

    public function update(?User $user, Restaurant $restaurant): bool
    {
        return $this->manages($user, $restaurant);
    }

    public function manageBranches(?User $user, Restaurant $restaurant): bool
    {
        return $this->manages($user, $restaurant);
    }

    public function manageMenu(?User $user, Restaurant $restaurant): bool
    {
        return $this->manages($user, $restaurant);
    }

    public function viewOrders(?User $user, Restaurant $restaurant): bool
    {
        return $this->manages($user, $restaurant);
    }

    private function manages(?User $user, Restaurant $restaurant): bool
    {
        if ($user === null) {
            return false;
        }

        if ((int) $restaurant->owner_id === (int) $user->id) {
            return true;
        }

        return $restaurant->staff()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->exists();
    }
}