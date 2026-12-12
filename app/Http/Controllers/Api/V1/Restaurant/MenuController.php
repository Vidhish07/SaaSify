<?php

namespace App\Http\Controllers\Api\V1\Restaurant;

use App\Http\Controllers\Controller;
use App\Http\Resources\MenuItemResource;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Restaurant;
use App\Services\MenuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function __construct(
        private readonly MenuService $menuService,
    ) {}

    public function storeCategory(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('manageMenu', $restaurant);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sort_order' => ['sometimes', 'integer'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $category = $this->menuService->createCategory($restaurant, $data);

        return response()->json(['data' => $category], 201);
    }

    public function updateCategory(Request $request, Restaurant $restaurant, MenuCategory $category): JsonResponse
    {
        $this->authorize('manageMenu', $restaurant);
        $this->assertCategoryBelongs($restaurant, $category);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'sort_order' => ['sometimes', 'integer'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return response()->json([
            'data' => $this->menuService->updateCategory($category, $data),
        ]);
    }

    public function destroyCategory(Restaurant $restaurant, MenuCategory $category): JsonResponse
    {
        $this->authorize('manageMenu', $restaurant);
        $this->assertCategoryBelongs($restaurant, $category);

        $category->delete();

        return response()->json(null, 204);
    }

    public function storeItem(Request $request, Restaurant $restaurant, MenuCategory $category): JsonResponse
    {
        $this->authorize('manageMenu', $restaurant);
        $this->assertCategoryBelongs($restaurant, $category);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price_paise' => ['required', 'integer', 'min:1'],
            'is_veg' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'prep_minutes' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image');
        }

        $item = $this->menuService->createItem($category, $data);

        return (new MenuItemResource($item))
            ->response()
            ->setStatusCode(201);
    }

    public function updateItem(Request $request, Restaurant $restaurant, MenuItem $menuItem): MenuItemResource
    {
        $this->authorize('manageMenu', $restaurant);

        if ((int) $menuItem->restaurant_id !== (int) $restaurant->id) {
            abort(404);
        }

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price_paise' => ['sometimes', 'integer', 'min:1'],
            'is_veg' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'prep_minutes' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image');
        }

        return new MenuItemResource($this->menuService->updateItem($menuItem, $data));
    }

    public function destroyItem(Restaurant $restaurant, MenuItem $menuItem): JsonResponse
    {
        $this->authorize('manageMenu', $restaurant);

        if ((int) $menuItem->restaurant_id !== (int) $restaurant->id) {
            abort(404);
        }

        $menuItem->delete();

        return response()->json(null, 204);
    }

    private function assertCategoryBelongs(Restaurant $restaurant, MenuCategory $category): void
    {
        if ((int) $category->restaurant_id !== (int) $restaurant->id) {
            abort(404);
        }
    }
}