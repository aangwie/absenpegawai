<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Menyusun rekap gaji bulanan menjadi berkas Excel (.xlsx).
 */
class PayrollExcelExport
{
    /**
     * Kolom tabel rekap gaji.
     *
     * @var list<string>
     */
    private const HEADERS = [
        'No',
        'Nama Pegawai',
        'Kode',
        'Jabatan',
        'Skema Gaji',
        'Hari Masuk',
        'Total Jam Kerja',
        'Jam Lembur',
        'Gaji Pokok',
        'Upah Lembur',
        'Total Gaji',
    ];

    private const LAST_COLUMN = 'K';

    private const FIRST_DATA_ROW = 5;

    /**
     * @param  Collection<int, array<string, mixed>>  $recaps
     */
    public function build(Collection $recaps, CarbonInterface $month): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Gaji');

        $this->writeTitle($sheet, $month, $recaps->count());
        $this->writeHeader($sheet);
        $this->writeRows($sheet, $recaps);
        $this->writeTotals($sheet, $recaps);
        $this->applyLayout($sheet, self::FIRST_DATA_ROW + $recaps->count());

        return $spreadsheet;
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $recaps
     */
    public function download(Collection $recaps, CarbonInterface $month): BinaryFileResponse
    {
        $spreadsheet = $this->build($recaps, $month);
        $filename = 'rekap-gaji-'.$month->format('Y-m').'.xlsx';
        $path = tempnam(sys_get_temp_dir(), 'rekap-gaji-');

        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return response()
            ->download($path, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Judul: "Rekap Gaji Pegawai Periode Bulan <Bulan> <Tahun>".
     */
    private function writeTitle(Worksheet $sheet, CarbonInterface $month, int $employeeCount): void
    {
        $sheet->mergeCells('A1:'.self::LAST_COLUMN.'1');
        $sheet->setCellValue('A1', 'Rekap Gaji Pegawai Periode Bulan '.tanggal_indonesia($month, 'F Y'));
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 15, 'color' => ['argb' => 'FF1E293B']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        $sheet->mergeCells('A2:'.self::LAST_COLUMN.'2');
        $sheet->setCellValue('A2', sprintf(
            'Periode %s – %s · %d pegawai · Dicetak %s',
            tanggal_indonesia($month->copy()->startOfMonth(), 'j F Y'),
            tanggal_indonesia($month->copy()->endOfMonth(), 'j F Y'),
            $employeeCount,
            tanggal_indonesia(now(), 'j F Y H:i')
        ));
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['size' => 10, 'color' => ['argb' => 'FF64748B']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(18);
    }

    private function writeHeader(Worksheet $sheet): void
    {
        $row = 4;

        foreach (self::HEADERS as $index => $header) {
            $sheet->setCellValue([$index + 1, $row], $header);
        }

        $sheet->getStyle('A4:'.self::LAST_COLUMN.$row)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF1E293B'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);
        $sheet->getRowDimension($row)->setRowHeight(32);
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $recaps
     */
    private function writeRows(Worksheet $sheet, Collection $recaps): void
    {
        $row = self::FIRST_DATA_ROW;

        foreach ($recaps as $index => $recap) {
            /** @var User $employee */
            $employee = $recap['employee'];
            $totals = $recap['totals'];
            $setting = $recap['setting'];

            $sheet->setCellValue("A{$row}", $index + 1);
            $sheet->setCellValue("B{$row}", $employee->name);
            $sheet->setCellValue("C{$row}", $employee->employee_code ?: '—');
            $sheet->setCellValue("D{$row}", $employee->position ?: '—');
            $sheet->setCellValue("E{$row}", $setting->modeLabel());
            $sheet->setCellValue("F{$row}", $totals['days']);
            $sheet->setCellValue("G{$row}", decimal_hours($totals['worked_minutes']));
            $sheet->setCellValue("H{$row}", decimal_hours($totals['overtime_minutes']));
            $sheet->setCellValue("I{$row}", $totals['base_pay']);
            $sheet->setCellValue("J{$row}", $totals['overtime_pay']);
            $sheet->setCellValue("K{$row}", $totals['total_pay']);

            $row++;
        }
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $recaps
     */
    private function writeTotals(Worksheet $sheet, Collection $recaps): void
    {
        $row = self::FIRST_DATA_ROW + $recaps->count();

        $sheet->mergeCells("A{$row}:E{$row}");
        $sheet->setCellValue("A{$row}", 'TOTAL');
        $sheet->setCellValue("F{$row}", (int) $recaps->sum(fn (array $recap) => $recap['totals']['days']));
        $sheet->setCellValue("G{$row}", decimal_hours((int) $recaps->sum(fn (array $recap) => $recap['totals']['worked_minutes'])));
        $sheet->setCellValue("H{$row}", decimal_hours((int) $recaps->sum(fn (array $recap) => $recap['totals']['overtime_minutes'])));
        $sheet->setCellValue("I{$row}", round((float) $recaps->sum(fn (array $recap) => $recap['totals']['base_pay']), 2));
        $sheet->setCellValue("J{$row}", round((float) $recaps->sum(fn (array $recap) => $recap['totals']['overtime_pay']), 2));
        $sheet->setCellValue("K{$row}", round((float) $recaps->sum(fn (array $recap) => $recap['totals']['total_pay']), 2));

        $sheet->getStyle("A{$row}:".self::LAST_COLUMN.$row)->applyFromArray([
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FFF1F5F9'],
            ],
        ]);
    }

    private function applyLayout(Worksheet $sheet, int $lastRow): void
    {
        $sheet->getStyle('A4:'.self::LAST_COLUMN.$lastRow)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FFCBD5E1'],
                ],
            ],
        ]);

        $sheet->getStyle('A5:A'.$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('C5:C'.$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('F5:H'.$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->getStyle('G5:H'.$lastRow)->getNumberFormat()->setFormatCode('0.00');
        $sheet->getStyle('I5:K'.$lastRow)->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('I5:K'.$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $widths = [
            'A' => 6,
            'B' => 26,
            'C' => 14,
            'D' => 20,
            'E' => 22,
            'F' => 12,
            'G' => 16,
            'H' => 13,
            'I' => 16,
            'J' => 16,
            'K' => 18,
        ];

        foreach ($widths as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $sheet->freezePane('A'.self::FIRST_DATA_ROW);
        $sheet->setAutoFilter('A4:'.self::LAST_COLUMN.max(4, $lastRow - 1));
        $sheet->getPageSetup()
            ->setOrientation('landscape')
            ->setFitToWidth(1);
    }
}
