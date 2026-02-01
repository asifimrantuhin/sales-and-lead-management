<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Communication extends Model
{
    protected $fillable = [
        'lead_id',
        'user_id',
        'type',
        'subject',
        'description',
        'contact_email',
        'contact_phone',
        'communication_date',
        'duration_minutes',
        'outcome',
        'notes',
        'follow_up_required',
        'follow_up_date',
        'file_path',
    ];

    protected $casts = [
        'communication_date' => 'datetime',
        'follow_up_date' => 'datetime',
        'follow_up_required' => 'boolean',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getTypeLabel(): string
    {
        return [
            'email' => 'Email',
            'call' => 'Call',
            'meeting' => 'Meeting',
            'note' => 'Note',
            'message' => 'Message',
            'other' => 'Other',
        ][$this->type] ?? $this->type;
    }
}
