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

        if ($this->boolean('is_internal')) {
            return $this->user()->can('postInternalNote', $report);
        }

        return $this->user()->can('comment', $report);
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
