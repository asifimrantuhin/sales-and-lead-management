<?php

namespace App\Services\Assignment;

use App\Models\Lead;
use App\Models\User;

class SkillsBasedStrategy implements AssignmentStrategyInterface
{
    private array $repSkills = [];

    public function __construct()
    {
        // In a real app, this would come from a database table
        // For now, we use a simple mapping
        $this->initializeSkills();
    }

    public function getNextAssignee(User $contextUser): ?int
    {
        // This would be used if we have info about lead requirements
        // For now, fall back to workload balancing
        $strategy = new WorkloadBalancingStrategy();
        return $strategy->getNextAssignee($contextUser);
    }

    private function initializeSkills(): void
    {
        // Example: $this->repSkills[rep_id] = ['enterprise', 'tech', 'healthcare'];
        // This would come from a skills table in production
    }

    public function assignBasedOnSkills(Lead $lead, User $contextUser): ?int
    {
        // Extract required skills from lead (could be stored in metadata)
        $requiredSkills = $this->extractRequiredSkills($lead);

        if (empty($requiredSkills)) {
            // Fall back to workload balancing if no skills match
            $strategy = new WorkloadBalancingStrategy();
            return $strategy->getNextAssignee($contextUser);
        }

        $reps = User::where('role', 'sales_representative')
            ->where('is_active', true)
            ->get();

        if ($reps->isEmpty()) {
            return $contextUser->isSalesManager() ? $contextUser->id : null;
        }

        // Find rep with matching skills and lowest workload
        $scoredReps = $reps->map(function ($rep) use ($requiredSkills) {
            $matchingSkills = count(array_intersect(
                $this->repSkills[$rep->id] ?? [],
                $requiredSkills
            ));

            $openLeads = Lead::where('assigned_to', $rep->id)
                ->whereNotIn('stage', ['closed_won', 'closed_lost'])
                ->count();

            return [
                'rep_id' => $rep->id,
                'matching_skills' => $matchingSkills,
                'open_leads' => $openLeads,
                'score' => $matchingSkills * 100 - $openLeads, // Skills prioritized over workload
            ];
        })->sortByDesc('score');

        return $scoredReps->first()['rep_id'] ?? null;
    }

    private function extractRequiredSkills(Lead $lead): array
    {
        // Example: Extract from lead industry, company size, etc.
        $skills = [];

        if ($lead->company && $lead->company->employee_count > 500) {
            $skills[] = 'enterprise';
        }

        if ($lead->company && in_array($lead->company->industry, ['Technology', 'SaaS'])) {
            $skills[] = 'tech';
        }

        return $skills;
    }
}
