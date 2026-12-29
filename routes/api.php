<?php

use App\Http\Controllers\Api\AdminBookingController;
use App\Http\Controllers\Api\AdminKostController;
use App\Http\Controllers\Api\AdminPaymentController;
use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\KostController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PemilikKostController;
use App\Http\Controllers\Api\PemilikRoomController;
use App\Http\Controllers\Api\RoomController;
use App\Http\Controllers\Api\WishlistController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// API v1 (docs/07-API-CONTRACT.md) — implemented per group, Auth first.
Route::prefix('v1')->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);

    // Public catalog (group 2)
    Route::get('/kosts', [KostController::class, 'index']);
    Route::get('/kosts/{id}', [KostController::class, 'show']);
    Route::get('/rooms', [RoomController::class, 'index']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);
    });

    // Penyewa: bookings & wishlist (group 3)
    Route::middleware('auth:sanctum')->group(function () {
        Route::apiResource('bookings', BookingController::class);
        Route::get('/wishlists', [WishlistController::class, 'index']);
        Route::post('/wishlists/toggle', [WishlistController::class, 'toggle']);
        Route::post('/bookings/{id}/payments', [PaymentController::class, 'store']);
        Route::get('/bookings/{id}/payments', [PaymentController::class, 'index']);
    });

    // Pemilik: kelola kost & kamar sendiri, daftar booking masuk (group 4)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/owner/kosts', [PemilikKostController::class, 'index']);
        Route::post('/owner/kosts', [PemilikKostController::class, 'store']);
        Route::get('/owner/kosts/{id}', [PemilikKostController::class, 'show']);
        Route::patch('/owner/kosts/{id}', [PemilikKostController::class, 'update']);
        Route::delete('/owner/kosts/{id}', [PemilikKostController::class, 'destroy']);
        Route::post('/owner/kosts/{id}/rooms', [PemilikRoomController::class, 'store']);
        Route::patch('/owner/rooms/{id}', [PemilikRoomController::class, 'update']);
        Route::delete('/owner/rooms/{id}', [PemilikRoomController::class, 'destroy']);
        Route::get('/owner/bookings', [PemilikKostController::class, 'bookings']);
    });

    // Admin: users, semua kost, booking (group 5)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/admin/users', [AdminUserController::class, 'index']);
        Route::post('/admin/users', [AdminUserController::class, 'store']);
        Route::get('/admin/users/{id}', [AdminUserController::class, 'show']);
        Route::patch('/admin/users/{id}', [AdminUserController::class, 'update']);
        Route::delete('/admin/users/{id}', [AdminUserController::class, 'destroy']);

        Route::get('/admin/kosts', [AdminKostController::class, 'index']);
        Route::post('/admin/kosts', [AdminKostController::class, 'store']);
        Route::get('/admin/kosts/{id}', [AdminKostController::class, 'show']);
        Route::patch('/admin/kosts/{id}', [AdminKostController::class, 'update']);
        Route::delete('/admin/kosts/{id}', [AdminKostController::class, 'destroy']);

        Route::get('/admin/bookings', [AdminBookingController::class, 'index']);
        Route::post('/admin/bookings/{id}/confirm', [AdminBookingController::class, 'confirm']);
        Route::get('/admin/payments', [AdminPaymentController::class, 'index']);
        Route::post('/admin/payments/{id}/verify', [AdminPaymentController::class, 'verify']);
    });
});
