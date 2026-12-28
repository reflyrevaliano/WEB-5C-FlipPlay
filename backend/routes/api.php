<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CollectionController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\RatingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes (Tanpa Token JWT)
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

Route::apiResource('media', MediaController::class)
    ->only(['index', 'show'])
    ->parameters(['media' => 'media']);

/*
|--------------------------------------------------------------------------
| Protected Routes (Wajib Login JWT via Middleware auth:api)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:api')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });

    // Custom Action Relasi Koleksi Pengguna (User & Creator)
    Route::get('/collections', [CollectionController::class, 'index']);
    Route::post('/collections', [CollectionController::class, 'store']);
    Route::delete('/collections/{media}', [CollectionController::class, 'destroy']);

    // Rating Pribadi Pengguna (B1 - Media Rating Management)
    Route::get('/ratings', [RatingController::class, 'index']);
    Route::post('/ratings', [RatingController::class, 'store']);
    Route::match(['put', 'patch'], '/ratings/{rating}', [RatingController::class, 'update']);
    Route::delete('/ratings/{rating}', [RatingController::class, 'destroy']);

    // Creator Studio (Wajib urut: auth:api sebelum role:creator)
    Route::prefix('creator')
        ->middleware('role:creator')
        ->group(function () {
            Route::apiResource('media', MediaController::class)
                ->parameters(['media' => 'media'])
                ->names('creator.media');
        });
});
