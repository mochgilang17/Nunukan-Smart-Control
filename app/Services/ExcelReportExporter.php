<?php

namespace App\Services;

use App\Models\Survey;
use App\Models\Team;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExcelReportExporter
{
    /**
     * @param  array<string, mixed>  $data
     * @param  array{period: int, category: string, team_id: ?int}  $filters
     */
    public function download(array $data, array $filters)
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator('Nunukan Smart Control')
            ->setTitle('Laporan Monitoring BPS Kabupaten Nunukan');

        $this->buildSummarySheet($spreadsheet->getActiveSheet(), $data, $filters);
        $this->buildTeamSheet($spreadsheet->createSheet(), $data, $filters);
        $this->buildSurveySheet($spreadsheet->createSheet(), $data, $filters);

        $spreadsheet->setActiveSheetIndex(0);

        $directory = storage_path('app/temp');
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $filename = 'Laporan-Monitoring-'.$filters['period'].'-'.now()->format('Ymd-His').'.xlsx';
        $path = $directory.DIRECTORY_SEPARATOR.$filename;

        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $filters
     */
    private function buildSummarySheet($sheet, array $data, array $filters): void
    {
        $sheet->setTitle('Ringkasan');
        $sheet->mergeCells('A1:D1');
        $sheet->setCellValue('A1', 'LAPORAN MONITORING KEGIATAN SURVEI');
        $sheet->mergeCells('A2:D2');
        $sheet->setCellValue('A2', 'BPS Kabupaten Nunukan');
        $sheet->getStyle('A1:A2')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A2')->getFont()->setSize(11)->setColor(new Color('FF52606D'));

        $rows = [
            ['Periode', (string) $filters['period']],
            ['Jenis Kegiatan', $filters['category'] === 'all' ? 'Semua jenis' : (Survey::CATEGORIES[$filters['category']] ?? $filters['category'])],
            ['Tim', $filters['team_id'] ? (Team::find($filters['team_id'])?->name ?? '-') : 'Semua tim'],
            ['Total Target', (float) $data['targetTotal']],
            ['Total Realisasi', (float) $data['realizationTotal']],
            ['Capaian Keseluruhan', $data['achievement'] / 100],
            ['Kegiatan Selesai', $data['completed']->count()],
            ['Kegiatan Terlambat', $data['late']->count()],
            ['Dicetak Pada', id_datetime(now())],
        ];

        $row = 4;
        foreach ($rows as [$label, $value]) {
            $sheet->setCellValue('A'.$row, $label);
            $sheet->setCellValue('B'.$row, $value);
            $sheet->getStyle('A'.$row)->getFont()->setBold(true);

            if ($label === 'Capaian Keseluruhan') {
                $sheet->getStyle('B'.$row)->getNumberFormat()->setFormatCode('0.00%');
            } elseif (in_array($label, ['Total Target', 'Total Realisasi'], true)) {
                $sheet->getStyle('B'.$row)->getNumberFormat()->setFormatCode('#,##0.00');
            }

            $row++;
        }

        $sheet->getColumnDimension('A')->setWidth(28);
        $sheet->getColumnDimension('B')->setWidth(45);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $filters
     */
    private function buildTeamSheet($sheet, array $data, array $filters): void
    {
        $sheet->setTitle('Rekap Tim');

        $headers = ['Peringkat', 'Tim', 'Ketua Tim', 'Jumlah Kegiatan', 'Target', 'Realisasi', 'Capaian (%)', 'SPS', 'Status Kinerja'];
        $this->writeHeader($sheet, $headers);

        $rank = 0;
        $row = 2;

        foreach ($data['results'] as $result) {
            $rank = $result['eligible'] ? $rank + 1 : $rank;

            $sheet->fromArray([
                $result['eligible'] ? $rank : '-',
                $result['team']->name,
                $result['team']->leader?->name ?? '-',
                $result['surveys_count'],
                $result['target_total'],
                $result['realization_total'],
                ($result['achievement'] ?? 0) / 100,
                $result['sps'],
                $result['status_label'],
            ], null, 'A'.$row);

            $sheet->getStyle('E'.$row.':F'.$row)->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->getStyle('G'.$row)->getNumberFormat()->setFormatCode('0.00%');
            $sheet->getStyle('H'.$row)->getNumberFormat()->setFormatCode('0.00');
            $row++;
        }

        $this->formatSheet($sheet, 'A1:I'.max(1, $row - 1), count($headers));
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $filters
     */
    private function buildSurveySheet($sheet, array $data, array $filters): void
    {
        $sheet->setTitle('Daftar Kegiatan');

        $headers = ['Kode', 'Nama Kegiatan', 'Tim', 'Jenis', 'Periode', 'Target', 'Satuan', 'Realisasi', 'Capaian (%)', 'Mulai', 'Deadline', 'Status'];
        $this->writeHeader($sheet, $headers);

        $row = 2;
        foreach ($data['surveys'] as $survey) {
            $sheet->fromArray([
                $survey->code,
                $survey->name,
                $survey->team?->name ?? '-',
                Survey::CATEGORIES[$survey->category] ?? $survey->category,
                $survey->period,
                (float) $survey->target,
                $survey->unit,
                (float) $survey->realisasi,
                $survey->progress_percent / 100,
                id_date($survey->start_date),
                id_date($survey->deadline),
                $survey->display_status_label,
            ], null, 'A'.$row);

            $sheet->getStyle('F'.$row)->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->getStyle('H'.$row)->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->getStyle('I'.$row)->getNumberFormat()->setFormatCode('0.00%');
            $row++;
        }

        $this->formatSheet($sheet, 'A1:L'.max(1, $row - 1), count($headers));
    }

    /**
     * @param  array<int, string>  $headers
     */
    private function writeHeader($sheet, array $headers): void
    {
        $sheet->fromArray($headers, null, 'A1');
        $lastColumn = chr(64 + count($headers));

        $sheet->getStyle('A1:'.$lastColumn.'1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '145C9E']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->freezePane('A2');
    }

    private function formatSheet($sheet, string $range, int $columns): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DDE3EA']],
            ],
            'font' => ['size' => 10],
            'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
        ]);

        foreach (range(1, $columns) as $index) {
            $sheet->getColumnDimensionByColumn($index)->setWidth($index === 2 ? 48 : 18);
        }

        $sheet->getStyle('A2:A'.$sheet->getHighestRow())->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }
}
