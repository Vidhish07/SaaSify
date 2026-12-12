<?php

namespace App\Http\Controllers\Api\V1\Restaurant;

use App\Http\Controllers\Controller;
use App\Http\Resources\RestaurantResource;
use App\Services\RestaurantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    public function __construct(
        private readonly RestaurantService $restaurantService,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:restaurants,slug'],
            'description' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'cuisine' => ['nullable', 'string', 'max:128'],
            'accepts_cod' => ['sometimes', 'boolean'],
        ]);

        $restaurant = $this->restaurantService->apply($request->user(), $data);

        return (new RestaurantResource($restaurant))
            ->response()
            ->setStatusCode(201);
    }
}