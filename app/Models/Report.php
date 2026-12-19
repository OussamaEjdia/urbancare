<?php

namespace App\Models;

use App\Enums\ReportImageType;
use App\Enums\ReportPriority;
use App\Enums\ReportStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Report extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference',
        'reporter_id',
        'category_id',
        'neighborhood_id',
        'department_id',
        'assigned_agent_id',
        'resolved_by_id',
        'title',
        'description',
        'address',
        'latitude',
        'longitude',
        'priority',
        'status',
        'rejection_reason',
        'resolution_note',
        'validated_at',
        'started_at',
        'resolved_at',
        'rejected_at',
        'resolution_notified_at',
        'is_demo',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'status' => ReportStatus::class,
            'priority' => ReportPriority::class,
            'validated_at' => 'datetime',
            'started_at' => 'datetime',
            'resolved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'resolution_notified_at' => 'datetime',
            'is_demo' => 'boolean',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function neighborhood(): BelongsTo
    {
        return $this->belongsTo(Neighborhood::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function assignedAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_agent_id');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ReportImage::class)->orderBy('created_at');
    }

    public function initialImages(): HasMany
    {
        return $this->hasMany(ReportImage::class)
            ->where('image_type', ReportImageType::INITIAL->value)
            ->orderBy('created_at');
    }

    public function resolutionImages(): HasMany
    {
        return $this->hasMany(ReportImage::class)
            ->where('image_type', ReportImageType::RESOLUTION->value)
            ->orderBy('created_at');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->orderBy('created_at');
    }

    public function publicComments(): HasMany
    {
        return $this->hasMany(Comment::class)
            ->where('is_internal', false)
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function internalComments(): HasMany
    {
        return $this->hasMany(Comment::class)
            ->where('is_internal', true)
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ReportStatusHistory::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ReportAssignment::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function currentAssignment(): HasOne
    {
        return $this->hasOne(ReportAssignment::class)->where('is_current', true)->latestOfMany();
    }

    public function scopePublicVisible(Builder $query): Builder
    {
        return $query->whereIn('status', array_map(
            fn (ReportStatus $status) => $status->value,
            ReportStatus::publicVisible()
        ));
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when(! empty($filters['search']), function (Builder $q) use ($filters) {
                $term = '%'.trim((string) $filters['search']).'%';
                $q->where(function (Builder $sub) use ($term) {
                    $sub->where('title', 'like', $term)
                        ->orWhere('reference', 'like', $term)
                        ->orWhere('address', 'like', $term)
                        ->orWhere('description', 'like', $term);
                });
            })
            ->when(! empty($filters['status']), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['priority']), fn (Builder $q) => $q->where('priority', $filters['priority']))
            ->when(! empty($filters['category_id']), fn (Builder $q) => $q->where('category_id', (int) $filters['category_id']))
            ->when(! empty($filters['neighborhood_id']), fn (Builder $q) => $q->where('neighborhood_id', (int) $filters['neighborhood_id']))
            ->when(! empty($filters['city_id']), function (Builder $q) use ($filters) {
                $cityId = (int) $filters['city_id'];
                $q->whereHas('neighborhood', fn (Builder $nq) => $nq->where('city_id', $cityId));
            })
            ->when(! empty($filters['department_id']), fn (Builder $q) => $q->where('department_id', (int) $filters['department_id']))
            ->when(! empty($filters['assigned_agent_id']), fn (Builder $q) => $q->where('assigned_agent_id', (int) $filters['assigned_agent_id']))
            ->when(! empty($filters['date_from']), fn (Builder $q) => $q->whereDate('created_at', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn (Builder $q) => $q->whereDate('created_at', '<=', $filters['date_to']));
    }

    public function isPubliclyVisible(): bool
    {
        return in_array($this->status, ReportStatus::publicVisible(), true);
    }

    public function publicReporterAlias(): string
    {
        $name = trim((string) ($this->reporter?->name ?? ''));
        if ($name === '') {
            return 'Citoyen UrbanCare';
        }

        $parts = preg_split('/\s+/', $name) ?: [];
        $first = $parts[0] ?? 'Citoyen';
        $lastInitial = isset($parts[1]) ? mb_strtoupper(mb_substr($parts[1], 0, 1)).'.' : '';

        return trim($first.' '.$lastInitial);
    }
}
