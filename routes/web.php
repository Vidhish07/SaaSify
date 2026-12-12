<?php

use App\Http\Controllers\Web\AddressController;
use App\Http\Controllers\Web\AdminController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CartController;
use App\Http\Controllers\Web\CheckoutController;
use App\Http\Controllers\Web\DeliveryController;
use App\Http\Controllers\Web\OrderController;
use App\Http\Controllers\Web\RestaurantBrowseController;
use App\Http\Controllers\Web\RestaurantKitchenController;
use App\Http\Controllers\Web\RestaurantMenuController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'home'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::get('/restaurants', [RestaurantBrowseController::class, 'index'])->name('restaurants.index');
Route::get('/restaurants/{restaurant}', [RestaurantBrowseController::class, 'show'])->name('restaurants.show');
Route::get('/restaurants/{restaurant}/branches/{branch}/menu', [RestaurantBrowseController::class, 'menu'])
    ->name('restaurants.menu');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('customer')->group(function () {
        Route::get('/cart', [CartController::class, 'show'])->name('cart.show');
        Route::post('/cart/items', [CartController::class, 'addItem'])->name('cart.items.add');
        Route::patch('/cart/items/{item}', [CartController::class, 'updateItem'])->name('cart.items.update');
        Route::delete('/cart/items/{item}', [CartController::class, 'removeItem'])->name('cart.items.remove');

        Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
        Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');

        Route::get('/addresses', [AddressController::class, 'index'])->name('addresses.index');
        Route::post('/addresses', [AddressController::class, 'store'])->name('addresses.store');
        Route::delete('/addresses/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');
    });

    Route::middleware('restaurant-operator')->prefix('kitchen')->name('restaurant.')->group(function () {
        Route::get('/', [RestaurantKitchenController::class, 'index'])->name('kitchen');
        Route::post('/orders/{order}/accept', [RestaurantKitchenController::class, 'accept'])->name('orders.accept');
        Route::post('/orders/{order}/reject', [RestaurantKitchenController::class, 'reject'])->name('orders.reject');
        Route::post('/orders/{order}/prepare', [RestaurantKitchenController::class, 'startPreparation'])->name('orders.prepare');
        Route::post('/orders/{order}/ready', [RestaurantKitchenController::class, 'ready'])->name('orders.ready');
        Route::get('/menu', [RestaurantMenuController::class, 'index'])->name('menu');
    });

    Route::middleware('delivery-partner')->prefix('delivery')->name('delivery.')->group(function () {
        Route::get('/assignments', [DeliveryController::class, 'assignments'])->name('assignments');
        Route::post('/availability', [DeliveryController::class, 'availability'])->name('availability');
        Route::post('/assignments/{assignment}/accept', [DeliveryController::class, 'accept'])->name('accept');
        Route::post('/assignments/{assignment}/pickup', [DeliveryController::class, 'pickup'])->name('pickup');
        Route::post('/assignments/{assignment}/deliver', [DeliveryController::class, 'deliver'])->name('deliver');
    });

    Route::middleware('platform-admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/restaurants/pending', [AdminController::class, 'pendingRestaurants'])->name('restaurants.pending');
        Route::post('/restaurants/{restaurant}/approve', [AdminController::class, 'approve'])->name('restaurants.approve');
        Route::post('/restaurants/{restaurant}/reject', [AdminController::class, 'reject'])->name('restaurants.reject');
        Route::get('/orders', [AdminController::class, 'orders'])->name('orders');
        Route::post('/orders/{order}/assign-delivery', [AdminController::class, 'assignDelivery'])->name('orders.assign');
    });
});
