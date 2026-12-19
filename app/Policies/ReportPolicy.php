<?php

namespace App\Policies;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\ReportImage;
use App\Models\SystemSetting;
use App\Models\User;

class ReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(?User $user, Report $report): bool
    {
        if (! $user) {
            return $report->isPubliclyVisible();
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($report->reporter_id === $user->id) {
            return true;
        }

        if ($user->isAgent() && $this->agentCanAccess($user, $report)) {
            return true;
        }

        return $report->isPubliclyVisible();
    }

    public function viewInternalNotes(User $user, Report $report): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isAgent()) {
            return $this->agentCanAccess($user, $report);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    public function update(User $user, Report $report): bool
    {
        return $report->reporter_id === $user->id && $report->status === ReportStatus::RECEIVED;
    }

    public function validateReport(User $user, Report $report): bool
    {
        return $user->isAdmin() && $report->status === ReportStatus::RECEIVED;
    }

    public function reject(User $user, Report $report): bool
    {
        return $user->isAdmin() && in_array($report->status, [
            ReportStatus::RECEIVED,
            ReportStatus::VALIDATED,
            ReportStatus::IN_PROGRESS,
        ], true);
    }

    public function assign(User $user, Report $report): bool
    {
        return $user->isAdmin() && in_array($report->status, ReportStatus::agentQueue(), true);
    }

    public function startProgress(User $user, Report $report): bool
    {
        if ($report->status !== ReportStatus::VALIDATED) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isAgent() && $this->agentCanAccess($user, $report);
    }

    public function resolve(User $user, Report $report): bool
    {
        if ($report->status !== ReportStatus::IN_PROGRESS) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isAgent() && $this->agentCanAccess($user, $report);
    }

    public function uploadResolutionImage(User $user, Report $report): bool
    {
        if (! in_array($report->status, [ReportStatus::VALIDATED, ReportStatus::IN_PROGRESS], true)) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isAgent() && $this->agentCanAccess($user, $report);
    }

    public function comment(User $user, Report $report): bool
    {
        if ($report->isPubliclyVisible()) {
            return true;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($report->reporter_id === $user->id) {
            return true;
        }

        return $user->isAgent() && in_array($report->status, ReportStatus::agentQueue(), true)
            && $this->agentCanAccess($user, $report);
    }

    public function postInternalNote(User $user, Report $report): bool
    {
        return $user->isAdmin() || ($user->isAgent()
            && in_array($report->status, ReportStatus::agentQueue(), true)
            && $this->agentCanAccess($user, $report));
    }

    public function viewImage(?User $user, ReportImage $image): bool
    {
        $report = $image->report;

        if (! $report) {
            return false;
        }

        return ($image->is_public && $report->isPubliclyVisible())
            || ($user?->is_active && ($user->isAdmin() || $report->reporter_id === $user->id
                || $this->agentCanAccess($user, $report)));
    }

    public function agentCanAccess(User $agent, Report $report): bool
    {
        if (! $agent->isAgent()) {
            return false;
        }

        if ($report->status === ReportStatus::RECEIVED) {
            return false;
        }

        if (in_array($report->status, ReportStatus::closed(), true)) {
            return $report->assigned_agent_id === $agent->id || $report->resolved_by_id === $agent->id;
        }

        if ($report->assigned_agent_id === $agent->id) {
            return true;
        }

        $allowDeptClaim = SystemSetting::isEnabled('allow_department_claim');

        return $allowDeptClaim
            && $report->assigned_agent_id === null
            && $agent->department_id !== null
            && $report->department_id === $agent->department_id;
    }
}
