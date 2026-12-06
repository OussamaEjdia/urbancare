<?php

namespace App\Http\Requests\Report;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AssignReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $report = $this->route('report');

        return $report && $this->user()?->can('assign', $report);
    }

    public function rules(): array
    {
        return [
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('is_active', true)],
            'assigned_agent_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', UserRole::AGENT->value)
                    ->where('is_active', true),
            ],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (empty($this->input('department_id')) && empty($this->input('assigned_agent_id'))) {
                    $validator->errors()->add('department_id', 'Veuillez sélectionner un service municipal ou un agent.');
                }
            },
        ];
    }
}
