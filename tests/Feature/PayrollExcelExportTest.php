<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\SalarySetting;
use App\Models\User;
use App\Services\PayrollExcelExport;
use App\Services\PayrollService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class PayrollExcelExportTest extends TestCase
{
    use RefreshDatabase;

    private function employee(string $name = 'Budi Santoso'): User
    {
        $employee = User::factory()->create([
            'name' => $name,
            'employee_code' => 'PGW-001',
            'position' => 'Staff Operasional',
        ]);

        $employee->salarySetting()->create([
            'pay_mode' => SalarySetting::MODE_DAILY,
            'monthly_rate' => 0,
            'weekly_rate' => 0,
            'daily_rate' => 200000,
            'overtime_rate' => 30000,
            'work_hours_per_day' => 8,
            'overtime_threshold_hours' => 9,
        ]);

        return $employee;
    }

    private function attendance(User $employee, string $date, int $workedMinutes): Attendance
    {
        $checkIn = Carbon::parse($date.' 08:00:00');

        return Attendance::create([
            'user_id' => $employee->id,
            'work_date' => $date,
            'check_in_at' => $checkIn,
            'check_out_at' => $checkIn->copy()->addMinutes($workedMinutes),
            'worked_minutes' => $workedMinutes,
        ]);
    }

    public function test_excel_title_uses_selected_month_and_year(): void
    {
        $employee = $this->employee();
        $this->attendance($employee, '2026-11-02', 480);

        $recaps = app(PayrollService::class)->recapAll(Carbon::parse('2026-11-01'));
        $sheet = app(PayrollExcelExport::class)->build($recaps, Carbon::parse('2026-11-01'))->getActiveSheet();

        $this->assertSame(
            'Rekap Gaji Pegawai Periode Bulan November 2026',
            $sheet->getCell('A1')->getValue()
        );
    }

    public function test_excel_title_follows_the_selected_month(): void
    {
        $employee = $this->employee();

        $recaps = app(PayrollService::class)->recapAll(Carbon::parse('2026-01-01'));
        $sheet = app(PayrollExcelExport::class)->build($recaps, Carbon::parse('2026-01-01'))->getActiveSheet();

        $this->assertSame(
            'Rekap Gaji Pegawai Periode Bulan Januari 2026',
            $sheet->getCell('A1')->getValue()
        );
    }

    public function test_excel_contains_header_row_and_recap_values(): void
    {
        $employee = $this->employee();
        $this->attendance($employee, '2026-11-02', 480);
        $this->attendance($employee, '2026-11-03', 480);

        $recaps = app(PayrollService::class)->recapAll(Carbon::parse('2026-11-01'));
        $sheet = app(PayrollExcelExport::class)->build($recaps, Carbon::parse('2026-11-01'))->getActiveSheet();

        $headers = [];

        foreach (range('A', 'K') as $column) {
            $headers[] = $sheet->getCell($column.'4')->getValue();
        }

        $this->assertSame([
            'No', 'Nama Pegawai', 'Kode', 'Jabatan', 'Skema Gaji', 'Hari Masuk',
            'Total Jam Kerja', 'Jam Lembur', 'Gaji Pokok', 'Upah Lembur', 'Total Gaji',
        ], $headers);

        $this->assertSame(1, $sheet->getCell('A5')->getValue());
        $this->assertSame('Budi Santoso', $sheet->getCell('B5')->getValue());
        $this->assertSame('PGW-001', $sheet->getCell('C5')->getValue());
        $this->assertSame('Staff Operasional', $sheet->getCell('D5')->getValue());
        $this->assertSame('Gaji pokok harian', $sheet->getCell('E5')->getValue());
        $this->assertSame(2, $sheet->getCell('F5')->getValue());
        $this->assertSame(16.0, (float) $sheet->getCell('G5')->getValue());
        $this->assertSame(400000.0, (float) $sheet->getCell('I5')->getValue());
        $this->assertSame(400000.0, (float) $sheet->getCell('K5')->getValue());

        $this->assertSame('TOTAL', $sheet->getCell('A6')->getValue());
        $this->assertSame(400000.0, (float) $sheet->getCell('K6')->getValue());
    }

    public function test_excel_download_produces_a_readable_xlsx_file(): void
    {
        $employee = $this->employee();
        $this->attendance($employee, '2026-11-02', 480);

        $recaps = app(PayrollService::class)->recapAll(Carbon::parse('2026-11-01'));
        $response = app(PayrollExcelExport::class)->download($recaps, Carbon::parse('2026-11-01'));
        $path = $response->getFile()->getPathname();

        $this->assertStringContainsString(
            'rekap-gaji-2026-11.xlsx',
            (string) $response->headers->get('content-disposition')
        );

        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();

        $this->assertSame(
            'Rekap Gaji Pegawai Periode Bulan November 2026',
            $sheet->getCell('A1')->getValue()
        );
        $this->assertSame('Budi Santoso', $sheet->getCell('B5')->getValue());

        $spreadsheet->disconnectWorksheets();
        @unlink($path);
    }

    public function test_admin_can_download_excel_recap(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = $this->employee();
        $this->attendance($employee, '2026-11-02', 480);

        $this->actingAs($admin)
            ->get(route('admin.payroll.export-excel', ['month' => '2026-11']))
            ->assertOk()
            ->assertDownload('rekap-gaji-2026-11.xlsx');
    }

    public function test_payroll_page_shows_excel_and_csv_export_buttons(): void
    {
        $admin = User::factory()->admin()->create();
        $this->employee();

        $this->actingAs($admin)
            ->get(route('admin.payroll.index', ['month' => '2026-11']))
            ->assertOk()
            ->assertSee('Export Excel')
            ->assertSee('Export CSV');
    }

    public function test_employee_cannot_download_excel_recap(): void
    {
        $employee = User::factory()->create();

        $this->actingAs($employee)
            ->get(route('admin.payroll.export-excel', ['month' => '2026-11']))
            ->assertForbidden();
    }
}
