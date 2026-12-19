<?php

namespace App\Services;

use App\Enums\ReportImageType;
use App\Enums\ReportPriority;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Events\ReportAssigned;
use App\Events\ReportCreated;
use App\Events\ReportStatusChanged;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Report;
use App\Models\ReportAssignment;
use App\Models\ReportStatusHistory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReportWorkflowService
{
    public function __construct(
        private readonly ReportStorageService $storageService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $images
     */
    public function createReport(User $reporter, array $data, array $images = []): Report
    {
        return DB::transaction(function () use ($reporter, $data, $images): Report {
            $category = Category::query()->findOrFail($data['category_id']);

            $report = Report::query()->create([
                'reference' => $this->storageService->generateUniqueReference(),
                'reporter_id' => $reporter->id,
                'category_id' => $category->id,
                'neighborhood_id' => $data['neighborhood_id'],
                'department_id' => $category->default_department_id,
                'title' => $data['title'],
                'description' => $data['description'],
                'address' => $data['address'],
                'latitude' => round((float) $data['latitude'], 7),
                'longitude' => round((float) $data['longitude'], 7),
                'priority' => $data['priority'] ?? ReportPriority::NORMAL->value,
                'status' => ReportStatus::RECEIVED->value,
                'is_demo' => false,
            ]);

            if ($images !== []) {
                $this->storageService->storeImages($report, $reporter, $images, ReportImageType::INITIAL);
            }

            ReportStatusHistory::query()->create([
                'report_id' => $report->id,
                'changed_by' => $reporter->id,
                'from_status' => null,
                'to_status' => ReportStatus::RECEIVED->value,
                'comment' => 'Signalement créé par le déclarant.',
            ]);

            AuditLog::record('report.created', $report, [
                'reference' => $report->reference,
                'category_id' => $report->category_id,
                'neighborhood_id' => $report->neighborhood_id,
            ], $reporter);

            DB::afterCommit(function () use ($report): void {
                event(new ReportCreated($report->fresh(['reporter', 'category', 'neighborhood.city'])));
            });

            return $report->fresh(['category', 'neighborhood.city', 'images', 'statusHistories']);
        });
    }

    public function validateReport(
        Report $report,
        User $admin,
        ?int $departmentId = null,
        ?int $agentId = null,
        ?string $note = null
    ): Report {
        return DB::transaction(function () use ($report, $admin, $departmentId, $agentId, $note): Report {
            $locked = Report::query()->lockForUpdate()->findOrFail($report->id);
            $previousStatus = $locked->status;

            if (! $previousStatus->canTransitionTo(ReportStatus::VALIDATED)) {
                throw ValidationException::withMessages([
                    'status' => 'Ce signalement ne peut pas être validé depuis le statut actuel : '.$previousStatus->label().'.',
                ]);
            }

            $locked->update([
                'status' => ReportStatus::VALIDATED->value,
                'validated_at' => now(),
                'department_id' => $departmentId ?? $locked->department_id,
            ]);

            ReportStatusHistory::query()->create([
                'report_id' => $locked->id,
                'changed_by' => $admin->id,
                'from_status' => $previousStatus->value,
                'to_status' => ReportStatus::VALIDATED->value,
                'comment' => $note ?: 'Signalement validé par l’administration.',
            ]);

            AuditLog::record('report.validated', $locked, [
                'from' => $previousStatus->value,
                'to' => ReportStatus::VALIDATED->value,
            ], $admin);

            if ($departmentId !== null || $agentId !== null) {
                $this->performAssignment($locked, $admin, $departmentId ?? $locked->department_id, $agentId, $note);
            }

            DB::afterCommit(function () use ($locked, $previousStatus, $note): void {
                event(new ReportStatusChanged(
                    $locked->fresh(['reporter', 'category', 'department', 'neighborhood.city']),
                    $previousStatus,
                    ReportStatus::VALIDATED,
                    $note
                ));
            });

            return $locked->fresh();
        });
    }

    public function rejectReport(Report $report, User $admin, string $reason): Report
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'rejection_reason' => 'Un motif de rejet est obligatoire pour rejeter un signalement.',
            ]);
        }

        return DB::transaction(function () use ($report, $admin, $cleanReason): Report {
            $locked = Report::query()->lockForUpdate()->findOrFail($report->id);
            $previousStatus = $locked->status;

            if (! $previousStatus->canTransitionTo(ReportStatus::REJECTED)) {
                throw ValidationException::withMessages([
                    'status' => 'Impossible de rejeter un signalement au statut : '.$previousStatus->label().'.',
                ]);
            }

            $locked->update([
                'status' => ReportStatus::REJECTED->value,
                'rejection_reason' => $cleanReason,
                'rejected_at' => now(),
            ]);

            ReportStatusHistory::query()->create([
                'report_id' => $locked->id,
                'changed_by' => $admin->id,
                'from_status' => $previousStatus->value,
                'to_status' => ReportStatus::REJECTED->value,
                'comment' => $cleanReason,
            ]);

            AuditLog::record('report.rejected', $locked, [
                'from' => $previousStatus->value,
                'reason' => $cleanReason,
            ], $admin);

            DB::afterCommit(function () use ($locked, $previousStatus, $cleanReason): void {
                event(new ReportStatusChanged(
                    $locked->fresh(['reporter', 'category', 'department', 'neighborhood.city']),
                    $previousStatus,
                    ReportStatus::REJECTED,
                    $cleanReason
                ));
            });

            return $locked->fresh();
        });
    }

    public function assignReport(
        Report $report,
        User $admin,
        ?int $departmentId,
        ?int $agentId,
        ?string $note = null
    ): Report {
        return DB::transaction(function () use ($report, $admin, $departmentId, $agentId, $note): Report {
            $locked = Report::query()->lockForUpdate()->findOrFail($report->id);

            if (in_array($locked->status, [ReportStatus::RESOLVED, ReportStatus::REJECTED], true)) {
                throw ValidationException::withMessages([
                    'assignment' => 'Un signalement clôturé ne peut plus être réaffecté.',
                ]);
            }

            $assignment = $this->performAssignment($locked, $admin, $departmentId, $agentId, $note);

            DB::afterCommit(function () use ($locked, $assignment): void {
                event(new ReportAssigned(
                    $locked->fresh(['reporter', 'category', 'department', 'assignedAgent']),
                    $assignment
                ));
            });

            return $locked->fresh();
        });
    }

    public function startProgress(Report $report, User $actor, ?string $comment = null): Report
    {
        return DB::transaction(function () use ($report, $actor, $comment): Report {
            $locked = Report::query()->lockForUpdate()->findOrFail($report->id);
            $previousStatus = $locked->status;

            if (! $previousStatus->canTransitionTo(ReportStatus::IN_PROGRESS)) {
                throw ValidationException::withMessages([
                    'status' => 'Le passage en cours nécessite un signalement validé.',
                ]);
            }

            // If a department agent claims an unassigned department report, record the assignment history
            if ($actor->isAgent() && $locked->assigned_agent_id === null) {
                $this->performAssignment(
                    $locked,
                    $actor,
                    $locked->department_id ?? $actor->department_id,
                    $actor->id,
                    'Prise en charge directe par l’agent du service.'
                );
            }

            $locked->update([
                'status' => ReportStatus::IN_PROGRESS->value,
                'started_at' => $locked->started_at ?? now(),
            ]);

            ReportStatusHistory::query()->create([
                'report_id' => $locked->id,
                'changed_by' => $actor->id,
                'from_status' => $previousStatus->value,
                'to_status' => ReportStatus::IN_PROGRESS->value,
                'comment' => $comment ?: 'Intervention démarrée par le service technique.',
            ]);

            AuditLog::record('report.started', $locked, [
                'from' => $previousStatus->value,
                'agent_id' => $locked->assigned_agent_id,
            ], $actor);

            DB::afterCommit(function () use ($locked, $previousStatus, $comment): void {
                event(new ReportStatusChanged(
                    $locked->fresh(['reporter', 'category', 'department', 'neighborhood.city']),
                    $previousStatus,
                    ReportStatus::IN_PROGRESS,
                    $comment
                ));
            });

            return $locked->fresh();
        });
    }

    /**
     * @param  list<UploadedFile>  $resolutionFiles
     */
    public function resolveReport(
        Report $report,
        User $actor,
        array $resolutionFiles = [],
        ?string $resolutionNote = null,
        bool $confirmed = false
    ): Report {
        if (! $confirmed) {
            throw ValidationException::withMessages([
                'resolution_confirmed' => 'Veuillez confirmer explicitement la résolution effective du problème.',
            ]);
        }

        return DB::transaction(function () use ($report, $actor, $resolutionFiles, $resolutionNote): Report {
            $locked = Report::query()->lockForUpdate()->findOrFail($report->id);
            $previousStatus = $locked->status;

            if (! $previousStatus->canTransitionTo(ReportStatus::RESOLVED)) {
                throw ValidationException::withMessages([
                    'status' => 'Seul un signalement « En cours » peut être marqué comme résolu.',
                ]);
            }

            if ($resolutionFiles !== []) {
                $this->storageService->storeImages($locked, $actor, $resolutionFiles, ReportImageType::RESOLUTION);
            }

            $resolutionImageCount = $locked->resolutionImages()->count();
            if ($resolutionImageCount < 1) {
                throw ValidationException::withMessages([
                    'resolution_images' => 'Au moins une photo de résolution après réparation est obligatoire avant la clôture.',
                ]);
            }

            $alreadyNotified = $locked->resolution_notified_at !== null;

            $locked->update([
                'status' => ReportStatus::RESOLVED->value,
                'resolved_by_id' => $actor->id,
                'resolved_at' => now(),
                'resolution_note' => $resolutionNote ? trim($resolutionNote) : $locked->resolution_note,
                'resolution_notified_at' => $locked->resolution_notified_at ?? now(),
            ]);

            ReportStatusHistory::query()->create([
                'report_id' => $locked->id,
                'changed_by' => $actor->id,
                'from_status' => $previousStatus->value,
                'to_status' => ReportStatus::RESOLVED->value,
                'comment' => $resolutionNote ? trim($resolutionNote) : 'Problème réparé et clôturé avec preuve photographique.',
            ]);

            AuditLog::record('report.resolved', $locked, [
                'from' => $previousStatus->value,
                'resolved_by' => $actor->id,
                'resolution_images_count' => $resolutionImageCount,
            ], $actor);

            if (! $alreadyNotified) {
                DB::afterCommit(function () use ($locked, $previousStatus, $resolutionNote): void {
                    event(new ReportStatusChanged(
                        $locked->fresh(['reporter', 'category', 'department', 'neighborhood.city']),
                        $previousStatus,
                        ReportStatus::RESOLVED,
                        $resolutionNote
                    ));
                });
            }

            return $locked->fresh();
        });
    }

    public function addComment(Report $report, User $author, string $content, bool $isInternal = false, ?string $submissionToken = null): Comment
    {
        $canInternal = $author->isAdmin() || ($author->isAgent() && $author->can('postInternalNote', $report));
        if ($isInternal && ! $canInternal) {
            abort(403, 'Vous n’êtes pas autorisé à publier une note interne.');
        }

        $attributes = [
            'report_id' => $report->id,
            'user_id' => $author->id,
            'content' => trim($content),
            'is_internal' => $isInternal && $canInternal,
        ];

        if ($submissionToken !== null) {
            return Comment::query()->firstOrCreate([
                'report_id' => $report->id,
                'user_id' => $author->id,
                'submission_token' => $submissionToken,
            ], $attributes);
        }

        return Comment::query()->create($attributes);
    }

    private function performAssignment(
        Report $report,
        User $actor,
        ?int $departmentId,
        ?int $agentId,
        ?string $note = null
    ): ReportAssignment {
        $resolvedDepartmentId = $departmentId;

        if ($agentId !== null) {
            $agent = User::query()->findOrFail($agentId);
            if ($agent->role !== UserRole::AGENT || ! $agent->is_active) {
                throw ValidationException::withMessages([
                    'assigned_agent_id' => 'L’utilisateur sélectionné doit être un agent municipal actif.',
                ]);
            }

            if ($resolvedDepartmentId === null) {
                $resolvedDepartmentId = $agent->department_id;
            } elseif ($agent->department_id !== null && $agent->department_id !== $resolvedDepartmentId) {
                throw ValidationException::withMessages([
                    'assigned_agent_id' => 'Cet agent n’appartient pas au service municipal sélectionné.',
                ]);
            }
        }

        if ($resolvedDepartmentId === null && $agentId === null) {
            throw ValidationException::withMessages([
                'department_id' => 'Veuillez sélectionner au moins un service municipal ou un agent.',
            ]);
        }

        ReportAssignment::query()
            ->where('report_id', $report->id)
            ->where('is_current', true)
            ->update(['is_current' => false]);

        $assignment = ReportAssignment::query()->create([
            'report_id' => $report->id,
            'department_id' => $resolvedDepartmentId,
            'agent_id' => $agentId,
            'assigned_by' => $actor->id,
            'note' => $note ? trim($note) : null,
            'is_current' => true,
        ]);

        $report->update([
            'department_id' => $resolvedDepartmentId,
            'assigned_agent_id' => $agentId,
        ]);

        AuditLog::record('report.assigned', $report, [
            'department_id' => $resolvedDepartmentId,
            'agent_id' => $agentId,
            'assignment_id' => $assignment->id,
        ], $actor);

        return $assignment;
    }
}
