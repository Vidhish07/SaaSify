<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Restaurant */
class RestaurantResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'owner_id' => $this->owner_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'phone' => $this->phone,
            'email' => $this->email,
            'cuisine' => $this->cuisine,
            'status' => $this->status?->value ?? $this->status,
            'rejection_reason' => $this->when(
                ($this->status?->value ?? $this->status) === 'rejected',
                $this->rejection_reason,
            ),
            'accepts_cod' => $this->accepts_cod,
            'branches' => BranchResource::collection($this->whenLoaded('branches')),
            'created_at' => $this->created_at,
        ];
    }
}