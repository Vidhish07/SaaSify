<?php

namespace App\Http\Controllers\Api\V1\Restaurant;

use App\Http\Controllers\Controller;
use App\Http\Resources\RestaurantResource;
use App\Models\Restaurant;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function update(Request $request, Restaurant $restaurant): RestaurantResource
    {
        $this->authorize('update', $restaurant);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'cuisine' => ['nullable', 'string', 'max:128'],
            'accepts_cod' => ['sometimes', 'boolean'],
        ]);

        $restaurant->update($data);

        return new RestaurantResource($restaurant->fresh());
    }
}