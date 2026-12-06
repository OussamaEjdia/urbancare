<?php

namespace App\Http\Requests\Report;

use App\Models\SystemSetting;
use Illuminate\Foundation\Http\FormRequest;

class UploadResolutionImagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $report = $this->route('report');

        return $report && $this->user()?->can('uploadResolutionImage', $report);
    }

    public function rules(): array
    {
        $maxKb = max(1, (int) SystemSetting::getValue('max_upload_mb', 5)) * 1024;
        $maxFiles = max(1, (int) SystemSetting::getValue('max_images_per_report', 5));

        return [
            'resolution_images' => ['required', 'array', 'min:1', "max:{$maxFiles}"],
            'resolution_images.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$maxKb}"],
        ];
    }
}
