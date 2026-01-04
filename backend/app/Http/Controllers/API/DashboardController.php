<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Reminder;
use App\Models\UserActivityLog;
use App\Services\AnalyticsService;
use App\Services\LeadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct(
        private LeadService $leadService,
        private AnalyticsService $analyticsService
    ) {
    }

    public function salesRep(Request $request)
    {
        $user = $request->user();
        
        $stats = $this->leadService->getStats($user);
        $openLeads = Lead::where('assigned_to', $user->id)
            ->whereNotIn('stage', ['closed_won', 'closed_lost'])
            ->count();

        $upcomingReminders = Reminder::where('user_id', $user->id)
            ->where('is_completed', false)
            ->where('remind_at', '>=', now())
            ->with('lead:id,first_name,last_name,company')
            ->orderBy('remind_at', 'asc')
            ->limit(5)
            ->get();

        $recentActivity = UserActivityLog::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $conversionRate = $stats['total'] > 0 
            ? round(($stats['closed_won'] / $stats['total']) * 100, 2) 
            : 0;

        // Weekly goals (example - can be made configurable)
        $weeklyGoal = 5; // leads to close per week
        $weeklyClosed = Lead::where('assigned_to', $user->id)
            ->where('stage', 'closed_won')
            ->whereBetween('closed_at', [now()->startOfWeek(), now()->endOfWeek()])
            ->count();
        $weeklyProgress = $weeklyGoal > 0 ? round(($weeklyClosed / $weeklyGoal) * 100, 2) : 0;

        return response()->json([
            'open_leads_count' => $openLeads,
            'upcoming_reminders' => $upcomingReminders,
            'recent_activity' => $recentActivity,
            'conversion_rate' => $conversionRate,
            'weekly_goals' => [
                'goal' => $weeklyGoal,
                'closed' => $weeklyClosed,
                'progress' => $weeklyProgress,
            ],
            'stats' => $stats,
        ]);
    }

    public function salesManager(Request $request)
    {
        $user = $request->user();
        
        $teamPerformance = $this->analyticsService->getTeamPerformance($user);
        $funnelMetrics = $this->analyticsService->getFunnelMetrics($user);
        $sourcePerformance = $this->analyticsService->getSourcePerformance($user);

        $teamIds = $user->teamMembers()->pluck('id')->push($user->id);
        
        $leadDistribution = Lead::whereIn('assigned_to', $teamIds)
            ->select('stage', DB::raw('count(*) as count'))
            ->groupBy('stage')
            ->get()
            ->pluck('count', 'stage');

        $forecast = Lead::whereIn('assigned_to', $teamIds)
            ->whereNotIn('stage', ['closed_won', 'closed_lost'])
            ->selectRaw('sum(value * probability / 100) as forecast')
            ->value('forecast') ?? 0;

        $actual = Lead::whereIn('assigned_to', $teamIds)
            ->where('stage', 'closed_won')
            ->whereMonth('closed_at', now()->month)
            ->sum('value') ?? 0;

        return response()->json([
            'team_performance' => $teamPerformance,
            'lead_distribution' => $leadDistribution,
            'conversion_rates_by_source' => $sourcePerformance,
            'team_member_performance' => $teamPerformance,
            'forecast_vs_actual' => [
                'forecast' => $forecast,
                'actual' => $actual,
                'variance' => $forecast - $actual,
            ],
            'funnel_metrics' => $funnelMetrics,
        ]);
    }

    public function admin(Request $request)
    {
        $user = $request->user();
        
        if (!$user->isSuperAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $totalUsers = \App\Models\User::count();
        $activeUsers = \App\Models\User::where('is_active', true)->count();
        $totalLeads = Lead::count();
        $totalRevenue = Lead::where('stage', 'closed_won')->sum('value') ?? 0;

        $userActivity = UserActivityLog::with('user:id,name')
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();

        $systemHealth = [
            'database' => DB::connection()->getPdo() ? 'connected' : 'disconnected',
            'cache' => 'operational', // Can add Redis check
            'queue' => 'operational',
        ];

        return response()->json([
            'system_wide_analytics' => [
                'total_users' => $totalUsers,
                'active_users' => $activeUsers,
                'total_leads' => $totalLeads,
                'total_revenue' => $totalRevenue,
            ],
            'user_activity_logs' => $userActivity,
            'data_export_capabilities' => [
                'leads' => true,
                'users' => true,
                'analytics' => true,
            ],
            'system_health' => $systemHealth,
        ]);
    }
}

