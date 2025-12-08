<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\PersonController;
use App\Http\Controllers\AuthController;

Route::middleware('auth:sanctum')->group(function () {
    // CRUD
    Route::get('/people', [PersonController::class, 'index']);
    Route::post('/people', [PersonController::class, 'store']);

    // recommended
    Route::get('/people/recommended', [PersonController::class, 'recommended']);

    // user's liked list
    Route::get('/people/liked', [PersonController::class, 'liked']);

    // CRUD
    Route::get('/people/{person}', [PersonController::class, 'show']);
    Route::patch('/people/{person}', [PersonController::class, 'update']);
    Route::delete('/people/{person}', [PersonController::class, 'destroy']);

    // like/dislike
    Route::post('/people/{person}/like', [PersonController::class, 'like']);
    Route::post('/people/{person}/dislike', [PersonController::class, 'dislike']);
});

// Public
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);