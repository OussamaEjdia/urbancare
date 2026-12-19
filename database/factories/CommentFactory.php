<?php

namespace Database\Factories;

use App\Models\Comment;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use LogicException;

/**
 * @extends Factory<Comment>
 */
class CommentFactory extends Factory
{
    protected $model = Comment::class;

    public function definition(): array
    {
        $reportId = Report::query()->inRandomOrder()->value('id');
        $userId = User::query()->inRandomOrder()->value('id');

        if (! $reportId || ! $userId) {
            throw new LogicException('Create a user and a report before creating comments.');
        }

        return [
            'report_id' => $reportId,
            'user_id' => $userId,
            'content' => 'Votre signalement a bien été pris en compte par le service municipal.',
            'is_internal' => false,
            'is_public' => false,
        ];
    }
}
