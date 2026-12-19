<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Comment extends Model
{
    use HasFactory;

    protected $fillable = [
        'report_id',
        'user_id',
        'content',
        'is_internal',
        'is_public',
        'submission_token',
    ];

    protected function casts(): array
    {
        return [
            'is_internal' => 'boolean',
            'is_public' => 'boolean',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopePublicOnly(Builder $query): Builder
    {
        return $query->where('is_internal', false)->where('is_public', true);
    }

    public function scopeInternalOnly(Builder $query): Builder
    {
        return $query->where('is_internal', true);
    }
}
