<?php

namespace App\Http\Requests\Report;

use App\Enums\ReportPriority;
use App\Http\Requests\Report\Concerns\ValidatesNeighborhoodLocation;
use App\Models\SystemSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReportRequest extends FormRequest
{
    use ValidatesNeighborhoodLocation;

    public function authorize(): bool
    {
        $report = $this->route('report');

        return $report && $this->user()?->can('update', $report);
    }

    public function rules(): array
    {
        $maxKb = max(1, (int) SystemSetting::getValue('max_upload_mb', 5)) * 1024;
        $maxFiles = max(1, (int) SystemSetting::getValue('max_images_per_report', 5));

        return [
            'title' => ['required', 'string', 'min:5', 'max:180'],
            'description' => ['required', 'string', 'min:15', 'max:5000'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'neighborhood_id' => ['required', 'integer', Rule::exists('neighborhoods', 'id')->where('is_active', true)],
            'address' => ['required', 'string', 'min:4', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:20.0,36.5'],
            'longitude' => ['required', 'numeric', 'between:-17.5,-0.5'],
            'priority' => ['nullable', Rule::enum(ReportPriority::class)],
            'images' => ['nullable', 'array', "max:{$maxFiles}"],
            'images.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$maxKb}"],
        ];
    }
}
