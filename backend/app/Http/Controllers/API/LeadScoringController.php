<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Services\LeadScoringService;
use Illuminate\Http\Request;

class LeadScoringController extends Controller
{
    public function __construct(private LeadScoringService $scoringService)
    {
    }

    public function getScoringForLead(Request $request, $leadId)
    {
        $user = $request->user();
        $lead = Lead::findOrFail($leadId);

        // Check authorization
        if (!$this->canViewLead($user, $lead)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $score = $lead->score()->latest()->first();

        if (!$score) {
            // Calculate if not exists
            $score = $this->scoringService->scoreLead($lead);
        }

        return response()->json(['data' => $score]);
    }

    public function recalculateScore(Request $request, $leadId)
    {
        $user = $request->user();
        $lead = Lead::findOrFail($leadId);

        // Only managers and admins can recalculate
        if (!$user->isSuperAdmin() && !$user->isSalesManager()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $score = $this->scoringService->scoreLead($lead);

        return response()->json([
            'data' => $score,
            'message' => 'Lead scored successfully',
        ]);
    }

    public function getHotLeads(Request $request)
    {
        $user = $request->user();

        if ($user->isSalesRepresentative()) {
            $leads = Lead::where('assigned_to', $user->id)
                ->with(['score', 'assignedUser', 'company'])
                ->get()
                ->filter(function ($lead) {
                    $score = $lead->score()->latest()->first();
                    return $score && $score->temperature === 'hot';
                })
                ->values();
        } elseif ($user->isSalesManager()) {
            $teamIds = $user->teamMembers()->pluck('id')->push($user->id);
            $leads = Lead::whereIn('assigned_to', $teamIds)
                ->with(['score', 'assignedUser', 'company'])
                ->get()
                ->filter(function ($lead) {
                    $score = $lead->score()->latest()->first();
                    return $score && $score->temperature === 'hot';
                })
                ->values();
        } else {
            $leads = Lead::with(['score', 'assignedUser', 'company'])
                ->get()
                ->filter(function ($lead) {
                    $score = $lead->score()->latest()->first();
                    return $score && $score->temperature === 'hot';
                })
                ->values();
        }

        return response()->json(['data' => $leads]);
    }

    public function scoreAllLeads(Request $request)
    {
        $user = $request->user();

        if (!$user->isSuperAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // This should ideally be dispatched to a queue job
        $this->scoringService->scoreAllLeads();

        return response()->json(['message' => 'All leads scored successfully']);
    }

    private function canViewLead($user, Lead $lead): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isSalesRepresentative() && $lead->assigned_to === $user->id) {
            return true;
        }

        if ($user->isSalesManager()) {
            $teamIds = $user->teamMembers()->pluck('id')->push($user->id);
            return in_array($lead->assigned_to, $teamIds);
        }

        return $user->isViewer();
    }
}
