<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var array{cart: \App\Models\Cart, items: list<array<string, mixed>>, subtotal_paise: int, restaurant_id: int|null, branch_id: int|null} $payload */
        $payload = $this->resource;

        return [
            'restaurant_id' => $payload['restaurant_id'],
            'branch_id' => $payload['branch_id'],
            'subtotal_paise' => $payload['subtotal_paise'],
            'items' => $payload['items'],
        ];
    }
}