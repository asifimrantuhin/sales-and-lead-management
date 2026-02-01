<?php

namespace App\Services\Assignment;

use App\Models\Lead;
use App\Models\User;

class RoundRobinStrategy implements AssignmentStrategyInterface
{
    public function getNextAssignee(User $contextUser): ?int
    {
        $reps = User::where('role', 'sales_representative')
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        if ($reps->isEmpty()) {
            return $contextUser->isSalesManager() ? $contextUser->id : null;
        }

        $lastAssigned = Lead::whereNotNull('assigned_to')
            ->orderBy('id', 'desc')
            ->value('assigned_to');

        $lastIndex = $reps->search(function ($rep) use ($lastAssigned) {
            return $rep->id === $lastAssigned;
        });

        $nextIndex = $lastIndex !== false ? ($lastIndex + 1) % $reps->count() : 0;

        return $reps[$nextIndex]->id;
    }
}
