<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GachaController;
use App\Http\Controllers\AdminController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user/profile', [AuthController::class, 'profile']);

    Route::get('/events', [GachaController::class, 'activeEvents']);
    Route::post('/gacha/{eventId}', [GachaController::class, 'pull']);
    Route::get('/user/history', [GachaController::class, 'history']);

    // Admin only
    Route::middleware('admin')->group(function () {
        Route::get('/admin/events', [AdminController::class, 'index']);
        Route::post('/admin/events', [AdminController::class, 'store']);
        Route::get('/admin/events/{event}', [AdminController::class, 'show']);
        Route::put('/admin/events/{event}', [AdminController::class, 'update']);
        Route::delete('/admin/events/{event}', [AdminController::class, 'destroy']);
        Route::post('/admin/events/{event}/items', [AdminController::class, 'addItem']);
        Route::put('/admin/items/{item}', [AdminController::class, 'updateItem']);      
        Route::delete('/admin/items/{item}', [AdminController::class, 'deleteItem']);
        Route::get('/admin/logs', [AdminController::class, 'allLogs']);
    });
});
