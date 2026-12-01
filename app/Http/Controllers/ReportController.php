<?php

namespace App\Http\Controllers;

use App\Models\Survey;
use App\Models\Team;
use App\Services\ExcelReportExporter;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $service)
    {
        $filters = $this->filters($request);
        $data = $service->build($filters['period'], $filters['category'], $filters['team_id'], $request->user());

        $teams = $request->user()->isExecutive()
            ? Team::query()->orderBy('name')->get()
            : Team::query()->whereKey($request->user()->team_id)->get();

        return view('reports.index', array_merge($data, [
            'periods' => Survey::periodOptions(),
            'categories' => Survey::CATEGORIES,
            'teams' => $teams,
            'filters' => $filters,
        ]));
    }

    public function exportExcel(Request $request, ReportService $service, ExcelReportExporter $exporter)
    {
        $filters = $this->filters($request);
        $data = $service->build($filters['period'], $filters['category'], $filters['team_id'], $request->user());

        return $exporter->download($data, $filters);
    }

    public function exportPdf(Request $request, ReportService $service)
    {
        $filters = $this->filters($request);
        $data = $service->build($filters['period'], $filters['category'], $filters['team_id'], $request->user());

        $pdf = Pdf::loadView('reports.pdf', array_merge($data, [
            'categories' => Survey::CATEGORIES,
        ]))->setPaper('a4', 'landscape');

        $filename = 'Laporan-Monitoring-'.$filters['period'].'-'.now()->format('Ymd-His').'.pdf';

        return $pdf->download($filename);
    }

    /**
     * @return array{period: int, category: string, team_id: ?int}
     */
    private function filters(Request $request): array
    {
        $period = (int) $request->input('period', now()->year);
        $category = (string) $request->input('category', 'all');
        $teamId = $request->filled('team_id') ? (int) $request->input('team_id') : null;

        if (! array_key_exists($category, Survey::CATEGORIES) && $category !== 'all') {
            $category = 'all';
        }

        if ($teamId && ! Team::whereKey($teamId)->exists()) {
            $teamId = null;
        }

        if (! $request->user()->isExecutive()) {
            $teamId = $request->user()->team_id;
        }

        return ['period' => $period, 'category' => $category, 'team_id' => $teamId];
    }
}
