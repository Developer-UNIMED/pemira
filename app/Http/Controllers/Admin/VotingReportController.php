<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Voting\VotingExcelExportService;
use App\Services\Voting\VotingResultService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VotingReportController extends Controller
{
    public function __construct(
        private readonly VotingResultService $resultService,
        private readonly VotingExcelExportService $excelExportService,
    ) {}

    public function sema(Request $request): View
    {
        $scheduleId = $request->filled('schedule_id') ? $request->integer('schedule_id') : null;
        $facultyId = $request->filled('faculty_id') ? $request->integer('faculty_id') : null;

        return view('admin.voting.sema', $this->resultService->getSemaReport($scheduleId, $facultyId));
    }

    public function semaf(Request $request): View
    {
        $scheduleId = $request->filled('schedule_id') ? $request->integer('schedule_id') : null;
        $facultyId = $request->filled('faculty_id') ? $request->integer('faculty_id') : null;

        return view('admin.voting.semaf', $this->resultService->getSemafReport($scheduleId, $facultyId));
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $scheduleId = $request->filled('schedule_id') ? $request->integer('schedule_id') : null;
        $spreadsheet = $this->excelExportService->buildSpreadsheet($scheduleId);
        $filename = 'hasil-voting-pemira-'.now()->format('Ymd-His').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
