<?php

namespace App\Http\Controllers;

use App\Services\Admin\ReportCenterService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @author KP PATEL
 */
class ReportCenterController extends Controller
{
    public function __construct(private ReportCenterService $reportCenterService)
    {
    }

    public function index(Request $request)
    {
        $period = (string) $request->input('period', 'today');
        if (! in_array($period, ['today', 'yesterday', 'month', 'year', 'all'], true)) {
            $period = 'today';
        }

        $agentId = $request->filled('agent_id') ? (int) $request->input('agent_id') : null;
        $rows = $this->reportCenterService->rows($period, $agentId);
        $summary = $this->reportCenterService->summaryFromRows($rows);
        $agentSummary = $this->reportCenterService->agentSummary($rows, $agentId);
        [, , $periodLabel] = $this->reportCenterService->periodRange($period);

        return view('admin.report_center.index', [
            'period' => $period,
            'periodLabel' => $periodLabel,
            'agentId' => $agentId,
            'agents' => $this->reportCenterService->agents(),
            'summary' => $summary,
            'agentSummary' => $agentSummary,
        ]);
    }

    public function datatable(Request $request)
    {
        return $this->reportCenterService->datatable($request);
    }

    public function exportPdf(Request $request)
    {
        [$period, $agentId, $rows, $summary, $agentSummary, $periodLabel, $agentLabel] = $this->exportPayload($request);

        $pdf = Pdf::loadView('admin.report_center.export-pdf', [
            'periodLabel' => $periodLabel,
            'agentLabel' => $agentLabel,
            'summary' => $summary,
            'agentSummary' => $agentSummary,
            'rows' => $rows,
            'generatedAt' => now()->format('d M Y H:i'),
        ])->setPaper('a4', 'landscape');

        $filename = 'report-center-'.$period.'-'.now()->format('Ymd-His').'.pdf';

        return $pdf->download($filename);
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        [$period, $agentId, $rows, $summary, $agentSummary, $periodLabel, $agentLabel] = $this->exportPayload($request);

        $filename = 'report-center-'.$period.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows, $summary, $agentSummary, $periodLabel, $agentLabel) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($out, ['Report Center — Agent Assignment Profile Status']);
            fputcsv($out, ['Period', $periodLabel]);
            fputcsv($out, ['Agent', $agentLabel]);
            fputcsv($out, ['Total assigned', $summary['total']]);
            fputcsv($out, ['Profile filled', $summary['filled']]);
            fputcsv($out, ['Profile pending', $summary['pending']]);
            fputcsv($out, []);

            fputcsv($out, ['Agent-wise summary']);
            fputcsv($out, ['Agent Name', 'Unique Code', 'Assigned', 'Filled', 'Pending']);
            foreach ($agentSummary as $agent) {
                fputcsv($out, [
                    $agent['agent_name'],
                    $agent['agent_code'],
                    $agent['total'],
                    $agent['filled'],
                    $agent['pending'],
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['Customer listing']);
            fputcsv($out, ['Customer', 'Email', 'Agent', 'Unique Code', 'Assigned At', 'Profile %', 'Status']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['customer_name'],
                    $row['customer_email'],
                    $row['agent_name'],
                    $row['agent_code'],
                    $row['assigned_at'],
                    $row['profile_percent'].'%',
                    $row['status'],
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{0: string, 1: int|null, 2: list<array<string, mixed>>, 3: array{total: int, filled: int, pending: int}, 4: list<array<string, mixed>>, 5: string, 6: string}
     */
    private function exportPayload(Request $request): array
    {
        $period = (string) $request->input('period', 'today');
        if (! in_array($period, ['today', 'yesterday', 'month', 'year', 'all'], true)) {
            $period = 'today';
        }

        $agentId = $request->filled('agent_id') ? (int) $request->input('agent_id') : null;
        $rows = $this->reportCenterService->rows($period, $agentId);
        $summary = $this->reportCenterService->summaryFromRows($rows);
        $agentSummary = $this->reportCenterService->agentSummary($rows, $agentId);
        [, , $periodLabel] = $this->reportCenterService->periodRange($period);

        $agentLabel = 'All agents';
        if ($agentId) {
            foreach ($this->reportCenterService->agents() as $agent) {
                if ((int) $agent['id'] === $agentId) {
                    $agentLabel = $agent['name'].' ('.$agent['referral_code'].')';
                    break;
                }
            }
        }

        return [$period, $agentId, $rows, $summary, $agentSummary, $periodLabel, $agentLabel];
    }
}
