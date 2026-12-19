<?php

namespace App\Http\Controllers;

use App\Models\AgentRating;
use App\Models\Report;
use App\Services\AgentRatingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AgentRatingController extends Controller
{
    public function store(Request $request, Report $report, AgentRatingService $ratings): RedirectResponse
    {
        abort_unless($request->user()->isDeclarant() && $report->reporter_id === $request->user()->id
            && $ratings->eligibleAgent($report), 403);
        $values = $request->validate([
            ...array_fill_keys(array_keys(AgentRating::CRITERIA), ['required', 'integer', 'between:1,5']),
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $ratings->save($request->user(), $report, $values);

        return redirect()->to(route('citizen.reports.show', $report).'#evaluation')
            ->with('success', __('Votre évaluation a été enregistrée.'));
    }
}
