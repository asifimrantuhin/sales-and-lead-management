<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\AssignmentService;
use Illuminate\Http\Request;

class AssignmentStrategyController extends Controller
{
    public function getStrategies()
    {
        $service = new AssignmentService();

        return response()->json([
            'strategies' => $service->getAvailableStrategies(),
        ]);
    }

    public function assignLead(Request $request)
    {
        $user = $request->user();

        if (!($user->isSuperAdmin() || $user->isSalesManager())) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'lead_id' => 'required|integer|exists:leads,id',
            'strategy' => 'required|in:round_robin,workload_balancing,skills_based,geographic',
            'territory' => 'nullable|string',
        ]);

        $service = new AssignmentService();
        $assignee = $service->assignLead(
            \App\Models\Lead::find($validated['lead_id']),
            $user,
            $validated
        );

        if (!$assignee) {
            return response()->json(['message' => 'No available assignee'], 400);
        }

        return response()->json([
            'assignee_id' => $assignee,
            'strategy' => $validated['strategy'],
        ]);
    }
}
