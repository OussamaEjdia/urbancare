<?php

namespace App\Models;

use App\Enums\ReportImageType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'report_id',
        'user_id',
        'image_path',
        'original_name',
        'mime_type',
        'file_size',
        'image_type',
        'is_public',
    ];

    protected function casts(): array
    {
        return [
            'image_type' => ReportImageType::class,
            'file_size' => 'integer',
            'is_public' => 'boolean',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getUrlAttribute(): string
    {
        return route('reports.images.show', $this);
    }

    public function isInitial(): bool
    {
        return $this->image_type === ReportImageType::INITIAL;
    }

    public function isResolution(): bool
    {
        return $this->image_type === ReportImageType::RESOLUTION;
    }
}
