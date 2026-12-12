<?php

namespace App\Listeners;

use App\Events\ReportAssigned;
use App\Events\ReportCreated;
use App\Events\ReportStatusChanged;
use App\Services\ReportNotificationService;
use Illuminate\Events\Dispatcher;

class SendReportNotificationListener
{
    public function __construct(
        private readonly ReportNotificationService $notificationService,
    ) {
    }

    public function onReportCreated(ReportCreated $event): void
    {
        $this->notificationService->notifyReceived($event->report);
    }

    public function onReportStatusChanged(ReportStatusChanged $event): void
    {
        $this->notificationService->notifyStatusTransition(
            $event->report,
            $event->fromStatus,
            $event->toStatus
        );
    }

    public function onReportAssigned(ReportAssigned $event): void
    {
        $this->notificationService->notifyAssigned($event->report);
    }

    public function subscribe(Dispatcher $events): array
    {
        return [
            ReportCreated::class => 'onReportCreated',
            ReportStatusChanged::class => 'onReportStatusChanged',
            ReportAssigned::class => 'onReportAssigned',
        ];
    }
}
