<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    public function getFunnelMetrics(User $user): array
    {
        return Cache::remember('funnel_metrics_' . $user->id, 3600, function () use ($user) {
            $query = $this->getLeadsQuery($user);

            $stages = ['new', 'contacted', 'qualified', 'proposal', 'negotiation', 'closed_won'];
            $metrics = [];

            foreach ($stages as $index => $stage) {
                $count = (clone $query)->where('stage', $stage)->count();
                $previousCount = $index > 0 ? (clone $query)->where('stage', $stages[$index - 1])->count() : $count;

                $conversionRate = $previousCount > 0 ? ($count / $previousCount) * 100 : 0;

                $metrics[$stage] = [
                    'count' => $count,
                    'conversion_rate' => round($conversionRate, 2),
                ];
            }

            return $metrics;
        });
    }

    public function getSourcePerformance(User $user): array
    {
        return Cache::remember('source_performance_' . $user->id, 3600, function () use ($user) {
            $query = $this->getLeadsQuery($user);

            return (clone $query)
                ->select('source', DB::raw('count(*) as total'), DB::raw('sum(case when stage = "closed_won" then 1 else 0 end) as won'))
                ->whereNotNull('source')
                ->groupBy('source')
                ->get()
                ->map(function ($item) {
                    return [
                        'source' => $item->source,
                        'total' => $item->total,
                        'won' => $item->won,
                        'conversion_rate' => $item->total > 0 ? round(($item->won / $item->total) * 100, 2) : 0,
                    ];
                })
                ->toArray();
        });
    }

    public function getTeamPerformance(User $manager): array
    {
        if (!$manager->isSalesManager() && !$manager->isSuperAdmin()) {
            return [];
        }

        return Cache::remember('team_performance_' . $manager->id, 3600, function () use ($manager) {
            $teamIds = $manager->isSuperAdmin()
                ? User::where('role', 'sales_representative')->pluck('id')
                : $manager->teamMembers()->pluck('id');

            return User::whereIn('id', $teamIds)
                ->get()
                ->map(function ($user) {
                    $leads = Lead::where('assigned_to', $user->id);
                    $total = $leads->count();
                    $won = (clone $leads)->where('stage', 'closed_won')->count();
                    $open = (clone $leads)->whereNotIn('stage', ['closed_won', 'closed_lost'])->count();
                    $pipelineValue = (clone $leads)->whereNotIn('stage', ['closed_won', 'closed_lost'])->sum('value') ?? 0;

                    return [
                        'user_id' => $user->id,
                        'name' => $user->name,
                        'total_leads' => $total,
                        'won' => $won,
                        'open' => $open,
                        'conversion_rate' => $total > 0 ? round(($won / $total) * 100, 2) : 0,
                        'pipeline_value' => $pipelineValue,
                    ];
                })
                ->toArray();
        });
    }

    public function getTimeBasedAnalytics(User $user, string $period = 'month'): array
    {
        $cacheKey = "time_analytics_{$user->id}_{$period}";

        return Cache::remember($cacheKey, 3600, function () use ($user, $period) {
            $query = $this->getLeadsQuery($user);
            $dateFormat = $period === 'month' ? '%Y-%m' : '%Y-%W';

            return (clone $query)
                ->select(
                    DB::raw("DATE_FORMAT(created_at, '{$dateFormat}') as period"),
                    DB::raw('count(*) as total'),
                    DB::raw('sum(case when stage = "closed_won" then 1 else 0 end) as won'),
                    DB::raw('sum(value) as revenue')
                )
                ->groupBy('period')
                ->orderBy('period')
                ->get()
                ->toArray();
        });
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
}

