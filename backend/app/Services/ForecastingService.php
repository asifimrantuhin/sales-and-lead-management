<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ForecastingService
{
    /**
     * Get weighted forecast - based on probability
     */
    public function getWeightedForecast(User $user, string $period = 'month'): array
    {
        $cacheKey = "weighted_forecast_{$user->id}_{$period}";

        return Cache::remember($cacheKey, 3600, function () use ($user, $period) {
            $query = $this->getLeadsQuery($user)
                ->whereNotIn('stage', ['closed_won', 'closed_lost']);

            $dateFormat = $period === 'month' ? '%Y-%m' : '%Y-%W';

            $data = (clone $query)
                ->select(
                    DB::raw("DATE_FORMAT(created_at, '{$dateFormat}') as period"),
                    DB::raw('SUM(value * probability / 100) as weighted_value'),
                    DB::raw('SUM(value) as total_value'),
                    DB::raw('COUNT(*) as lead_count'),
                    DB::raw('AVG(probability) as avg_probability')
                )
                ->groupBy('period')
                ->orderBy('period')
                ->get()
                ->toArray();

            // Add current month if not present
            if (empty($data) || end($data)['period'] !== now()->format($period === 'month' ? 'Y-m' : 'Y-W')) {
                $totalOpen = (clone $query)->sum(DB::raw('value * probability / 100'));
                $data[] = [
                    'period' => now()->format($period === 'month' ? 'Y-m' : 'Y-W'),
                    'weighted_value' => $totalOpen,
                    'total_value' => (clone $query)->sum('value'),
                    'lead_count' => (clone $query)->count(),
                    'avg_probability' => (clone $query)->average('probability'),
                ];
            }

            return $data;
        });
    }

    /**
     * Get sales forecast vs actual
     */
    public function getForecastVsActual(User $user, string $year = null): array
    {
        $year = $year ?? now()->year;
        $cacheKey = "forecast_vs_actual_{$user->id}_{$year}";

        return Cache::remember($cacheKey, 3600, function () use ($user, $year) {
            $query = $this->getLeadsQuery($user);

            $months = [];

            for ($month = 1; $month <= 12; $month++) {
                $monthStart = now()->setYear($year)->setMonth($month)->startOfMonth();
                $monthEnd = $monthStart->copy()->endOfMonth();

                // Forecast (weighted open deals at start of month)
                $forecast = (clone $query)
                    ->whereBetween('created_at', [$monthStart, $monthEnd])
                    ->whereNotIn('stage', ['closed_won', 'closed_lost'])
                    ->sum(DB::raw('value * probability / 100'));

                // Actual (closed won deals in the month)
                $actual = (clone $query)
                    ->where('stage', 'closed_won')
                    ->whereBetween('closed_at', [$monthStart, $monthEnd])
                    ->sum('value');

                $months[] = [
                    'month' => $monthStart->format('M'),
                    'forecast' => $forecast,
                    'actual' => $actual,
                    'variance' => $actual - $forecast,
                    'variance_percent' => $forecast > 0 ? round(($actual - $forecast) / $forecast * 100, 2) : 0,
                ];
            }

            return $months;
        });
    }

    /**
     * Get quarterly targets vs actual
     */
    public function getQuarterlyTargets(User $user, string $year = null): array
    {
        $year = $year ?? now()->year;
        $cacheKey = "quarterly_targets_{$user->id}_{$year}";

        return Cache::remember($cacheKey, 3600, function () use ($user, $year) {
            $query = $this->getLeadsQuery($user);
            $quarters = [];

            for ($quarter = 1; $quarter <= 4; $quarter++) {
                $startMonth = (($quarter - 1) * 3) + 1;
                $endMonth = $quarter * 3;

                $quarterStart = now()->setYear($year)->setMonth($startMonth)->startOfQuarter();
                $quarterEnd = $quarterStart->copy()->setMonth($endMonth)->endOfMonth();

                // Pipeline value (open deals in quarter)
                $pipeline = (clone $query)
                    ->whereBetween('created_at', [$quarterStart, $quarterEnd])
                    ->whereNotIn('stage', ['closed_won', 'closed_lost'])
                    ->sum(DB::raw('value * probability / 100'));

                // Closed won in quarter
                $closed = (clone $query)
                    ->where('stage', 'closed_won')
                    ->whereBetween('closed_at', [$quarterStart, $quarterEnd])
                    ->sum('value');

                $quarters[] = [
                    'quarter' => "Q{$quarter}",
                    'period' => "{$year}-Q{$quarter}",
                    'pipeline_forecast' => $pipeline,
                    'actual_revenue' => $closed,
                    'achievement_percent' => $pipeline > 0 ? round($closed / $pipeline * 100, 2) : 0,
                    'lead_count' => (clone $query)
                        ->whereBetween('created_at', [$quarterStart, $quarterEnd])
                        ->count(),
                    'close_rate' => $this->calculateCloseRate($query, $quarterStart, $quarterEnd),
                ];
            }

            return $quarters;
        });
    }

    /**
     * Get revenue projection
     */
    public function getRevenueProjection(User $user, int $months = 6): array
    {
        $projections = [];
        $baseQuery = $this->getLeadsQuery($user);

        for ($i = 0; $i < $months; $i++) {
            $monthDate = now()->addMonths($i);
            
            // Projected revenue = sum of (deal_value * probability) for open deals
            $projected = (clone $baseQuery)
                ->whereNotIn('stage', ['closed_won', 'closed_lost'])
                ->sum(DB::raw('value * probability / 100'));

            // Historical conversion rate
            $historicalRate = $this->getHistoricalConversionRate($baseQuery);

            // Adjusted projection
            $adjustedProjection = $projected * $historicalRate;

            $projections[] = [
                'month' => $monthDate->format('Y-m'),
                'month_label' => $monthDate->format('M Y'),
                'projected_revenue' => round($projected, 2),
                'historical_rate' => round($historicalRate, 2),
                'adjusted_projection' => round($adjustedProjection, 2),
                'lead_count' => (clone $baseQuery)->whereNotIn('stage', ['closed_won', 'closed_lost'])->count(),
            ];
        }

        return $projections;
    }

    /**
     * Get win/loss analysis
     */
    public function getWinLossAnalysis(User $user): array
    {
        $query = $this->getLeadsQuery($user);

        $won = (clone $query)->where('stage', 'closed_won')->get();
        $lost = (clone $query)->where('stage', 'closed_lost')->get();

        $avgWonValue = $won->isEmpty() ? 0 : $won->avg('value');
        $avgLostValue = $lost->isEmpty() ? 0 : $lost->avg('value');
        $avgWonProbability = $won->isEmpty() ? 0 : $won->avg('probability');

        return [
            'total_won' => $won->count(),
            'total_lost' => $lost->count(),
            'win_rate' => ($won->count() + $lost->count()) > 0 
                ? round($won->count() / ($won->count() + $lost->count()) * 100, 2)
                : 0,
            'total_revenue_won' => $won->sum('value'),
            'total_revenue_lost' => $lost->sum('value'),
            'avg_deal_size_won' => round($avgWonValue, 2),
            'avg_deal_size_lost' => round($avgLostValue, 2),
            'avg_probability_won' => round($avgWonProbability, 2),
            'lost_by_reason' => $this->getLostByReason($lost),
            'won_by_source' => $this->getWonBySource($won),
        ];
    }

    /**
     * Get sales cycle length analysis
     */
    public function getSalesCycleAnalysis(User $user): array
    {
        $query = $this->getLeadsQuery($user);

        $closed = (clone $query)
            ->whereNotNull('closed_at')
            ->get();

        if ($closed->isEmpty()) {
            return [
                'avg_cycle_days' => 0,
                'min_cycle_days' => 0,
                'max_cycle_days' => 0,
                'median_cycle_days' => 0,
            ];
        }

        $cycles = $closed->map(function ($lead) {
            return $lead->closed_at->diffInDays($lead->created_at);
        })->toArray();

        sort($cycles);

        return [
            'avg_cycle_days' => round(array_sum($cycles) / count($cycles), 0),
            'min_cycle_days' => min($cycles),
            'max_cycle_days' => max($cycles),
            'median_cycle_days' => $cycles[count($cycles) / 2],
        ];
    }

    private function getLeadsQuery(User $user)
    {
        $query = Lead::query();

        if ($user->isSalesRepresentative()) {
            $query->where('assigned_to', $user->id);
        } elseif ($user->isSalesManager()) {
            $teamIds = $user->teamMembers()->pluck('id')->push($user->id);
            $query->whereIn('assigned_to', $teamIds);
        }

        return $query;
    }

    private function calculateCloseRate($query, $start, $end): float
    {
        $total = (clone $query)->whereBetween('created_at', [$start, $end])->count();
        $closed = (clone $query)
            ->where('stage', 'closed_won')
            ->whereBetween('closed_at', [$start, $end])
            ->count();

        return $total > 0 ? round($closed / $total * 100, 2) : 0;
    }

    private function getHistoricalConversionRate($query): float
    {
        $total = (clone $query)->count();
        $won = (clone $query)->where('stage', 'closed_won')->count();

        return $total > 0 ? $won / $total : 0.5; // Default to 50% if no history
    }

    private function getLostByReason($lost): array
    {
        return $lost->groupBy('close_reason')
            ->map(function ($group, $reason) {
                return [
                    'reason' => $reason ?? 'Not specified',
                    'count' => count($group),
                    'value' => $group->sum('value'),
                ];
            })
            ->values()
            ->toArray();
    }

    private function getWonBySource($won): array
    {
        return $won->groupBy('source')
            ->map(function ($group, $source) {
                return [
                    'source' => $source ?? 'Unknown',
                    'count' => count($group),
                    'value' => $group->sum('value'),
                    'avg_deal_size' => round($group->avg('value'), 2),
                ];
            })
            ->values()
            ->toArray();
    }
}
