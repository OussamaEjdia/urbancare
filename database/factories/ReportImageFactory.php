<?php

namespace Database\Factories;

use App\Enums\ReportImageType;
use App\Models\Report;
use App\Models\ReportImage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use LogicException;

/**
 * @extends Factory<ReportImage>
 */
class ReportImageFactory extends Factory
{
    protected $model = ReportImage::class;

    public function definition(): array
    {
        $reportId = Report::query()->inRandomOrder()->value('id');
        $userId = User::query()->inRandomOrder()->value('id');

        if (! $reportId || ! $userId) {
            throw new LogicException('Create a user and a report before creating report images.');
        }

        return [
            'report_id' => $reportId,
            'user_id' => $userId,
            'image_path' => 'demo/urbancare-initial.png',
            'original_name' => 'photo-signalement.png',
            'mime_type' => 'image/png',
            'file_size' => 0,
            'image_type' => ReportImageType::INITIAL->value,
            'is_public' => false,
        ];
    }
}
