<?php

namespace App\Http\Controllers;

use App\Models\ReportImage;
use App\Services\ReportPhotoSanitizer;
use App\Services\ReportStorageService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportImageController extends Controller
{
    public function show(ReportImage $reportImage, ReportPhotoSanitizer $sanitizer): Response|StreamedResponse
    {
        $reportImage->loadMissing('report');

        Gate::authorize('viewImage', $reportImage);

        $disk = Storage::disk('report-photos');
        $path = $reportImage->image_path;
        abort_unless($disk->exists($path), 404, __('Photographie introuvable.'));

        $headers = [
            'Cache-Control' => 'private, no-store',
            'Content-Type' => 'image/jpeg',
            'Content-Disposition' => 'inline; filename="signalement.jpg"',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if (str_starts_with($path, ReportStorageService::SANITIZED_PREFIX)) {
            return $disk->response($path, 'signalement.jpg', $headers);
        }

        abort_if($disk->size($path) > ReportPhotoSanitizer::MAX_INPUT_BYTES, 404);
        $bytes = $disk->get($path);
        $jpeg = is_string($bytes) ? $sanitizer->toJpeg($bytes) : null;
        abort_if($jpeg === null, 404, 'Photographie introuvable.');

        return response($jpeg, 200, $headers);
    }
}
