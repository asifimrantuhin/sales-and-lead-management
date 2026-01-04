<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLeadRequest;
use App\Http\Requests\UpdateLeadRequest;
use App\Http\Resources\LeadResource;
use App\Services\LeadService;
use Illuminate\Http\Request;

class LeadController extends Controller
{
    public function __construct(private LeadService $leadService)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $query = $this->leadService->getLeadsQuery($user);

        // Filters
        if ($request->has('stage')) {
            $query->where('stage', $request->stage);
        }

        if ($request->has('source')) {
            $query->where('source', $request->source);
        }

        if ($request->has('assigned_to')) {
            $query->where('assigned_to', $request->assigned_to);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('company', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $leads = $query->with(['assignedUser', 'creator'])
            ->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 15));

        return LeadResource::collection($leads);
    }

    public function store(StoreLeadRequest $request)
    {
        $lead = $this->leadService->create($request->validated(), $request->user());

        return new LeadResource($lead->load(['assignedUser', 'creator']));
    }

    public function show(Request $request, $id)
    {
        $user = $request->user();
        $query = $this->leadService->getLeadsQuery($user);

        $lead = $query->with(['assignedUser', 'creator', 'activities.user', 'reminders'])
            ->findOrFail($id);

        return new LeadResource($lead);
    }

    public function update(UpdateLeadRequest $request, $id)
    {
        $user = $request->user();
        $query = $this->leadService->getLeadsQuery($user);

        $lead = $query->findOrFail($id);
        $lead = $this->leadService->update($lead, $request->validated(), $user);

        return new LeadResource($lead->load(['assignedUser', 'creator']));
    }

    public function destroy(Request $request, $id)
    {
        $user = $request->user();

        if (!$user->isSuperAdmin() && !$user->isSalesManager()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $query = $this->leadService->getLeadsQuery($user);
        $lead = $query->findOrFail($id);
        $lead->delete();

        return response()->json(['message' => 'Lead deleted successfully']);
    }

    public function stats(Request $request)
    {
        $stats = $this->leadService->getStats($request->user());

        return response()->json($stats);
    }
}

