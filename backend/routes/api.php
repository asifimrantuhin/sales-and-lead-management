<?php

use App\Http\Controllers\API\ActivityController;
use App\Http\Controllers\API\AnalyticsController;
use App\Http\Controllers\API\AssignmentStrategyController;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\BulkOperationController;
use App\Http\Controllers\API\CommunicationController;
use App\Http\Controllers\API\CompanyController;
use App\Http\Controllers\API\DashboardController;
use App\Http\Controllers\API\ExportController;
use App\Http\Controllers\API\ForecastingController;
use App\Http\Controllers\API\LeadController;
use App\Http\Controllers\API\LeadScoringController;
use App\Http\Controllers\API\NotificationController;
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
    Route::get('/leads-filter-options', [LeadController::class, 'filterOptions']);

    // Companies
    Route::apiResource('companies', CompanyController::class);
    Route::get('/companies-industries', [CompanyController::class, 'getIndustries']);

    // Lead Scoring
    Route::prefix('leads')->group(function () {
        Route::get('/{leadId}/score', [LeadScoringController::class, 'getScoringForLead']);
        Route::post('/{leadId}/recalculate-score', [LeadScoringController::class, 'recalculateScore']);
    });
    Route::get('/leads/hot', [LeadScoringController::class, 'getHotLeads']);
    Route::post('/leads/score-all', [LeadScoringController::class, 'scoreAllLeads']);

    // Bulk Operations
    Route::prefix('bulk')->group(function () {
        Route::post('/update-stage', [BulkOperationController::class, 'bulkUpdateStage']);
        Route::post('/update-assignment', [BulkOperationController::class, 'bulkUpdateAssignment']);
        Route::post('/update-probability', [BulkOperationController::class, 'bulkUpdateProbability']);
        Route::post('/update-value', [BulkOperationController::class, 'bulkUpdateValue']);
        Route::post('/delete', [BulkOperationController::class, 'bulkDelete']);
        Route::post('/export', [BulkOperationController::class, 'bulkExport']);
    });

    // Assignment Strategies
    Route::prefix('assignment')->group(function () {
        Route::get('/strategies', [AssignmentStrategyController::class, 'getStrategies']);
        Route::post('/assign-lead', [AssignmentStrategyController::class, 'assignLead']);
    });

    // Activities
    Route::get('/leads/{leadId}/activities', [ActivityController::class, 'index']);
    Route::post('/leads/{leadId}/activities', [ActivityController::class, 'store']);

    // Communications
    Route::prefix('leads/{leadId}/communications')->group(function () {
        Route::get('', [CommunicationController::class, 'index']);
        Route::post('', [CommunicationController::class, 'store']);
        Route::get('/timeline', [CommunicationController::class, 'getCommunicationTimeline']);
        Route::get('/{communicationId}', [CommunicationController::class, 'show']);
        Route::put('/{communicationId}', [CommunicationController::class, 'update']);
        Route::delete('/{communicationId}', [CommunicationController::class, 'destroy']);
    });

    // Reminders
    Route::apiResource('reminders', ReminderController::class)->except(['show']);

    // Notifications
    Route::prefix('notifications')->group(function () {
        Route::get('', [NotificationController::class, 'index']);
        Route::get('/unread-count', [NotificationController::class, 'getUnreadCount']);
        Route::post('/{notificationId}/mark-as-read', [NotificationController::class, 'markAsRead']);
        Route::post('/mark-all-as-read', [NotificationController::class, 'markAllAsRead']);
        Route::delete('/{notificationId}', [NotificationController::class, 'delete']);
        Route::post('/clear-all', [NotificationController::class, 'clearAll']);
        Route::get('/preferences', [NotificationController::class, 'getPreferences']);
        Route::put('/preferences', [NotificationController::class, 'updatePreferences']);
    });

    // Analytics
    Route::prefix('analytics')->group(function () {
        Route::get('/funnel', [AnalyticsController::class, 'funnel']);
        Route::get('/source-performance', [AnalyticsController::class, 'sourcePerformance']);
        Route::get('/team-performance', [AnalyticsController::class, 'teamPerformance']);
        Route::get('/time-based', [AnalyticsController::class, 'timeBased']);
    });

    // Forecasting
    Route::prefix('forecasting')->group(function () {
        Route::get('/weighted-forecast', [ForecastingController::class, 'getWeightedForecast']);
        Route::get('/forecast-vs-actual', [ForecastingController::class, 'getForecastVsActual']);
        Route::get('/quarterly-targets', [ForecastingController::class, 'getQuarterlyTargets']);
        Route::get('/revenue-projection', [ForecastingController::class, 'getRevenueProjection']);
        Route::get('/win-loss-analysis', [ForecastingController::class, 'getWinLossAnalysis']);
        Route::get('/sales-cycle-analysis', [ForecastingController::class, 'getSalesCycleAnalysis']);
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

