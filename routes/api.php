<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerLeadController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Admin only routes
    Route::middleware('role:admin')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
    });

    // Customer Lead routes
    Route::prefix('leads')->group(function () {
        // Admin, Marketing, and Customer can view leads (index logic filters by role)
        Route::get('/', [CustomerLeadController::class, 'index'])->middleware('role:admin|marketing|customer');

        // Only Marketing can create leads
        Route::post('/', [CustomerLeadController::class, 'store'])->middleware('role:marketing');
    });

    // Customer only routes (placeholder for profile)
    Route::middleware('role:customer')->get('/profile', function () {
        return response()->json([
            'success' => true,
            'data' => auth()->user(),
        ]);
    });
});
