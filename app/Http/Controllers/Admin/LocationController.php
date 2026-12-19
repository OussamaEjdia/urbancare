<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\City;
use App\Models\Neighborhood;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(Request $request): View
    {
        $selectedCityId = $request->integer('city_id');

        $cities = City::query()
            ->withCount(['neighborhoods', 'reports'])
            ->orderBy('name')
            ->get();

        $neighborhoods = Neighborhood::query()
            ->with('city')
            ->withCount('reports')
            ->when($selectedCityId > 0, fn ($q) => $q->where('city_id', $selectedCityId))
            ->orderBy('city_id')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.locations.index', compact('cities', 'neighborhoods', 'selectedCityId'));
    }

    public function storeCity(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100', 'unique:cities,name'],
            'region' => ['nullable', 'string', 'max:120'],
            'latitude' => ['required', 'numeric', 'between:20.0,36.5'],
            'longitude' => ['required', 'numeric', 'between:-17.5,-0.5'],
        ]);

        $city = City::query()->create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
            'region' => $validated['region'] ?? null,
            'latitude' => round((float) $validated['latitude'], 7),
            'longitude' => round((float) $validated['longitude'], 7),
            'is_active' => true,
        ]);

        AuditLog::record('admin.city_created', $city, [], $request->user(), $request);

        return back()->with('success', "Ville « {$city->name} » ajoutée.");
    }

    public function updateCity(Request $request, City $city): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100', Rule::unique('cities', 'name')->ignore($city->id)],
            'region' => ['nullable', 'string', 'max:120'],
            'latitude' => ['required', 'numeric', 'between:20.0,36.5'],
            'longitude' => ['required', 'numeric', 'between:-17.5,-0.5'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $city->update([
            'name' => $validated['name'],
            'region' => $validated['region'] ?? null,
            'latitude' => round((float) $validated['latitude'], 7),
            'longitude' => round((float) $validated['longitude'], 7),
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLog::record('admin.city_updated', $city, [], $request->user(), $request);

        return back()->with('success', "Ville « {$city->name} » mise à jour.");
    }

    public function storeNeighborhood(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'latitude' => ['nullable', 'numeric', 'between:20.0,36.5'],
            'longitude' => ['nullable', 'numeric', 'between:-17.5,-0.5'],
        ]);

        $city = City::query()->findOrFail($validated['city_id']);

        $neighborhood = Neighborhood::query()->create([
            'city_id' => $city->id,
            'name' => $validated['name'],
            'slug' => Str::slug($city->name.'-'.$validated['name']).'-'.Str::lower(Str::random(4)),
            'postal_code' => $validated['postal_code'] ?? null,
            'latitude' => isset($validated['latitude']) ? round((float) $validated['latitude'], 7) : $city->latitude,
            'longitude' => isset($validated['longitude']) ? round((float) $validated['longitude'], 7) : $city->longitude,
            'is_active' => true,
        ]);

        AuditLog::record('admin.neighborhood_created', $neighborhood, [], $request->user(), $request);

        return back()->with('success', "Quartier « {$neighborhood->name} » ajouté à {$city->name}.");
    }

    public function updateNeighborhood(Request $request, Neighborhood $neighborhood): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $neighborhood->update([
            'name' => $validated['name'],
            'postal_code' => $validated['postal_code'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLog::record('admin.neighborhood_updated', $neighborhood, [], $request->user(), $request);

        return back()->with('success', __('Quartier mis à jour.'));
    }
}
