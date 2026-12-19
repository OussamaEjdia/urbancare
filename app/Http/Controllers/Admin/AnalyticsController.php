<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminAnalyticsService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AnalyticsController extends Controller
{
    public function __invoke(Request $request, AdminAnalyticsService $analyticsService): JsonResponse
    {
        $neighborhoodRule = Rule::exists('neighborhoods', 'id');
        if ($request->filled('city_id')) {
            $cityId = (int) $request->input('city_id');
            $neighborhoodRule = $neighborhoodRule->where(fn (Builder $query) => $query->where('city_id', $cityId));
        }

        $filters = $request->validate([
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'city_id' => ['nullable', 'integer', Rule::exists('cities', 'id')],
            'neighborhood_id' => ['nullable', 'integer', $neighborhoodRule],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'granularity' => ['nullable', Rule::in(['daily', 'weekly', 'monthly', 'yearly'])],
            'compare' => ['nullable', 'boolean'],
        ]);

        return response()->json($analyticsService->dashboardData($filters));
    }
}
