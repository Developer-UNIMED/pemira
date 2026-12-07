<?php

namespace App\Services\Voting;

use App\Models\Candidate;
use App\Models\ElectionSchedule;
use App\Models\Faculty;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class VotingExcelExportService
{
    public function __construct(
        private readonly VotingResultService $resultService,
    ) {}

    public function buildSpreadsheet(?int $scheduleId = null): Spreadsheet
    {
        $data = $this->resultService->getAllResultsForExport($scheduleId);
        /** @var ?ElectionSchedule $schedule */
        $schedule = $data['schedule'];

        $spreadsheet = new Spreadsheet;

        // Sheet 1: SEMA
        $semaSheet = $spreadsheet->getActiveSheet();
        $semaSheet->setTitle('SEMA');

        $scheduleLabel = $schedule
            ? $schedule->title.' ('.$schedule->start_at->format('d M Y, H:i').' - '.$schedule->end_at->format('H:i').' WIB)'
            : 'Belum ada jadwal aktif';

        $this->populateSheet(
            $semaSheet,
            'HASIL VOTING SEMA (SENAT MAHASISWA UNIVERSITAS)',
            $scheduleLabel,
            $data['sema']['candidates'],
            $data['sema']['total_votes']
        );

        // Sheet 2..N: SEMAF_(nama/kode fakultas)
        $usedTitles = ['SEMA' => true];
        foreach ($data['semaf']['groups'] as $group) {
            /** @var Faculty $faculty */
            $faculty = $group['faculty'];
            $sheetTitle = $this->uniqueSheetTitle($this->formatFacultySheetTitle($faculty), $usedTitles);
            $usedTitles[$sheetTitle] = true;

            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle($sheetTitle);

            $this->populateSheet(
                $sheet,
                'HASIL VOTING SEMAF - '.strtoupper($faculty->name).' ('.$faculty->code.')',
                $scheduleLabel,
                $group['candidates'],
                $group['total_votes']
            );
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    public function formatFacultySheetTitle(Faculty $faculty): string
    {
        $raw = 'SEMAF_'.trim($faculty->code !== '' ? $faculty->code : $faculty->name);
        $sanitized = preg_replace('/[\\\\\/\?\*\[\]:]+/', '', $raw) ?? 'SEMAF';
        $sanitized = preg_replace('/\s+/', '_', $sanitized) ?? 'SEMAF';

        return mb_substr($sanitized, 0, 31);
    }

    /**
     * @param  array<string, bool>  $usedTitles
     */
    private function uniqueSheetTitle(string $baseTitle, array $usedTitles): string
    {
        if (! isset($usedTitles[$baseTitle])) {
            return $baseTitle;
        }

        $counter = 2;
        while (true) {
            $suffix = '_'.$counter;
            $candidate = mb_substr($baseTitle, 0, 31 - strlen($suffix)).$suffix;
            if (! isset($usedTitles[$candidate])) {
                return $candidate;
            }
            $counter++;
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function populateSheet(
        Worksheet $sheet,
        string $title,
        string $subtitle,
        array $rows,
        int $totalVotes
    ): void {
        $sheet->mergeCells('A1:E1');
        $sheet->setCellValue('A1', $title);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setARGB('FF0F172A');

        $sheet->mergeCells('A2:E2');
        $sheet->setCellValue('A2', 'Jadwal: '.$subtitle);
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10)->getColor()->setARGB('FF475569');

        $headers = ['No', 'Nama Calon', 'NIM', 'Jumlah Pemilih', 'Persentase (%)'];
        $sheet->fromArray($headers, null, 'A4');

        $headerStyle = $sheet->getStyle('A4:E4');
        $headerStyle->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $headerStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF108A5D');
        $headerStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(4)->setRowHeight(24);

        $rowIndex = 5;
        if ($rows === []) {
            $sheet->mergeCells("A{$rowIndex}:E{$rowIndex}");
            $sheet->setCellValue("A{$rowIndex}", 'Belum ada data calon pada kategori ini.');
            $sheet->getStyle("A{$rowIndex}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $rowIndex++;
        } else {
            foreach ($rows as $idx => $item) {
                /** @var Candidate $candidate */
                $candidate = $item['candidate'];
                $sheet->setCellValue("A{$rowIndex}", $idx + 1);
                $sheet->setCellValue("B{$rowIndex}", $candidate->name);
                $sheet->setCellValueExplicit("C{$rowIndex}", $candidate->nim, DataType::TYPE_STRING);
                $sheet->setCellValue("D{$rowIndex}", (int) $item['votes_count']);
                $sheet->setCellValue("E{$rowIndex}", (float) $item['percentage']);

                $sheet->getStyle("A{$rowIndex}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("C{$rowIndex}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D{$rowIndex}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("E{$rowIndex}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("E{$rowIndex}")->getNumberFormat()->setFormatCode('0.00');
                $rowIndex++;
            }
        }

        // Total row
        $sheet->mergeCells("A{$rowIndex}:C{$rowIndex}");
        $sheet->setCellValue("A{$rowIndex}", 'Total Pemilih');
        $sheet->setCellValue("D{$rowIndex}", $totalVotes);
        $sheet->setCellValue("E{$rowIndex}", $totalVotes > 0 ? 100.0 : 0.0);

        $totalStyle = $sheet->getStyle("A{$rowIndex}:E{$rowIndex}");
        $totalStyle->getFont()->setBold(true);
        $totalStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFECFDF5');
        $sheet->getStyle("A{$rowIndex}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("D{$rowIndex}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("E{$rowIndex}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("E{$rowIndex}")->getNumberFormat()->setFormatCode('0.00');

        // Borders for the entire table
        $sheet->getStyle("A4:E{$rowIndex}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFD1D5DB');

        foreach (['A', 'B', 'C', 'D', 'E'] as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }
}
