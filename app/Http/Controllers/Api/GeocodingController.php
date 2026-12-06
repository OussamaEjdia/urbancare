<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GeocodingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GeocodingController extends Controller
{
    public function __construct(
        private readonly GeocodingService $geocodingService,
    ) {
    }

    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:120'],
        ]);

        return response()->json([
            'results' => $this->geocodingService->search($validated['q']),
        ]);
    }

    public function reverse(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:20.0,36.5'],
            'lng' => ['required', 'numeric', 'between:-17.5,-0.5'],
        ]);

        return response()->json(
            $this->geocodingService->reverse((float) $validated['lat'], (float) $validated['lng'])
        );
    }
}
