<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    protected $fillable = [
        'name',
        'industry',
        'website',
        'phone',
        'email',
        'address',
        'city',
        'state',
        'zip_code',
        'country',
        'employee_count',
        'annual_revenue',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'annual_revenue' => 'decimal:2',
        'employee_count' => 'integer',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function getLeadCountAttribute(): int
    {
        return $this->leads()->count();
    }

    public function getOpenLeadCountAttribute(): int
    {
        return $this->leads()
            ->whereNotIn('stage', ['closed_won', 'closed_lost'])
            ->count();
    }

    public function getTotalPipelineValueAttribute(): float
    {
        return (float)($this->leads()
            ->whereNotIn('stage', ['closed_won', 'closed_lost'])
            ->sum('value') ?? 0);
    }

    public function getTotalRevenueWonAttribute(): float
    {
        return (float)($this->leads()
            ->where('stage', 'closed_won')
            ->sum('value') ?? 0);
    }
}
