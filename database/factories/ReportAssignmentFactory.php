<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Report;
use App\Models\ReportAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use LogicException;

/**
 * @extends Factory<ReportAssignment>
 */
class ReportAssignmentFactory extends Factory
{
    protected $model = ReportAssignment::class;

    public function definition(): array
    {
        $reportId = Report::query()->inRandomOrder()->value('id');
        $departmentId = Department::query()->where('is_active', true)->inRandomOrder()->value('id');
        $agentId = User::query()->where('role', UserRole::AGENT->value)->where('is_active', true)->inRandomOrder()->value('id');
        $adminId = User::query()->where('role', UserRole::ADMIN->value)->where('is_active', true)->inRandomOrder()->value('id');

        if (! $reportId || ! $departmentId || ! $agentId || ! $adminId) {
            throw new LogicException('Seed a report, active department, agent and administrator before creating assignments.');
        }

        return [
            'report_id' => $reportId,
            'department_id' => $departmentId,
            'agent_id' => $agentId,
            'assigned_by' => $adminId,
            'note' => 'Affectation au service municipal compétent pour traitement.',
            'is_current' => true,
        ];
    }
}
