<?php

use App\Http\Controllers\Api\V1\AddressController;
use App\Http\Controllers\Api\V1\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Api\V1\Admin\RestaurantController as AdminRestaurantController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\CheckoutController;
use App\Http\Controllers\Api\V1\Delivery\AssignmentController as DeliveryAssignmentController;
use App\Http\Controllers\Api\V1\Delivery\AvailabilityController as DeliveryAvailabilityController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\Restaurant\ApplicationController as RestaurantApplicationController;
use App\Http\Controllers\Api\V1\Restaurant\BranchController as RestaurantBranchController;
use App\Http\Controllers\Api\V1\Restaurant\DashboardController as RestaurantDashboardController;
use App\Http\Controllers\Api\V1\Restaurant\MenuController as RestaurantMenuController;
use App\Http\Controllers\Api\V1\Restaurant\OrderController as RestaurantOrderController;
use App\Http\Controllers\Api\V1\Restaurant\ProfileController as RestaurantProfileController;
use App\Http\Controllers\Api\V1\RestaurantCatalogController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    Route::get('restaurants', [RestaurantCatalogController::class, 'index']);
    Route::get('restaurants/{restaurant}', [RestaurantCatalogController::class, 'show']);
    Route::get('restaurants/{restaurant}/branches', [RestaurantCatalogController::class, 'branches']);
    Route::get('branches/{branch}/menu', [RestaurantCatalogController::class, 'branchMenu']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);

        Route::middleware('customer')->group(function () {
            Route::apiResource('addresses', AddressController::class);

            Route::get('cart', [CartController::class, 'show']);
            Route::post('cart/items', [CartController::class, 'storeItem']);
            Route::patch('cart/items/{item}', [CartController::class, 'updateItem']);
            Route::delete('cart/items/{item}', [CartController::class, 'destroyItem']);
            Route::post('cart/branch', [CartController::class, 'setBranch']);

            Route::post('checkout', [CheckoutController::class, 'store']);

            Route::get('orders', [OrderController::class, 'index']);
            Route::get('orders/{order}', [OrderController::class, 'show']);
            Route::post('orders/{order}/cancel', [OrderController::class, 'cancel']);
        });

        Route::post('restaurant-applications', [RestaurantApplicationController::class, 'store']);
        Route::get('restaurant/dashboard', RestaurantDashboardController::class);
        Route::put('restaurant/{restaurant}/profile', [RestaurantProfileController::class, 'update']);

        Route::get('restaurant/{restaurant}/branches', [RestaurantBranchController::class, 'index']);
        Route::post('restaurant/{restaurant}/branches', [RestaurantBranchController::class, 'store']);
        Route::get('restaurant/{restaurant}/branches/{branch}', [RestaurantBranchController::class, 'show']);
        Route::put('restaurant/{restaurant}/branches/{branch}', [RestaurantBranchController::class, 'update']);
        Route::delete('restaurant/{restaurant}/branches/{branch}', [RestaurantBranchController::class, 'destroy']);
        Route::put('restaurant/{restaurant}/branches/{branch}/hours', [RestaurantBranchController::class, 'syncHours']);

        Route::post('restaurant/{restaurant}/menu-categories', [RestaurantMenuController::class, 'storeCategory']);
        Route::put('restaurant/{restaurant}/menu-categories/{category}', [RestaurantMenuController::class, 'updateCategory']);
        Route::delete('restaurant/{restaurant}/menu-categories/{category}', [RestaurantMenuController::class, 'destroyCategory']);
        Route::post('restaurant/{restaurant}/menu-categories/{category}/items', [RestaurantMenuController::class, 'storeItem']);
        Route::put('restaurant/{restaurant}/menu-items/{menuItem}', [RestaurantMenuController::class, 'updateItem']);
        Route::delete('restaurant/{restaurant}/menu-items/{menuItem}', [RestaurantMenuController::class, 'destroyItem']);

        Route::get('restaurant/orders', [RestaurantOrderController::class, 'index']);
        Route::post('restaurant/orders/{order}/accept', [RestaurantOrderController::class, 'accept']);
        Route::post('restaurant/orders/{order}/reject', [RestaurantOrderController::class, 'reject']);
        Route::post('restaurant/orders/{order}/start-preparation', [RestaurantOrderController::class, 'startPreparation']);
        Route::post('restaurant/orders/{order}/ready', [RestaurantOrderController::class, 'ready']);

        Route::post('delivery/availability', [DeliveryAvailabilityController::class, 'store']);
        Route::get('delivery/assignments', [DeliveryAssignmentController::class, 'index']);
        Route::post('delivery/assignments/{assignment}/accept', [DeliveryAssignmentController::class, 'accept']);
        Route::post('delivery/assignments/{assignment}/pickup', [DeliveryAssignmentController::class, 'pickup']);
        Route::post('delivery/assignments/{assignment}/deliver', [DeliveryAssignmentController::class, 'deliver']);

        Route::middleware('platform-admin')->prefix('admin')->group(function () {
            Route::get('restaurants/pending', [AdminRestaurantController::class, 'pending']);
            Route::post('restaurants/{restaurant}/approve', [AdminRestaurantController::class, 'approve']);
            Route::post('restaurants/{restaurant}/reject', [AdminRestaurantController::class, 'reject']);

            Route::get('orders', [AdminOrderController::class, 'index']);
            Route::post('orders/{order}/assign-delivery', [AdminOrderController::class, 'assignDelivery']);
        });
    });
});