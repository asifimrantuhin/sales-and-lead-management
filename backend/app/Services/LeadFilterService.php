<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class LeadFilterService
{
    public function applyFilters(Builder $query, array $filters, User $user): Builder
    {
        // Apply role-based visibility filters
        $query = $this->applyRoleFilters($query, $user);

        // Search by text (name, company, email, phone)
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('company', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Filter by stages
        if (!empty($filters['stages'])) {
            $stages = is_array($filters['stages']) ? $filters['stages'] : explode(',', $filters['stages']);
            $query->whereIn('stage', $stages);
        }

        // Filter by single stage
        if (!empty($filters['stage'])) {
            $query->where('stage', $filters['stage']);
        }

        // Filter by source
        if (!empty($filters['sources'])) {
            $sources = is_array($filters['sources']) ? $filters['sources'] : explode(',', $filters['sources']);
            $query->whereIn('source', $sources);
        }

        // Filter by single source
        if (!empty($filters['source'])) {
            $query->where('source', $filters['source']);
        }

        // Filter by value range
        if (!empty($filters['value_min'])) {
            $query->where('value', '>=', (float)$filters['value_min']);
        }

        if (!empty($filters['value_max'])) {
            $query->where('value', '<=', (float)$filters['value_max']);
        }

        // Filter by probability range
        if (!empty($filters['probability_min'])) {
            $query->where('probability', '>=', (int)$filters['probability_min']);
        }

        if (!empty($filters['probability_max'])) {
            $query->where('probability', '<=', (int)$filters['probability_max']);
        }

        // Filter by assigned user
        if (!empty($filters['assigned_to'])) {
            $query->where('assigned_to', (int)$filters['assigned_to']);
        }

        // Filter by created user
        if (!empty($filters['created_by'])) {
            $query->where('created_by', (int)$filters['created_by']);
        }

        // Filter by date range (created)
        if (!empty($filters['created_from'])) {
            $query->where('created_at', '>=', $filters['created_from']);
        }

        if (!empty($filters['created_to'])) {
            $query->where('created_at', '<=', $filters['created_to']);
        }

        // Filter by date range (contacted)
        if (!empty($filters['contacted_from'])) {
            $query->where('contacted_at', '>=', $filters['contacted_from']);
        }

        if (!empty($filters['contacted_to'])) {
            $query->where('contacted_at', '<=', $filters['contacted_to']);
        }

        // Filter by date range (closed)
        if (!empty($filters['closed_from'])) {
            $query->where('closed_at', '>=', $filters['closed_from']);
        }

        if (!empty($filters['closed_to'])) {
            $query->where('closed_at', '<=', $filters['closed_to']);
        }

        // Filter by open/closed status
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'open') {
                $query->whereNotIn('stage', ['closed_won', 'closed_lost']);
            } elseif ($filters['status'] === 'closed') {
                $query->whereIn('stage', ['closed_won', 'closed_lost']);
            } elseif ($filters['status'] === 'won') {
                $query->where('stage', 'closed_won');
            } elseif ($filters['status'] === 'lost') {
                $query->where('stage', 'closed_lost');
            }
        }

        // Sort
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortOrder = $filters['sort_order'] ?? 'desc';
        
        if (in_array($sortBy, ['created_at', 'updated_at', 'value', 'probability', 'stage', 'first_name'])) {
            $query->orderBy($sortBy, in_array($sortOrder, ['asc', 'desc']) ? $sortOrder : 'desc');
        }

        return $query;
    }

    private function applyRoleFilters(Builder $query, User $user): Builder
    {
        if ($user->isSalesRepresentative()) {
            $query->where('assigned_to', $user->id);
        } elseif ($user->isSalesManager()) {
            $teamIds = $user->teamMembers()->pluck('id')->push($user->id);
            $query->whereIn('assigned_to', $teamIds);
        }
        // Super Admin and Viewer see all leads

        return $query;
    }

    public function getAvailableSources(User $user): array
    {
        $query = Lead::query();
        $query = $this->applyRoleFilters($query, $user);

        return $query->distinct()
            ->whereNotNull('source')
            ->pluck('source')
            ->toArray();
    }

    public function getAvailableStages(): array
    {
        return ['new', 'contacted', 'qualified', 'proposal', 'negotiation', 'closed_won', 'closed_lost'];
    }
}
