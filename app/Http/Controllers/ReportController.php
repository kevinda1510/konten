<?php

namespace App\Http\Controllers;

use App\Enums\Platform;
use App\Exports\PerformanceReportExport;
use App\Models\AuditLog;
use App\Models\Campaign;
use App\Services\Reports\ReportDataService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(private readonly ReportDataService $reportService) {}

    public function index(Request $request): View
    {
        $filters = $this->extractFilters($request);
        $report = $this->reportService->build($filters);

        return view('reports.index', [
            'filters' => $filters,
            'report' => $report,
            'platforms' => Platform::cases(),
            'campaigns' => Campaign::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $filters = $this->extractFilters($request);
        $report = $this->reportService->build($filters);

        AuditLog::record('report.exported_excel', null, $filters);

        $filename = 'content-performance-report-'.now()->format('Ymd-His').'.xlsx';

        return Excel::download(new PerformanceReportExport($report), $filename);
    }

    public function exportPdf(Request $request): Response
    {
        $filters = $this->extractFilters($request);
        $report = $this->reportService->build($filters);

        AuditLog::record('report.exported_pdf', null, $filters);

        $pdf = Pdf::loadView('reports.pdf', ['report' => $report])
            ->setPaper('a4', 'landscape');

        $filename = 'content-performance-report-'.now()->format('Ymd-His').'.pdf';

        return $pdf->download($filename);
    }

    /**
     * @return array<string, mixed>
     */
    private function extractFilters(Request $request): array
    {
        return [
            'start_date' => $request->query('start_date'),
            'end_date' => $request->query('end_date'),
            'platform' => $request->query('platform'),
            'campaign_id' => $request->query('campaign_id'),
        ];
    }
}
