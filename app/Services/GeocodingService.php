<?php

namespace App\Services;

use App\Models\City;
use App\Models\Neighborhood;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GeocodingService
{
    /**
     * Searches Moroccan locations via local cities/neighborhoods and Nominatim (cached & rate-safe).
     *
     * @return list<array{label: string, latitude: float, longitude: float, source: string}>
     */
    public function search(string $query): array
    {
        $clean = trim($query);
        if (mb_strlen($clean) < 2) {
            return [];
        }

        $results = [];

        // 1. Local Moroccan cities and neighborhoods first (instant, works offline)
        $localCities = City::query()
            ->active()
            ->where('name', 'like', '%'.$clean.'%')
            ->limit(5)
            ->get();

        foreach ($localCities as $city) {
            $results[] = [
                'label' => "{$city->name}, {$city->region}, Maroc",
                'latitude' => (float) $city->latitude,
                'longitude' => (float) $city->longitude,
                'source' => 'local_city',
            ];
        }

        $localNeighborhoods = Neighborhood::query()
            ->active()
            ->with('city')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->where(function ($q) use ($clean) {
                $q->where('name', 'like', '%'.$clean.'%')
                    ->orWhereHas('city', fn ($cq) => $cq->where('name', 'like', '%'.$clean.'%'));
            })
            ->limit(5)
            ->get();

        foreach ($localNeighborhoods as $neighborhood) {
            $cityName = $neighborhood->city?->name ?? '';
            $results[] = [
                'label' => trim("{$neighborhood->name}, {$cityName}, Maroc", ', '),
                'latitude' => (float) $neighborhood->latitude,
                'longitude' => (float) $neighborhood->longitude,
                'source' => 'local_neighborhood',
            ];
        }

        // 2. Nominatim OpenStreetMap search restricted to Morocco (cached 24h per query)
        $cacheKey = 'nominatim.search.'.md5(mb_strtolower($clean));
        $remoteResults = Cache::remember($cacheKey, now()->addHours(24), function () use ($clean) {
            try {
                if (! $this->reserveNominatimSlot()) {
                    return null;
                }

                $response = Http::timeout(4)
                    ->withHeaders([
                        'User-Agent' => $this->nominatimUserAgent(),
                        'Accept-Language' => 'fr,ar',
                    ])
                    ->get('https://nominatim.openstreetmap.org/search', [
                        'q' => $clean,
                        'countrycodes' => 'ma',
                        'format' => 'jsonv2',
                        'addressdetails' => 1,
                        'limit' => 5,
                    ]);

                if (! $response->successful()) {
                    return null;
                }

                return collect($response->json())
                    ->filter(fn ($item) => isset($item['lat'], $item['lon'], $item['display_name']))
                    ->map(fn ($item) => [
                        'label' => (string) $item['display_name'],
                        'latitude' => round((float) $item['lat'], 7),
                        'longitude' => round((float) $item['lon'], 7),
                        'source' => 'nominatim',
                    ])
                    ->values()
                    ->all();
            } catch (\Throwable) {
                return null;
            }
        });

        if (! is_array($remoteResults)) {
            Cache::forget($cacheKey);
            $remoteResults = [];
        }

        return array_slice(array_merge($results, $remoteResults), 0, 8);
    }

    /**
     * Reverse-geocodes coordinates in Morocco using Nominatim with 24h cache and graceful fallback.
     *
     * @return array{address: string, source: string}
     */
    public function reverse(float $latitude, float $longitude): array
    {
        $lat = round($latitude, 5);
        $lng = round($longitude, 5);
        $cacheKey = "nominatim.reverse.{$lat}.{$lng}";

        $result = Cache::remember($cacheKey, now()->addHours(24), function () use ($lat, $lng) {
            try {
                if (! $this->reserveNominatimSlot()) {
                    return null;
                }

                $response = Http::timeout(4)
                    ->withHeaders([
                        'User-Agent' => $this->nominatimUserAgent(),
                        'Accept-Language' => 'fr,ar',
                    ])
                    ->get('https://nominatim.openstreetmap.org/reverse', [
                        'lat' => $lat,
                        'lon' => $lng,
                        'format' => 'jsonv2',
                        'zoom' => 17,
                    ]);

                if ($response->successful()) {
                    $display = $response->json('display_name');
                    if (is_string($display) && trim($display) !== '') {
                        return [
                            'address' => $display,
                            'source' => 'nominatim',
                        ];
                    }
                }
            } catch (\Throwable) {
                // Fallback below when offline or Nominatim unreachable
            }

            return [
                'address' => sprintf('Point localisé au Maroc (%.5f, %.5f)', $lat, $lng),
                'source' => 'fallback',
            ];
        });

        if ($result === null) {
            Cache::forget($cacheKey);

            return [
                'address' => sprintf('Point localisé au Maroc (%.5f, %.5f)', $lat, $lng),
                'source' => 'fallback',
            ];
        }

        return $result;
    }

    private function nominatimUserAgent(): string
    {
        $userAgent = trim((string) config('services.nominatim.user_agent', 'UrbanCareMorocco/1.0'));
        $contact = trim((string) config('services.nominatim.contact_email', ''));

        return $contact === '' ? $userAgent : $userAgent.' ('.$contact.')';
    }

    private function reserveNominatimSlot(): bool
    {
        // Shared cache makes this a per-application pacing guard across all server workers.
        return Cache::add('nominatim.request-slot', true, now()->addSecond());
    }
}
