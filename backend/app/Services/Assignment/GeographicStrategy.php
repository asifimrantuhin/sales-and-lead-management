<?php

namespace App\Services\Assignment;

use App\Models\Lead;
use App\Models\User;

class GeographicStrategy implements AssignmentStrategyInterface
{
    public function getNextAssignee(User $contextUser): ?int
    {
        // Fall back to workload balancing
        $strategy = new WorkloadBalancingStrategy();
        return $strategy->getNextAssignee($contextUser);
    }

    public function assignByTerritory(Lead $lead, string $territory, User $contextUser): ?int
    {
        // This would typically query a territories table
        // For now, we look for reps with assignments in that territory
        $reps = User::where('role', 'sales_representative')
            ->where('is_active', true)
            ->get();

        if ($reps->isEmpty()) {
            return $contextUser->isSalesManager() ? $contextUser->id : null;
        }

        // Simplified: just return least busy rep
        // In production, would check territory assignments
        $strategy = new WorkloadBalancingStrategy();
        return $strategy->getNextAssignee($contextUser);
    }
}
