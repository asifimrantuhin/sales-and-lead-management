<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\LeadActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ActivityController extends Controller
{
    public function index(Request $request, $leadId)
    {
        $user = $request->user();
        $query = Lead::query();

        if ($user->isSalesRepresentative()) {
            $query->where('assigned_to', $user->id);
        } elseif ($user->isSalesManager()) {
            $teamIds = $user->teamMembers()->pluck('id')->push($user->id);
            $query->whereIn('assigned_to', $teamIds);
        }

        $lead = $query->findOrFail($leadId);

        $activities = LeadActivity::where('lead_id', $lead->id)
            ->with('user:id,name,email')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($activities);
    }

    public function store(Request $request, $leadId)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required|in:call,email,meeting,note,stage_change',
            'description' => 'required|string',
            'metadata' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = $request->user();
        $query = Lead::query();

        if ($user->isSalesRepresentative()) {
            $query->where('assigned_to', $user->id);
        } elseif ($user->isSalesManager()) {
            $teamIds = $user->teamMembers()->pluck('id')->push($user->id);
            $query->whereIn('assigned_to', $teamIds);
        }

        $lead = $query->findOrFail($leadId);

        $activity = LeadActivity::create([
            'lead_id' => $lead->id,
            'user_id' => $user->id,
            'type' => $request->type,
            'description' => $request->description,
            'metadata' => $request->metadata,
        ]);

        return response()->json($activity->load('user'), 201);
    }
}

