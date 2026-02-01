<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\User;
use App\Services\Assignment\AssignmentStrategyInterface;
use App\Services\Assignment\GeographicStrategy;
use App\Services\Assignment\RoundRobinStrategy;
use App\Services\Assignment\SkillsBasedStrategy;
use App\Services\Assignment\WorkloadBalancingStrategy;

class AssignmentService
{
    private AssignmentStrategyInterface $strategy;

    public function __construct(string $strategy = 'round_robin')
    {
        $this->setStrategy($strategy);
    }

    public function setStrategy(string $strategyName): void
    {
        $this->strategy = match($strategyName) {
            'round_robin' => new RoundRobinStrategy(),
            'workload_balancing' => new WorkloadBalancingStrategy(),
            'skills_based' => new SkillsBasedStrategy(),
            'geographic' => new GeographicStrategy(),
            default => new RoundRobinStrategy(),
        };
    }

    public function assignLead(Lead $lead, User $contextUser, array $options = []): ?int
    {
        $strategy = $options['strategy'] ?? 'workload_balancing';

        return match($strategy) {
            'round_robin' => (new RoundRobinStrategy())->getNextAssignee($contextUser),
            'workload_balancing' => (new WorkloadBalancingStrategy())->getNextAssignee($contextUser),
            'skills_based' => (new SkillsBasedStrategy())->assignBasedOnSkills($lead, $contextUser),
            'geographic' => (new GeographicStrategy())->assignByTerritory(
                $lead,
                $options['territory'] ?? '',
                $contextUser
            ),
            default => (new WorkloadBalancingStrategy())->getNextAssignee($contextUser),
        };
    }

    public function getNextAssignee(User $contextUser): ?int
    {
        return $this->strategy->getNextAssignee($contextUser);
    }

    public function getAvailableStrategies(): array
    {
        return [
            'round_robin' => 'Round Robin (sequential)',
            'workload_balancing' => 'Workload Balancing (least busy)',
            'skills_based' => 'Skills Based (matching skills)',
            'geographic' => 'Geographic Territory (by location)',
        ];
    }
}
