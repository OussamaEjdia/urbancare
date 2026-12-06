<?php

namespace App\Events;

use App\Enums\ReportStatus;
use App\Models\Report;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ReportStatusChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Report $report,
        public readonly ?ReportStatus $fromStatus,
        public readonly ReportStatus $toStatus,
        public readonly ?string $note = null,
    ) {
    }
}
