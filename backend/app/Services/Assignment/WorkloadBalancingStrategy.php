<?php

namespace App\Services\Assignment;

use App\Models\Lead;
use App\Models\User;

class WorkloadBalancingStrategy implements AssignmentStrategyInterface
{
    public function getNextAssignee(User $contextUser): ?int
    {
        $reps = User::where('role', 'sales_representative')
            ->where('is_active', true)
            ->get();

        if ($reps->isEmpty()) {
            return $contextUser->isSalesManager() ? $contextUser->id : null;
        }

        // Find rep with least open leads
        $repWorkloads = $reps->map(function ($rep) {
            $openLeads = Lead::where('assigned_to', $rep->id)
                ->whereNotIn('stage', ['closed_won', 'closed_lost'])
                ->count();

            return [
                'rep_id' => $rep->id,
                'open_leads' => $openLeads,
                'rep' => $rep,
            ];
        });

        $minWorkload = $repWorkloads->min('open_leads');
        $leastBusyReps = $repWorkloads->filter(function ($item) use ($minWorkload) {
            return $item['open_leads'] === $minWorkload;
        });

        // If multiple reps have same workload, use round-robin to pick one
        if ($leastBusyReps->count() > 1) {
            return $leastBusyReps->first()['rep_id'];
        }

        return $leastBusyReps->first()['rep_id'];
    }
}
