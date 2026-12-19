<?php

namespace App\Http\Requests\Report;

use Illuminate\Foundation\Http\FormRequest;

class StoreCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $report = $this->route('report');
        if (! $report || ! $this->user()) {
            return false;
        }

        if ($this->routeIs('public.reports.comments.store')) {
            return $report->isPubliclyVisible() && $this->user()->can('comment', $report);
        }

        if ($this->routeIs('citizen.reports.comments.store')) {
            return $report->reporter_id === $this->user()->id;
        }

        return $this->user()->can('postInternalNote', $report);
    }

    public function isInternal(): bool
    {
        return $this->input('is_internal') === null || $this->boolean('is_internal');
    }

    public function rules(): array
    {
        return [
            'content' => ['required', 'string', 'min:2', 'max:2000'],
            'is_internal' => ['nullable', 'boolean'],
            'submission_token' => ['nullable', 'uuid'],
        ];
    }
}
