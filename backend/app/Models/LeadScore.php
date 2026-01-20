<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadScore extends Model
{
    protected $fillable = [
        'lead_id',
        'total_score',
        'engagement_score',
        'behavioral_score',
        'demographic_score',
        'temperature',
        'scoring_details',
    ];

    protected $casts = [
        'scoring_details' => 'json',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }
}
