<?php

namespace App\Events;

use App\Models\Report;
use App\Models\ReportAssignment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ReportAssigned
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Report $report,
        public readonly ReportAssignment $assignment,
    ) {
    }
}
