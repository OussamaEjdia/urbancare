<?php

namespace App\Services;

use App\Enums\ReportImageType;
use App\Models\Report;
use App\Models\ReportImage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ReportStorageService
{
    public const SANITIZED_PREFIX = 'sanitized/';

    public function __construct(private readonly ReportPhotoSanitizer $photoSanitizer) {}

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
        $disk = Storage::disk('report-photos');
        $paths = [];

        try {
            return DB::transaction(function () use ($report, $uploader, $files, $type, $disk, &$paths): array {
                $stored = [];

                foreach ($files as $file) {
                    $bytes = $file instanceof UploadedFile && $file->isValid() ? $file->get() : false;
                    $jpeg = is_string($bytes) ? $this->photoSanitizer->toJpeg($bytes) : null;

                    if ($jpeg === null) {
                        $field = $type === ReportImageType::INITIAL ? 'images' : 'resolution_images';

                        throw ValidationException::withMessages([
                            $field => 'Cette photo n’a pas pu être traitée. Choisissez une image JPEG, PNG ou WebP de 20 mégapixels maximum.',
                        ]);
                    }

                    $path = self::SANITIZED_PREFIX."reports/{$report->id}/{$type->value}/".Str::uuid().'.jpg';
                    $paths[] = $path;
                    if (! $disk->put($path, $jpeg)) {
                        throw new RuntimeException('Impossible d’enregistrer la photographie.');
                    }

                    $stored[] = ReportImage::query()->create([
                        'report_id' => $report->id,
                        'user_id' => $uploader->id,
                        'image_path' => $path,
                        'mime_type' => 'image/jpeg',
                        'file_size' => strlen($jpeg),
                        'image_type' => $type,
                    ]);
                }

                return $stored;
            });
        } catch (Throwable $exception) {
            $disk->delete($paths);

            throw $exception;
        }
    }

    public function deleteImage(ReportImage $image): void
    {
        if (Storage::disk('report-photos')->exists($image->image_path)) {
            Storage::disk('report-photos')->delete($image->image_path);
        }

        $image->delete();
    }
}
