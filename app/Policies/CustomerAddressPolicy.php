<?php

namespace App\Policies;

use App\Models\CustomerAddress;
use App\Models\User;

class CustomerAddressPolicy
{
    public function view(?User $user, CustomerAddress $address): bool
    {
        return $this->owns($user, $address);
    }

    public function update(?User $user, CustomerAddress $address): bool
    {
        return $this->owns($user, $address);
    }

    public function delete(?User $user, CustomerAddress $address): bool
    {
        return $this->owns($user, $address);
    }

    private function owns(?User $user, CustomerAddress $address): bool
    {
        return $user !== null && (int) $address->user_id === (int) $user->id;
    }
}