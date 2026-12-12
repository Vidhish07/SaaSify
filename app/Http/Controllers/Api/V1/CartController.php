<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\HandlesServiceValidation;
use App\Http\Controllers\Controller;
use App\Http\Resources\CartResource;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    use HandlesServiceValidation;

    public function __construct(
        private readonly CartService $cartService,
    ) {}

    public function show(Request $request): CartResource
    {
        $contents = $this->cartService->contents($request->user());

        return new CartResource($contents);
    }

    public function storeItem(Request $request): JsonResponse
    {
        return $this->fromService(function () use ($request) {
            $data = $request->validate([
                'menu_item_id' => ['required', 'integer', 'exists:menu_items,id'],
                'quantity' => ['required', 'integer', 'min:1'],
            ]);

            $this->cartService->addItem(
                $request->user(),
                (int) $data['menu_item_id'],
                (int) $data['quantity'],
            );

            return ['data' => new CartResource($this->cartService->contents($request->user()))];
        });
    }

    public function updateItem(Request $request, int $item): JsonResponse
    {
        return $this->fromService(function () use ($request, $item) {
            $data = $request->validate([
                'quantity' => ['required', 'integer', 'min:1'],
            ]);

            $this->cartService->updateItem(
                $request->user(),
                $item,
                (int) $data['quantity'],
            );

            return ['data' => new CartResource($this->cartService->contents($request->user()))];
        });
    }

    public function destroyItem(Request $request, int $item): JsonResponse
    {
        return $this->fromService(function () use ($request, $item) {
            $this->cartService->removeItem($request->user(), $item);

            return ['data' => new CartResource($this->cartService->contents($request->user()))];
        });
    }

    public function setBranch(Request $request): JsonResponse
    {
        return $this->fromService(function () use ($request) {
            $data = $request->validate([
                'branch_id' => ['required', 'integer', 'exists:restaurant_branches,id'],
            ]);

            $this->cartService->setBranch($request->user(), (int) $data['branch_id']);

            return ['data' => new CartResource($this->cartService->contents($request->user()))];
        });
    }
}