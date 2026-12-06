<?php

namespace App\Http\Controllers\Citizen;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $counts = Report::query()
            ->where('reporter_id', $user->id)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $stats = [
            'total' => array_sum($counts),
            'received' => (int) ($counts[ReportStatus::RECEIVED->value] ?? 0),
            'validated' => (int) ($counts[ReportStatus::VALIDATED->value] ?? 0),
            'in_progress' => (int) ($counts[ReportStatus::IN_PROGRESS->value] ?? 0),
            'resolved' => (int) ($counts[ReportStatus::RESOLVED->value] ?? 0),
            'rejected' => (int) ($counts[ReportStatus::REJECTED->value] ?? 0),
        ];

        $recentReports = Report::query()
            ->where('reporter_id', $user->id)
            ->with(['category', 'neighborhood.city', 'initialImages'])
            ->latest()
            ->limit(5)
            ->get();

        $recentNotifications = $user->notifications()
            ->latest()
            ->limit(5)
            ->get();

        return view('citizen.dashboard', compact('stats', 'recentReports', 'recentNotifications'));
    }
}
