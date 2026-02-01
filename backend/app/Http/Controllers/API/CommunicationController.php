<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Communication;
use App\Models\Lead;
use Illuminate\Http\Request;

class CommunicationController extends Controller
{
    public function index(Request $request, $leadId)
    {
        $user = $request->user();
        $lead = Lead::findOrFail($leadId);

        // Authorization check
        if (!$this->canViewLead($user, $lead)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $communications = $lead->communications()
            ->with('user')
            ->orderBy('communication_date', 'desc')
            ->paginate($request->get('per_page', 20));

        return response()->json([
            'data' => $communications->items(),
            'pagination' => [
                'total' => $communications->total(),
                'per_page' => $communications->perPage(),
                'current_page' => $communications->currentPage(),
                'last_page' => $communications->lastPage(),
            ],
        ]);
    }

    public function store(Request $request, $leadId)
    {
        $user = $request->user();
        $lead = Lead::findOrFail($leadId);

        // Authorization check
        if (!$this->canEditLead($user, $lead)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'type' => 'required|in:email,call,meeting,note,message,other',
            'subject' => 'nullable|string|max:255',
            'description' => 'required|string',
            'contact_email' => 'nullable|email',
            'contact_phone' => 'nullable|string|max:20',
            'communication_date' => 'required|date_format:Y-m-d H:i:s',
            'duration_minutes' => 'nullable|integer|min:0',
            'outcome' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'follow_up_required' => 'boolean',
            'follow_up_date' => 'nullable|date_format:Y-m-d H:i:s',
        ]);

        $validated['lead_id'] = $lead->id;
        $validated['user_id'] = $user->id;

        $communication = Communication::create($validated);

        // Create activity log entry
        if ($communication) {
            \App\Models\LeadActivity::create([
                'lead_id' => $lead->id,
                'user_id' => $user->id,
                'type' => 'communication',
                'description' => 'Communication logged: ' . $communication->getTypeLabel(),
                'metadata' => [
                    'communication_id' => $communication->id,
                    'communication_type' => $communication->type,
                ],
            ]);
        }

        return response()->json([
            'data' => $communication->load('user'),
            'message' => 'Communication logged successfully',
        ], 201);
    }

    public function show(Request $request, $leadId, $communicationId)
    {
        $user = $request->user();
        $lead = Lead::findOrFail($leadId);
        $communication = Communication::findOrFail($communicationId);

        // Authorization check
        if ($communication->lead_id !== $lead->id) {
            return response()->json(['message' => 'Communication not found for this lead'], 404);
        }

        if (!$this->canViewLead($user, $lead)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'data' => $communication->load('user'),
        ]);
    }

    public function update(Request $request, $leadId, $communicationId)
    {
        $user = $request->user();
        $lead = Lead::findOrFail($leadId);
        $communication = Communication::findOrFail($communicationId);

        // Authorization check
        if ($communication->lead_id !== $lead->id || $communication->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'type' => 'sometimes|in:email,call,meeting,note,message,other',
            'subject' => 'nullable|string|max:255',
            'description' => 'sometimes|string',
            'contact_email' => 'nullable|email',
            'contact_phone' => 'nullable|string|max:20',
            'communication_date' => 'sometimes|date_format:Y-m-d H:i:s',
            'duration_minutes' => 'nullable|integer|min:0',
            'outcome' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'follow_up_required' => 'boolean',
            'follow_up_date' => 'nullable|date_format:Y-m-d H:i:s',
        ]);

        $communication->update($validated);

        return response()->json([
            'data' => $communication->load('user'),
            'message' => 'Communication updated successfully',
        ]);
    }

    public function destroy(Request $request, $leadId, $communicationId)
    {
        $user = $request->user();
        $lead = Lead::findOrFail($leadId);
        $communication = Communication::findOrFail($communicationId);

        // Authorization check
        if ($communication->lead_id !== $lead->id || ($communication->user_id !== $user->id && !$user->isSuperAdmin())) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $communication->delete();

        return response()->json(['message' => 'Communication deleted successfully']);
    }

    public function getCommunicationTimeline(Request $request, $leadId)
    {
        $user = $request->user();
        $lead = Lead::findOrFail($leadId);

        if (!$this->canViewLead($user, $lead)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $communications = $lead->communications()
            ->with('user')
            ->orderBy('communication_date', 'desc')
            ->get()
            ->map(function ($comm) {
                return [
                    'id' => $comm->id,
                    'type' => $comm->type,
                    'type_label' => $comm->getTypeLabel(),
                    'description' => $comm->description,
                    'subject' => $comm->subject,
                    'date' => $comm->communication_date->format('Y-m-d H:i:s'),
                    'duration' => $comm->duration_minutes,
                    'outcome' => $comm->outcome,
                    'user' => $comm->user->name,
                    'follow_up' => $comm->follow_up_required,
                    'follow_up_date' => $comm->follow_up_date?->format('Y-m-d H:i:s'),
                ];
            });

        return response()->json([
            'data' => $communications,
            'total' => count($communications),
        ]);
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

    private function canEditLead($user, Lead $lead): bool
    {
        if ($user->isSuperAdmin() || $user->isSalesManager()) {
            return true;
        }

        return $user->isSalesRepresentative() && $lead->assigned_to === $user->id;
    }
}
