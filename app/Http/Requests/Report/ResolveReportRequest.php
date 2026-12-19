<?php

namespace App\Http\Requests\Report;

use App\Models\SystemSetting;
use Illuminate\Foundation\Http\FormRequest;

class ResolveReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $report = $this->route('report');

        return $report && $this->user()?->can('resolve', $report);
    }

    public function rules(): array
    {
        $maxKb = max(1, (int) SystemSetting::getValue('max_upload_mb', 5)) * 1024;
        $maxFiles = max(1, (int) SystemSetting::getValue('max_images_per_report', 5));

        return [
            'resolution_confirmed' => ['required', 'accepted'],
            'resolution_note' => ['nullable', 'string', 'max:2000'],
            'resolution_images' => ['nullable', 'array', "max:{$maxFiles}"],
            'resolution_images.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$maxKb}"],
        ];
    }

    public function messages(): array
    {
        return [
            'resolution_confirmed.required' => __('La confirmation de réparation est obligatoire.'),
            'resolution_confirmed.accepted' => __('Vous devez confirmer que le problème a bien été réparé.'),
        ];
    }
}
