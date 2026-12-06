<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\City;
use App\Models\Department;
use App\Models\Report;
use App\Services\AdminStatisticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __construct(
        private readonly AdminStatisticsService $statisticsService,
    ) {
    }

    public function index(Request $request): View
    {
        $filters = $request->only(['status', 'category_id', 'city_id', 'department_id', 'date_from', 'date_to']);
        $previewCount = Report::query()->filter($filters)->count();
        $categories = Category::query()->active()->get();
        $cities = City::query()->active()->orderBy('name')->get();
        $departments = Department::query()->active()->orderBy('name')->get();
        $statuses = ReportStatus::cases();

        return view('admin.exports.index', compact(
            'filters',
            'previewCount',
            'categories',
            'cities',
            'departments',
            'statuses'
        ));
    }

    public function csv(Request $request): StreamedResponse
    {
        $filters = $request->only(['status', 'category_id', 'city_id', 'department_id', 'date_from', 'date_to']);
        $reports = Report::query()
            ->with(['reporter', 'category', 'neighborhood.city', 'department', 'assignedAgent'])
            ->filter($filters)
            ->latest()
            ->get();

        AuditLog::record('admin.export_csv', null, ['count' => $reports->count(), 'filters' => $filters], $request->user(), $request);

        $filename = 'urbancare-signalements-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($reports): void {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for clean French accent rendering in Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Référence',
                'Titre',
                'Statut',
                'Catégorie',
                'Ville',
                'Quartier',
                'Adresse',
                'Latitude',
                'Longitude',
                'Service municipal',
                'Agent assigné',
                'Déclarant',
                'Date création',
                'Date résolution',
                'Donnée démo',
            ], ';');

            foreach ($reports as $report) {
                fputcsv($handle, [
                    $report->reference,
                    $report->title,
                    $report->status->label(),
                    $report->category?->name ?? '',
                    $report->neighborhood?->city?->name ?? '',
                    $report->neighborhood?->name ?? '',
                    $report->address,
                    $report->latitude,
                    $report->longitude,
                    $report->department?->name ?? 'Non affecté',
                    $report->assignedAgent?->name ?? 'Non assigné',
                    $report->reporter?->name ?? '',
                    $report->created_at?->format('d/m/Y H:i') ?? '',
                    $report->resolved_at?->format('d/m/Y H:i') ?? '',
                    $report->is_demo ? 'Oui' : 'Non',
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function pdf(Request $request): Response
    {
        $filters = $request->only(['status', 'category_id', 'city_id', 'department_id', 'date_from', 'date_to']);

        $reports = Report::query()
            ->with(['category', 'neighborhood.city', 'department', 'assignedAgent'])
            ->filter($filters)
            ->latest()
            ->limit(250)
            ->get();

        $stats = $this->statisticsService->getDashboardData($filters);

        AuditLog::record('admin.export_pdf', null, ['count' => $reports->count(), 'filters' => $filters], $request->user(), $request);

        $pdf = Pdf::loadView('admin.exports.pdf', [
            'reports' => $reports,
            'kpis' => $stats['kpis'],
            'filters' => $filters,
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('urbancare-rapport-'.now()->format('Ymd-His').'.pdf');
    }
}
