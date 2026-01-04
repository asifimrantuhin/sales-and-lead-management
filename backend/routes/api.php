<?php

use App\Http\Controllers\API\ActivityController;
use App\Http\Controllers\API\AnalyticsController;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\DashboardController;
use App\Http\Controllers\API\ExportController;
use App\Http\Controllers\API\LeadController;
use App\Http\Controllers\API\ReminderController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Leads
    Route::apiResource('leads', LeadController::class);
    Route::get('/leads/stats/summary', [LeadController::class, 'stats']);

    // Activities
    Route::get('/leads/{leadId}/activities', [ActivityController::class, 'index']);
    Route::post('/leads/{leadId}/activities', [ActivityController::class, 'store']);

    // Reminders
    Route::apiResource('reminders', ReminderController::class)->except(['show']);

    // Analytics
    Route::prefix('analytics')->group(function () {
        Route::get('/funnel', [AnalyticsController::class, 'funnel']);
        Route::get('/source-performance', [AnalyticsController::class, 'sourcePerformance']);
        Route::get('/team-performance', [AnalyticsController::class, 'teamPerformance']);
        Route::get('/time-based', [AnalyticsController::class, 'timeBased']);
    });

    // Dashboards
    Route::prefix('dashboard')->group(function () {
        Route::get('/sales-rep', [DashboardController::class, 'salesRep']);
        Route::get('/sales-manager', [DashboardController::class, 'salesManager']);
        Route::get('/admin', [DashboardController::class, 'admin']);
    });

    // Export
    Route::get('/export/leads', [ExportController::class, 'leads']);

    // Users (for managers/admins)
    Route::get('/users', function (\Illuminate\Http\Request $request) {
        $user = $request->user();
        
        if (!$user->isSalesManager() && !$user->isSuperAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $query = \App\Models\User::query();

        if ($user->isSalesManager()) {
            $teamIds = $user->teamMembers()->pluck('id')->push($user->id);
            $query->whereIn('id', $teamIds);
        }

        return \App\Http\Resources\UserResource::collection($query->get());
    });
});

