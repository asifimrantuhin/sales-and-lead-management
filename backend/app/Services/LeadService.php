<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Reminder;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class LeadService
{
    private AssignmentService $assignmentService;

    public function __construct()
    {
        $this->assignmentService = new AssignmentService();
    }

    public function create(array $data, User $user, array $options = []): Lead
    {
        return DB::transaction(function () use ($data, $user, $options) {
            // Auto-assign based on strategy if not specified
            if (!isset($data['assigned_to'])) {
                $strategy = $options['assignment_strategy'] ?? 'workload_balancing';
                $this->assignmentService->setStrategy($strategy);
                $data['assigned_to'] = $this->assignmentService->getNextAssignee($user);
            }

            $data['created_by'] = $user->id;
            $lead = Lead::create($data);

            // Log activity
            LeadActivity::create([
                'lead_id' => $lead->id,
                'user_id' => $user->id,
                'type' => 'created',
                'description' => 'Lead created',
            ]);

            // Set initial reminder for 24-hour follow-up
            Reminder::create([
                'lead_id' => $lead->id,
                'user_id' => $data['assigned_to'],
                'message' => 'Follow up with ' . $lead->full_name,
                'remind_at' => now()->addDay(),
            ]);

            Cache::forget('leads_stats_' . $user->id);

            return $lead;
        });
    }

    public function update(Lead $lead, array $data, User $user): Lead
    {
        return DB::transaction(function () use ($lead, $data, $user) {
            $oldStage = $lead->stage;
            $lead->update($data);

            // Log stage changes
            if (isset($data['stage']) && $data['stage'] !== $oldStage) {
                LeadActivity::create([
                    'lead_id' => $lead->id,
                    'user_id' => $user->id,
                    'type' => 'stage_change',
                    'description' => "Stage changed from {$oldStage} to {$data['stage']}",
                    'metadata' => ['old_stage' => $oldStage, 'new_stage' => $data['stage']],
                ]);

                // Update timestamps based on stage
                if ($data['stage'] === 'contacted' && !$lead->contacted_at) {
                    $lead->update(['contacted_at' => now()]);
                } elseif ($data['stage'] === 'qualified' && !$lead->qualified_at) {
                    $lead->update(['qualified_at' => now()]);
                } elseif ($data['stage'] === 'proposal' && !$lead->proposal_sent_at) {
                    $lead->update(['proposal_sent_at' => now()]);
                } elseif (in_array($data['stage'], ['closed_won', 'closed_lost']) && !$lead->closed_at) {
                    $lead->update(['closed_at' => now()]);
                }
            }

            Cache::forget('leads_stats_' . $user->id);

            return $lead->fresh();
        });
    }

    public function getNextAssignee(User $user, array $options = []): ?int
    {
        $strategy = $options['strategy'] ?? 'workload_balancing';
        $this->assignmentService->setStrategy($strategy);
        return $this->assignmentService->getNextAssignee($user);
    }

    public function getStats(User $user): array
    {
        return Cache::remember('leads_stats_' . $user->id, 3600, function () use ($user) {
            $query = $this->getLeadsQuery($user);

            return [
                'total' => (clone $query)->count(),
                'new' => (clone $query)->where('stage', 'new')->count(),
                'contacted' => (clone $query)->where('stage', 'contacted')->count(),
                'qualified' => (clone $query)->where('stage', 'qualified')->count(),
                'proposal' => (clone $query)->where('stage', 'proposal')->count(),
                'negotiation' => (clone $query)->where('stage', 'negotiation')->count(),
                'closed_won' => (clone $query)->where('stage', 'closed_won')->count(),
                'closed_lost' => (clone $query)->where('stage', 'closed_lost')->count(),
                'pipeline_value' => (clone $query)->whereNotIn('stage', ['closed_won', 'closed_lost'])->sum('value') ?? 0,
            ];
        });
    }

    public function getLeadsQuery(User $user)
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

