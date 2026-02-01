<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\ForecastingService;
use Illuminate\Http\Request;

class ForecastingController extends Controller
{
    public function __construct(private ForecastingService $forecastingService)
    {
    }

    public function getWeightedForecast(Request $request)
    {
        $user = $request->user();
        $period = $request->get('period', 'month'); // month or week

        $forecast = $this->forecastingService->getWeightedForecast($user, $period);

        return response()->json([
            'data' => $forecast,
            'period' => $period,
        ]);
    }

    public function getForecastVsActual(Request $request)
    {
        $user = $request->user();
        $year = $request->get('year');

        $data = $this->forecastingService->getForecastVsActual($user, $year);

        return response()->json([
            'data' => $data,
            'year' => $year ?? now()->year,
        ]);
    }

    public function getQuarterlyTargets(Request $request)
    {
        $user = $request->user();
        $year = $request->get('year');

        $data = $this->forecastingService->getQuarterlyTargets($user, $year);

        return response()->json([
            'data' => $data,
            'year' => $year ?? now()->year,
        ]);
    }

    public function getRevenueProjection(Request $request)
    {
        $user = $request->user();
        $months = $request->get('months', 6);

        $projection = $this->forecastingService->getRevenueProjection($user, $months);

        return response()->json([
            'data' => $projection,
            'months' => $months,
        ]);
    }

    public function getWinLossAnalysis(Request $request)
    {
        $user = $request->user();

        $analysis = $this->forecastingService->getWinLossAnalysis($user);

        return response()->json(['data' => $analysis]);
    }

    public function getSalesCycleAnalysis(Request $request)
    {
        $user = $request->user();

        $analysis = $this->forecastingService->getSalesCycleAnalysis($user);

        return response()->json(['data' => $analysis]);
    }
}
