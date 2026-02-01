<?php

namespace App\Services\Assignment;

use App\Models\Lead;
use App\Models\User;

interface AssignmentStrategyInterface
{
    public function getNextAssignee(User $contextUser): ?int;
}
