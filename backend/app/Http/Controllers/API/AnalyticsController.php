<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function __construct(private AnalyticsService $analyticsService)
    {
    }

    public function funnel(Request $request)
    {
        $metrics = $this->analyticsService->getFunnelMetrics($request->user());

        return response()->json($metrics);
    }

    public function sourcePerformance(Request $request)
    {
        $performance = $this->analyticsService->getSourcePerformance($request->user());

        return response()->json($performance);
    }

    public function teamPerformance(Request $request)
    {
        $performance = $this->analyticsService->getTeamPerformance($request->user());

        return response()->json($performance);
    }

    public function timeBased(Request $request)
    {
        $period = $request->get('period', 'month');
        $analytics = $this->analyticsService->getTimeBasedAnalytics($request->user(), $period);

        return response()->json($analytics);
    }
}

