<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SalesController;
use App\Services\LoggedTestService;

Route::post('register', [UserController::class, 'register']);
Route::post('login', [UserController::class, 'login']);

Route::get('/stores', [StoreController::class, 'index']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/top', [ProductController::class, 'top']);
Route::get('/products/{id}', [ProductController::class, 'show']);
Route::get('/stores/{storeId}/products', [ProductController::class, 'getByStore']);


Route::middleware('auth:sanctum')->group(function () {
    Route::get('/cart', [CartController::class, 'index']);
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{id}', [OrderController::class, 'show']);

    Route::post('/cart/add', [CartController::class, 'addToCart']);
    Route::delete('/cart/remove/{productId}', [CartController::class, 'removeFromCart']);

    Route::post('/checkout', [OrderController::class, 'checkout']);
    Route::post('/checkoutsafe', [OrderController::class, 'checkoutSafe']);
    Route::post('/checkoutdistributed', [OrderController::class, 'checkoutDistributed']);
});

Route::post('/stores', [StoreController::class, 'store']);
// Route::delete('/stores/{id}', [StoreController::class, 'destroy']);

Route::post('/products', [ProductController::class, 'store']);
Route::put('/products/{id}/quantity', [ProductController::class, 'updateQuantity']);
// Route::delete('/products/{id}', [ProductController::class, 'destroy']);

//
// http://127.0.0.1:8000/api/seed
// http://127.0.0.1:8000/api/sequential
// http://127.0.0.1:8000/api/parallel
// http://127.0.0.1:8000/api/checkout

Route::get('/checkout', [SalesController::class, 'checkout']);

Route::get('/seed', [SalesController::class, 'seedData']);
Route::get('/sequential', [SalesController::class, 'runSequential']);
Route::get('/parallel', action: [SalesController::class, 'runParallel']);

Route::get('/test-aop', function (LoggedTestService $service) {
    return $service->hello();
});
