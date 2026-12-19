<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentRating extends Model
{
    public const CRITERIA = [
        'service_quality' => 'Qualité du service',
        'communication' => 'Communication',
        'response_time' => 'Délai de réponse',
        'professionalism' => 'Professionnalisme',
        'satisfaction' => 'Satisfaction globale',
    ];

    protected $fillable = [
        'citizen_id', 'agent_id', 'report_id', 'service_quality', 'communication',
        'response_time', 'professionalism', 'satisfaction', 'overall_rating',
        'comment', 'review_hidden_at', 'moderated_by', 'moderation_reason',
    ];

    protected function casts(): array
    {
        return ['overall_rating' => 'decimal:2', 'review_hidden_at' => 'datetime'];
    }

    public function citizen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'citizen_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }
}
