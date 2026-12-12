<?php

namespace App\Http\Controllers\Api\V1\Delivery;

use App\Http\Controllers\Controller;
use App\Models\DeliveryPartner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'is_available' => ['required', 'boolean'],
        ]);

        $partner = DeliveryPartner::query()->firstOrCreate(
            ['user_id' => $request->user()->id],
            ['verification_status' => 'pending', 'is_available' => false],
        );

        $partner->update(['is_available' => $data['is_available']]);

        return response()->json([
            'delivery_partner_id' => $partner->id,
            'is_available' => $partner->is_available,
        ]);
    }
}