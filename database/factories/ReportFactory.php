<?php

namespace Database\Factories;

use App\Enums\ReportPriority;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Neighborhood;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use LogicException;
use Illuminate\Support\Str;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    protected $model = Report::class;

    public function definition(): array
    {
        $reporterId = User::query()->where('role', UserRole::DECLARANT->value)->inRandomOrder()->value('id');
        $categoryId = Category::query()->where('is_active', true)->inRandomOrder()->value('id');
        $neighborhoodId = Neighborhood::query()->where('is_active', true)->inRandomOrder()->value('id');

        if (! $reporterId || ! $categoryId || ! $neighborhoodId) {
            throw new LogicException('Seed active citizens, categories and neighborhoods before creating reports.');
        }

        return [
            'reference' => 'URB-'.str_replace('-', '', Str::uuid()),
            'reporter_id' => $reporterId,
            'category_id' => $categoryId,
            'neighborhood_id' => $neighborhoodId,
            'title' => 'Anomalie urbaine signalée sur la voie publique',
            'description' => 'Un problème urbain gêne les riverains et les usagers de la voie publique. Une intervention est demandée.',
            'address' => 'Avenue Mohammed V, Maroc',
            'latitude' => 31.6295,
            'longitude' => -7.9811,
            'priority' => ReportPriority::NORMAL->value,
            'status' => ReportStatus::RECEIVED->value,
            'is_demo' => true,
        ];
    }
}
