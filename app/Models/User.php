<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'department_id',
        'city_id',
        'address',
        'locale',
        'is_active',
        'profile_photo_path',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'password_change_required' => 'boolean',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::ADMIN;
    }

    public function isAgent(): bool
    {
        return $this->role === UserRole::AGENT;
    }

    public function isDeclarant(): bool
    {
        return $this->role === UserRole::DECLARANT;
    }

    public function publicCommentName(): string
    {
        if (! $this->isDeclarant()) {
            return $this->name;
        }

        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $initial = isset($parts[1]) ? ' '.mb_strtoupper(mb_substr($parts[1], 0, 1)).'.' : '';

        return ($parts[0] ?? 'Citoyen').$initial;
    }

    public function hasRole(UserRole|string ...$roles): bool
    {
        $roleValue = $this->role?->value ?? (string) $this->role;

        foreach ($roles as $role) {
            $expected = $role instanceof UserRole ? $role->value : $role;
            if ($roleValue === $expected) {
                return true;
            }
        }

        return false;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeAgents(Builder $query): Builder
    {
        return $query->where('role', UserRole::AGENT->value);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    public function assignedReports(): HasMany
    {
        return $this->hasMany(Report::class, 'assigned_agent_id');
    }

    public function receivedRatings(): HasMany
    {
        return $this->hasMany(AgentRating::class, 'agent_id');
    }

    public function submittedRatings(): HasMany
    {
        return $this->hasMany(AgentRating::class, 'citizen_id');
    }

    public function resolvedReports(): HasMany
    {
        return $this->hasMany(Report::class, 'resolved_by_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function uploadedImages(): HasMany
    {
        return $this->hasMany(ReportImage::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ReportStatusHistory::class, 'changed_by');
    }

    public function assignmentsReceived(): HasMany
    {
        return $this->hasMany(ReportAssignment::class, 'agent_id');
    }

    public function assignmentsMade(): HasMany
    {
        return $this->hasMany(ReportAssignment::class, 'assigned_by');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}
