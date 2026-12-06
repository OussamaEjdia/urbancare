<?php

namespace App\Http\Controllers;

use App\Models\ReportImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportImageController extends Controller
{
    public function show(Request $request, ReportImage $reportImage): StreamedResponse
    {
        $reportImage->loadMissing('report');

        Gate::authorize('viewImage', $reportImage);

        if (! Storage::disk('report-photos')->exists($reportImage->image_path)) {
            abort(404, 'Photographie introuvable.');
        }

        return Storage::disk('report-photos')->response($reportImage->image_path, $reportImage->original_name ?? 'image.png');
    }
}
