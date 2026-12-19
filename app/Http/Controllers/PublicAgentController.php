<?php

namespace App\Http\Controllers;

use App\Models\AgentRating;
use App\Models\User;
use App\Services\AgentRatingService;
use Illuminate\View\View;

class PublicAgentController extends Controller
{
    public function show(User $user, AgentRatingService $ratings): View
    {
        abort_unless($user->isAgent() && $user->is_active, 404);
        $user->load('department');
        $summary = $ratings->summary($user);
        $reviews = AgentRating::query()->where('agent_id', $user->id)
            ->latest()->orderByDesc('id')->paginate(10);

        return view('agents.show', compact('user', 'summary', 'reviews'));
    }
}
