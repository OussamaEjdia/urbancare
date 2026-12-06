<?php

namespace App\Http\Requests\Report\Concerns;

use App\Models\Neighborhood;
use Illuminate\Contracts\Validation\Validator;

trait ValidatesNeighborhoodLocation
{
    private const MAX_DISTANCE_FROM_NEIGHBORHOOD_KM = 35;

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->hasAny(['latitude', 'longitude', 'neighborhood_id'])) {
                return;
            }

            $neighborhood = Neighborhood::query()->active()->find($this->integer('neighborhood_id'));
            if (! $neighborhood || $neighborhood->latitude === null || $neighborhood->longitude === null) {
                return;
            }

            $distance = $this->distanceInKilometers(
                (float) $this->input('latitude'),
                (float) $this->input('longitude'),
                $neighborhood->latitude,
                $neighborhood->longitude,
            );

            if ($distance > self::MAX_DISTANCE_FROM_NEIGHBORHOOD_KM) {
                $validator->errors()->add('latitude', 'L’emplacement choisi est trop éloigné du quartier sélectionné. Vérifiez le quartier ou le point sur la carte.');
            }
        });
    }

    private function distanceInKilometers(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);
        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lonDelta / 2) ** 2;

        return 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
