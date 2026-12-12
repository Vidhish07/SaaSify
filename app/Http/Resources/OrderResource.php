<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Order */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'customer_id' => $this->customer_id,
            'restaurant_id' => $this->restaurant_id,
            'branch_id' => $this->branch_id,
            'status' => $this->status?->value ?? $this->status,
            'payment_status' => $this->payment_status?->value ?? $this->payment_status,
            'payment_method' => $this->payment_method?->value ?? $this->payment_method,
            'currency' => $this->currency,
            'subtotal_paise' => $this->subtotal_paise,
            'discount_paise' => $this->discount_paise,
            'tax_paise' => $this->tax_paise,
            'delivery_fee_paise' => $this->delivery_fee_paise,
            'platform_fee_paise' => $this->platform_fee_paise,
            'grand_total_paise' => $this->grand_total_paise,
            'delivery_address_snapshot' => $this->delivery_address_snapshot,
            'cancellation_reason' => $this->cancellation_reason,
            'placed_at' => $this->placed_at,
            'accepted_at' => $this->accepted_at,
            'prepared_at' => $this->prepared_at,
            'picked_up_at' => $this->picked_up_at,
            'delivered_at' => $this->delivered_at,
            'cancelled_at' => $this->cancelled_at,
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'menu_item_id' => $item->menu_item_id,
                'item_name' => $item->item_name,
                'unit_price_paise' => $item->unit_price_paise,
                'quantity' => $item->quantity,
                'line_total_paise' => $item->line_total_paise,
            ])),
            'restaurant' => $this->whenLoaded('restaurant', fn () => new RestaurantResource($this->restaurant)),
            'branch' => $this->whenLoaded('branch', fn () => new BranchResource($this->branch)),
        ];
    }
}