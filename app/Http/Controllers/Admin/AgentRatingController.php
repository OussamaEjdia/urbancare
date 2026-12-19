<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\AgentRating;
use App\Models\AuditLog;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AgentRatingController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'score' => ['nullable', 'integer', 'between:1,5'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', ...($request->filled('from') ? ['after_or_equal:from'] : [])],
        ]);
        $query = AgentRating::query()->with(['agent', 'citizen', 'report'])
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->whereHas('agent',
                fn ($agent) => $agent->where('name', 'like', '%'.$search.'%')))
            ->when($filters['score'] ?? null, fn ($q, $score) => $q->whereRaw('ROUND(overall_rating) = ?', [(int) $score]))
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date));
        $reviews = $query->latest()->orderByDesc('id')->paginate(15)->withQueryString();
        $agents = User::query()->agents()
            ->where(fn ($q) => $q->where('is_active', true)->orHas('receivedRatings'))
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where('name', 'like', '%'.$search.'%'))
            ->withCount('receivedRatings')
            ->withAvg('receivedRatings', 'overall_rating')
            ->orderByDesc('received_ratings_avg_overall_rating')->orderBy('name')
            ->paginate(6, ['*'], 'agents_page')->withQueryString();
        $summary = AgentRating::query()->selectRaw(
            'COUNT(*) as total, AVG(overall_rating) as average, COUNT(DISTINCT agent_id) as agents, '.
            'SUM(CASE WHEN review_hidden_at IS NOT NULL THEN 1 ELSE 0 END) as hidden'
        )->first();
        $pending = Report::query()->where('status', ReportStatus::RESOLVED->value)
            ->whereHas('assignedAgent', fn ($q) => $q->where('role', UserRole::AGENT->value))
            ->whereHas('reporter', fn ($q) => $q->where('role', UserRole::DECLARANT->value))
            ->doesntHave('agentRating')->count();

        return view('admin.ratings.index', compact('reviews', 'agents', 'filters', 'summary', 'pending'));
    }

    public function moderate(Request $request, AgentRating $rating): RedirectResponse
    {
        $values = $request->validate([
            'action' => ['required', 'in:hide,restore'],
            'reason' => ['required', 'string', 'max:500'],
        ]);
        DB::transaction(function () use ($rating, $values, $request) {
            $rating = AgentRating::query()->lockForUpdate()->findOrFail($rating->id);
            $hide = $values['action'] === 'hide';
            $rating->update([
                'review_hidden_at' => $hide ? now() : null,
                'moderated_by' => $request->user()->id,
                'moderation_reason' => $values['reason'],
            ]);
            AuditLog::record('agent_rating.'.$values['action'], $rating,
                ['reason' => $values['reason']], $request->user());
        });

        return back()->with('success', __('La modération a été enregistrée.'));
    }
}
