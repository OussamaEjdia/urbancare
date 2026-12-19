<?php

namespace App\Http\Controllers;

use App\Enums\ReactionType;
use App\Models\Comment;
use App\Models\Report;
use App\Services\ReactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ReactionController extends Controller
{
    public function store(Request $request, ReactionService $reactions): JsonResponse
    {
        $data = $request->validate([
            'target_type' => ['required', Rule::in(['report', 'comment'])],
            'target_id' => ['required', 'integer', 'min:1'],
            'reaction_type' => ['required', Rule::enum(ReactionType::class)],
        ]);

        if ($data['target_type'] === 'report') {
            $target = Report::query()->findOrFail($data['target_id']);
            $report = $target;
        } else {
            $target = Comment::query()->publicOnly()->findOrFail($data['target_id']);
            $report = $target->report()->firstOrFail();
        }

        Gate::authorize('view', $report);

        return response()->json([
            'summary' => $reactions->toggle($request->user(), $target, ReactionType::from($data['reaction_type'])),
        ]);
    }
}
