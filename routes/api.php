<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ListingController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PriceHistoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\RegionController;
use App\Http\Controllers\Api\ReviewController;
use Illuminate\Support\Facades\Route;

// Auth
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Données publiques de référence
Route::get('/regions', [RegionController::class, 'index']);
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{product}', [ProductController::class, 'show']);

// Marketplace publique
Route::get('/listings', [ListingController::class, 'index']);
Route::get('/listings/{listing}', [ListingController::class, 'show']);
Route::get('/producers/map', [ListingController::class, 'producersMap']);

// Prix publics
Route::get('/price-history', [PriceHistoryController::class, 'index']);
Route::get('/price-history/summary', [PriceHistoryController::class, 'summary']);

// Avis publics d'un vendeur
Route::get('/users/{user}/reviews', [ReviewController::class, 'forUser']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/me', [AuthController::class, 'updateProfile']);

    // Gestion des annonces (producteur)
    Route::get('/my-listings', [ListingController::class, 'myListings']);
    Route::post('/listings', [ListingController::class, 'store']);
    Route::put('/listings/{listing}', [ListingController::class, 'update']);
    Route::delete('/listings/{listing}', [ListingController::class, 'destroy']);

    // Commandes
    Route::get('/my-purchases', [OrderController::class, 'myPurchases']);
    Route::get('/my-sales', [OrderController::class, 'mySales']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);
    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus']);

    // Messagerie
    Route::get('/conversations', [MessageController::class, 'conversations']);
    Route::post('/conversations', [MessageController::class, 'startConversation']);
    Route::get('/conversations/{conversation}/messages', [MessageController::class, 'messages']);
    Route::post('/conversations/{conversation}/messages', [MessageController::class, 'sendMessage']);

    // Avis
    Route::post('/orders/{order}/review', [ReviewController::class, 'store']);
    // Administration
    Route::get('/admin/stats', [\App\Http\Controllers\Api\AdminController::class, 'stats']);
    Route::get('/admin/users', [\App\Http\Controllers\Api\AdminController::class, 'users']);
    Route::delete('/admin/users/{user}', [\App\Http\Controllers\Api\AdminController::class, 'deleteUser']);
    Route::get('/admin/listings', [\App\Http\Controllers\Api\AdminController::class, 'listings']);
    Route::delete('/admin/listings/{listing}', [\App\Http\Controllers\Api\AdminController::class, 'deleteListing']);
    Route::get('/admin/orders', [\App\Http\Controllers\Api\AdminController::class, 'orders']);
});