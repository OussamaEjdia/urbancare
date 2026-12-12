<?php

namespace App\Services;

use App\Enums\ReportImageType;
use App\Models\Report;
use App\Models\ReportImage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReportStorageService
{
    public function generateUniqueReference(): string
    {
        $maxId = (int) Report::query()->max('id');
        $candidateNumber = 1001 + $maxId;

        while (Report::query()->where('reference', 'URB-'.$candidateNumber)->exists()) {
            $candidateNumber++;
        }

        return 'URB-'.$candidateNumber;
    }

    /**
     * Stores validated report photos on private storage (never on the web-accessible disk or in MySQL).
     *
     * @param  list<UploadedFile>  $files
     * @return list<ReportImage>
     */
    public function storeImages(
        Report $report,
        User $uploader,
        array $files,
        ReportImageType $type
    ): array {
        $stored = [];

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg');
            $safeExtension = in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true) ? $extension : 'jpg';
            $filename = Str::uuid()->toString().'.'.$safeExtension;
            $directory = "reports/{$report->id}/{$type->value}";

            $path = $file->storeAs($directory, $filename, 'report-photos');

            $stored[] = ReportImage::query()->create([
                'report_id' => $report->id,
                'user_id' => $uploader->id,
                'image_path' => $path,
                'original_name' => Str::limit(basename($file->getClientOriginalName()), 240, ''),
                'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
                'file_size' => $file->getSize(),
                'image_type' => $type->value,
            ]);
        }

        return $stored;
    }

    public function deleteImage(ReportImage $image): void
    {
        if (Storage::disk('report-photos')->exists($image->image_path)) {
            Storage::disk('report-photos')->delete($image->image_path);
        }

        $image->delete();
    }
}
