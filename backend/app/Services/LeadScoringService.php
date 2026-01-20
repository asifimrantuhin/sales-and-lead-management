<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\LeadScore;

class LeadScoringService
{
    /**
     * Score a lead based on multiple factors
     */
    public function scoreLead(Lead $lead): LeadScore
    {
        $engagementScore = $this->calculateEngagementScore($lead);
        $behavioralScore = $this->calculateBehavioralScore($lead);
        $demographicScore = $this->calculateDemographicScore($lead);

        $totalScore = $engagementScore + $behavioralScore + $demographicScore;
        $temperature = $this->determineTemperature($totalScore, $lead->stage);

        $details = [
            'engagement_breakdown' => $this->getEngagementBreakdown($lead),
            'behavioral_breakdown' => $this->getBehavioralBreakdown($lead),
            'demographic_breakdown' => $this->getDemographicBreakdown($lead),
        ];

        $score = LeadScore::updateOrCreate(
            ['lead_id' => $lead->id],
            [
                'total_score' => $totalScore,
                'engagement_score' => $engagementScore,
                'behavioral_score' => $behavioralScore,
                'demographic_score' => $demographicScore,
                'temperature' => $temperature,
                'scoring_details' => $details,
            ]
        );

        return $score;
    }

    /**
     * Calculate engagement score (0-40 points)
     * Based on activity, stage, and interactions
     */
    private function calculateEngagementScore(Lead $lead): int
    {
        $score = 0;

        // Activities count (max 15 points)
        $activityCount = $lead->activities()->count();
        $score += min(15, $activityCount * 2);

        // Stage progression (max 15 points)
        $stageScores = [
            'new' => 0,
            'contacted' => 5,
            'qualified' => 10,
            'proposal' => 15,
            'negotiation' => 15,
            'closed_won' => 15,
            'closed_lost' => 0,
        ];
        $score += $stageScores[$lead->stage] ?? 0;

        // Recent activity (max 10 points)
        if ($lead->updated_at && $lead->updated_at->greaterThan(now()->subDays(7))) {
            $score += 10;
        } elseif ($lead->updated_at && $lead->updated_at->greaterThan(now()->subDays(30))) {
            $score += 5;
        }

        return min(40, $score);
    }

    /**
     * Calculate behavioral score (0-35 points)
     * Based on lead attributes and qualifications
     */
    private function calculateBehavioralScore(Lead $lead): int
    {
        $score = 0;

        // Probability (max 15 points)
        $score += floor($lead->probability / 6.67);

        // Contact information completeness (max 10 points)
        $completeness = 0;
        if (!empty($lead->email)) $completeness += 3;
        if (!empty($lead->phone)) $completeness += 3;
        if (!empty($lead->notes)) $completeness += 2;
        if (!empty($lead->company_id)) $completeness += 2;
        $score += $completeness;

        // Deal value (max 10 points)
        if ($lead->value >= 100000) {
            $score += 10;
        } elseif ($lead->value >= 50000) {
            $score += 8;
        } elseif ($lead->value >= 10000) {
            $score += 5;
        } elseif ($lead->value > 0) {
            $score += 2;
        }

        return min(35, $score);
    }

    /**
     * Calculate demographic score (0-25 points)
     * Based on company and contact information
     */
    private function calculateDemographicScore(Lead $lead): int
    {
        $score = 0;

        // Has company association (max 10 points)
        if ($lead->company_id) {
            $score += 10;
            
            // Company size bonus
            if ($lead->company && $lead->company->employee_count) {
                if ($lead->company->employee_count >= 1000) {
                    $score += 5;
                } elseif ($lead->company->employee_count >= 100) {
                    $score += 3;
                }
            }
        }

        // Contact title quality (max 10 points - if available in future)
        // For now, we allocate based on other factors
        if (!empty($lead->company)) {
            $score += 5;
        }

        return min(25, $score);
    }

    /**
     * Determine lead temperature based on score and stage
     */
    private function determineTemperature(int $score, string $stage): string
    {
        if ($stage === 'closed_lost') {
            return 'cold';
        }

        if ($stage === 'closed_won') {
            return 'hot';
        }

        if ($score >= 75) {
            return 'hot';
        } elseif ($score >= 40) {
            return 'warm';
        } else {
            return 'cold';
        }
    }

    private function getEngagementBreakdown(Lead $lead): array
    {
        return [
            'activity_count' => $lead->activities()->count(),
            'stage' => $lead->stage,
            'last_updated' => $lead->updated_at->diffInDays(now()) . ' days ago',
        ];
    }

    private function getBehavioralBreakdown(Lead $lead): array
    {
        return [
            'probability' => $lead->probability . '%',
            'deal_value' => $lead->value ? '$' . number_format($lead->value, 2) : 'N/A',
            'contact_complete' => !empty($lead->email) && !empty($lead->phone),
        ];
    }

    private function getDemographicBreakdown(Lead $lead): array
    {
        return [
            'has_company' => (bool)$lead->company_id,
            'company_name' => $lead->company?->name ?? $lead->company,
            'company_size' => $lead->company?->employee_count ?? 'N/A',
        ];
    }

    /**
     * Score all leads
     */
    public function scoreAllLeads(): void
    {
        Lead::chunk(100, function ($leads) {
            foreach ($leads as $lead) {
                $this->scoreLeadBackground($lead);
            }
        });
    }

    /**
     * Score lead in background (called from queue/command)
     */
    public function scoreLeadBackground(Lead $lead): void
    {
        if (!$lead->exists) {
            return;
        }

        try {
            \DB::transaction(function () use ($lead) {
                $this->scoreLead($lead);
            });
        } catch (\Exception $e) {
            \Log::error('Failed to score lead ' . $lead->id . ': ' . $e->getMessage());
        }
    }
}
