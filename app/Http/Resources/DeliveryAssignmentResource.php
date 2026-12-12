<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\DeliveryAssignment */
class DeliveryAssignmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'delivery_partner_id' => $this->delivery_partner_id,
            'status' => $this->status?->value ?? $this->status,
            'assignment_method' => $this->assignment_method,
            'assigned_at' => $this->assigned_at,
            'accepted_at' => $this->accepted_at,
            'picked_up_at' => $this->picked_up_at,
            'delivered_at' => $this->delivered_at,
            'order' => new OrderResource($this->whenLoaded('order')),
        ];
    }
}