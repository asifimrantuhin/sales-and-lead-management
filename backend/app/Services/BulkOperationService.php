<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BulkOperationService
{
    /**
     * Bulk update leads stage
     */
    public function bulkUpdateStage(array $leadIds, string $newStage, User $user): array
    {
        $leads = Lead::whereIn('id', $leadIds)->get();

        if ($leads->isEmpty()) {
            return ['success' => false, 'message' => 'No leads found'];
        }

        $updated = 0;
        $errors = [];

        DB::transaction(function () use ($leads, $newStage, $user, &$updated, &$errors) {
            foreach ($leads as $lead) {
                try {
                    // Authorization check
                    if (!$this->canEditLead($user, $lead)) {
                        $errors[] = "Lead {$lead->id}: Unauthorized";
                        continue;
                    }

                    $oldStage = $lead->stage;
                    $lead->update(['stage' => $newStage]);

                    // Update timestamps based on stage
                    $this->updateStageTimestamps($lead, $newStage);

                    // Log activity
                    LeadActivity::create([
                        'lead_id' => $lead->id,
                        'user_id' => $user->id,
                        'type' => 'bulk_stage_change',
                        'description' => "Stage changed from {$oldStage} to {$newStage} (bulk operation)",
                        'metadata' => ['old_stage' => $oldStage, 'new_stage' => $newStage],
                    ]);

                    $updated++;
                } catch (\Exception $e) {
                    $errors[] = "Lead {$lead->id}: {$e->getMessage()}";
                }
            }
        });

        // Clear cache
        \Cache::forget('leads_stats_' . $user->id);

        return [
            'success' => true,
            'updated' => $updated,
            'errors' => $errors,
            'message' => "Successfully updated {$updated} lead(s)",
        ];
    }

    /**
     * Bulk update leads assignment
     */
    public function bulkUpdateAssignment(array $leadIds, int $newAssigneeId, User $user): array
    {
        $leads = Lead::whereIn('id', $leadIds)->get();
        $assignee = User::findOrFail($newAssigneeId);

        if ($leads->isEmpty()) {
            return ['success' => false, 'message' => 'No leads found'];
        }

        if (!$assignee->canManageLeads()) {
            return ['success' => false, 'message' => 'Invalid assignee'];
        }

        $updated = 0;
        $errors = [];

        DB::transaction(function () use ($leads, $assignee, $user, &$updated, &$errors) {
            foreach ($leads as $lead) {
                try {
                    if (!$this->canEditLead($user, $lead)) {
                        $errors[] = "Lead {$lead->id}: Unauthorized";
                        continue;
                    }

                    $oldAssignee = $lead->assigned_to;
                    $lead->update(['assigned_to' => $assignee->id]);

                    LeadActivity::create([
                        'lead_id' => $lead->id,
                        'user_id' => $user->id,
                        'type' => 'bulk_reassignment',
                        'description' => "Reassigned from user {$oldAssignee} to {$assignee->name} (bulk operation)",
                        'metadata' => ['old_assignee' => $oldAssignee, 'new_assignee' => $assignee->id],
                    ]);

                    $updated++;
                } catch (\Exception $e) {
                    $errors[] = "Lead {$lead->id}: {$e->getMessage()}";
                }
            }
        });

        \Cache::forget('leads_stats_' . $user->id);

        return [
            'success' => true,
            'updated' => $updated,
            'errors' => $errors,
            'message' => "Successfully reassigned {$updated} lead(s)",
        ];
    }

    /**
     * Bulk delete leads
     */
    public function bulkDelete(array $leadIds, User $user): array
    {
        $leads = Lead::whereIn('id', $leadIds)->get();

        if ($leads->isEmpty()) {
            return ['success' => false, 'message' => 'No leads found'];
        }

        if (!$user->isSuperAdmin() && !$user->isSalesManager()) {
            return ['success' => false, 'message' => 'Unauthorized'];
        }

        $deleted = 0;
        $errors = [];

        DB::transaction(function () use ($leads, &$deleted, &$errors) {
            foreach ($leads as $lead) {
                try {
                    $lead->delete();
                    $deleted++;
                } catch (\Exception $e) {
                    $errors[] = "Lead {$lead->id}: {$e->getMessage()}";
                }
            }
        });

        return [
            'success' => true,
            'deleted' => $deleted,
            'errors' => $errors,
            'message' => "Successfully deleted {$deleted} lead(s)",
        ];
    }

    /**
     * Bulk update probability
     */
    public function bulkUpdateProbability(array $leadIds, int $probability, User $user): array
    {
        if ($probability < 0 || $probability > 100) {
            return ['success' => false, 'message' => 'Probability must be between 0 and 100'];
        }

        $leads = Lead::whereIn('id', $leadIds)->get();

        if ($leads->isEmpty()) {
            return ['success' => false, 'message' => 'No leads found'];
        }

        $updated = 0;
        $errors = [];

        DB::transaction(function () use ($leads, $probability, $user, &$updated, &$errors) {
            foreach ($leads as $lead) {
                try {
                    if (!$this->canEditLead($user, $lead)) {
                        $errors[] = "Lead {$lead->id}: Unauthorized";
                        continue;
                    }

                    $oldProbability = $lead->probability;
                    $lead->update(['probability' => $probability]);

                    LeadActivity::create([
                        'lead_id' => $lead->id,
                        'user_id' => $user->id,
                        'type' => 'probability_update',
                        'description' => "Probability updated from {$oldProbability}% to {$probability}% (bulk operation)",
                        'metadata' => ['old_probability' => $oldProbability, 'new_probability' => $probability],
                    ]);

                    $updated++;
                } catch (\Exception $e) {
                    $errors[] = "Lead {$lead->id}: {$e->getMessage()}";
                }
            }
        });

        return [
            'success' => true,
            'updated' => $updated,
            'errors' => $errors,
            'message' => "Successfully updated {$updated} lead(s)",
        ];
    }

    /**
     * Bulk update value
     */
    public function bulkUpdateValue(array $leadIds, float $value, User $user): array
    {
        if ($value < 0) {
            return ['success' => false, 'message' => 'Value cannot be negative'];
        }

        $leads = Lead::whereIn('id', $leadIds)->get();

        if ($leads->isEmpty()) {
            return ['success' => false, 'message' => 'No leads found'];
        }

        $updated = 0;
        $errors = [];

        DB::transaction(function () use ($leads, $value, $user, &$updated, &$errors) {
            foreach ($leads as $lead) {
                try {
                    if (!$this->canEditLead($user, $lead)) {
                        $errors[] = "Lead {$lead->id}: Unauthorized";
                        continue;
                    }

                    $oldValue = $lead->value;
                    $lead->update(['value' => $value]);

                    $updated++;
                } catch (\Exception $e) {
                    $errors[] = "Lead {$lead->id}: {$e->getMessage()}";
                }
            }
        });

        return [
            'success' => true,
            'updated' => $updated,
            'errors' => $errors,
            'message' => "Successfully updated {$updated} lead(s)",
        ];
    }

    /**
     * Bulk export to CSV/Excel
     */
    public function bulkExport(array $leadIds, array $columns = null): array
    {
        $leads = Lead::whereIn('id', $leadIds)
            ->with(['assignedUser', 'creator', 'company'])
            ->get();

        if ($leads->isEmpty()) {
            return ['success' => false, 'message' => 'No leads found'];
        }

        if (!$columns) {
            $columns = [
                'id', 'first_name', 'last_name', 'company', 'email', 'phone',
                'source', 'stage', 'value', 'probability', 'assigned_to', 'created_at'
            ];
        }

        $data = $leads->map(function ($lead) use ($columns) {
            $row = [];
            foreach ($columns as $col) {
                if ($col === 'assigned_to') {
                    $row[$col] = $lead->assignedUser?->name ?? '';
                } elseif ($col === 'created_by') {
                    $row[$col] = $lead->creator?->name ?? '';
                } else {
                    $row[$col] = $lead->$col ?? '';
                }
            }
            return $row;
        });

        return [
            'success' => true,
            'data' => $data,
            'count' => count($data),
        ];
    }

    private function updateStageTimestamps(Lead $lead, string $stage): void
    {
        $timestamps = [
            'contacted' => 'contacted_at',
            'qualified' => 'qualified_at',
            'proposal' => 'proposal_sent_at',
            'closed_won' => 'closed_at',
            'closed_lost' => 'closed_at',
        ];

        if (isset($timestamps[$stage])) {
            $field = $timestamps[$stage];
            if (!$lead->$field) {
                $lead->update([$field => now()]);
            }
        }
    }

    private function canEditLead($user, Lead $lead): bool
    {
        if ($user->isSuperAdmin() || $user->isSalesManager()) {
            return true;
        }

        return $user->isSalesRepresentative() && $lead->assigned_to === $user->id;
    }
}
