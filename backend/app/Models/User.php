<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'manager_id',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isSalesManager(): bool
    {
        return $this->role === 'sales_manager';
    }

    public function isSalesRepresentative(): bool
    {
        return $this->role === 'sales_representative';
    }

    public function isViewer(): bool
    {
        return $this->role === 'viewer';
    }

    public function canManageLeads(): bool
    {
        return in_array($this->role, ['super_admin', 'sales_manager', 'sales_representative']);
    }

    public function assignedLeads()
    {
        return $this->hasMany(\App\Models\Lead::class, 'assigned_to');
    }

    public function createdLeads()
    {
        return $this->hasMany(\App\Models\Lead::class, 'created_by');
    }

    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function teamMembers()
    {
        return $this->hasMany(User::class, 'manager_id');
    }

    public function notifications()
    {
        return $this->hasMany(\App\Models\Notification::class);
    }
}
