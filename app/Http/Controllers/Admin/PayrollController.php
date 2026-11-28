<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\InteractsWithTables;
use App\Http\Controllers\Concerns\ResolvesMonth;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\PayrollExcelExport;
use App\Services\PayrollService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayrollController extends Controller
{
    use InteractsWithTables, ResolvesMonth;

    public function index(Request $request, PayrollService $payrollService): View
    {
        $month = $this->resolveMonth($request->query('month'));
        $employeeId = $request->integer('employee_id') ?: null;
        $search = $this->resolveSearch($request);
        $perPage = $this->resolvePerPage($request);

        $recaps = $payrollService->recapAll($month, $employeeId, $search);

        $page = Paginator::resolveCurrentPage() ?: 1;

        $paginatedRecaps = new LengthAwarePaginator(
            $recaps->forPage($page, $perPage)->values(),
            $recaps->count(),
            $perPage,
            $page,
            [
                'path' => Paginator::resolveCurrentPath(),
                'query' => $request->query(),
            ]
        );

        $employees = User::employees()->orderBy('name')->get();
        $employeeOptions = ['' => 'Semua pegawai'];

        foreach ($employees as $employee) {
            $employeeOptions[(string) $employee->id] = $employee->name
                .($employee->employee_code ? ' · '.$employee->employee_code : '');
        }

        return view('admin.payroll.index', [
            'recaps' => $paginatedRecaps,
            'grandTotals' => $payrollService->grandTotals($recaps),
            'employees' => $employees,
            'employeeOptions' => $employeeOptions,
            'employeeId' => $employeeId,
            'search' => $search,
            'perPage' => $perPage,
            'month' => $month,
            'monthValue' => $this->monthInputValue($month),
        ]);
    }

    public function show(Request $request, User $employee, PayrollService $payrollService): View
    {
        abort_unless($employee->isEmployee(), 404);

        $month = $this->resolveMonth($request->query('month'));
        $recap = $payrollService->recap($employee, $month);
        $search = $this->resolveSearch($request);
        $perPage = $this->resolvePerPage($request);

        $rows = $recap['rows']
            ->filter(function (array $row) use ($search) {
                if ($search === '') {
                    return true;
                }

                $attendance = $row['attendance'];
                $haystack = strtolower(implode(' ', [
                    $attendance->work_date->format('Y-m-d'),
                    $attendance->work_date->translatedFormat('l'),
                    (string) $attendance->note,
                ]));

                return str_contains($haystack, strtolower($search));
            })
            ->values();

        $page = Paginator::resolveCurrentPage() ?: 1;

        $paginatedRows = new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            [
                'path' => Paginator::resolveCurrentPath(),
                'query' => $request->query(),
            ]
        );

        return view('admin.payroll.show', [
            'recap' => $recap,
            'rows' => $paginatedRows,
            'search' => $search,
            'perPage' => $perPage,
            'month' => $month,
            'monthValue' => $this->monthInputValue($month),
        ]);
    }

    public function export(Request $request, PayrollService $payrollService): StreamedResponse
    {
        $month = $this->resolveMonth($request->query('month'));
        $employeeId = $request->integer('employee_id') ?: null;
        $recaps = $payrollService->recapAll($month, $employeeId, $request->query('search'));

        $filename = 'rekap-gaji-'.$month->format('Y-m').'.csv';

        return response()->streamDownload(function () use ($recaps) {
            $handle = fopen('php://output', 'w');

            // BOM agar Excel membaca UTF-8 dengan benar.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Nama', 'Kode Pegawai', 'Jabatan', 'Skema Gaji', 'Hari Masuk', 'Total Jam Kerja',
                'Jam Lembur', 'Gaji Pokok', 'Upah Lembur', 'Total Gaji',
            ]);

            foreach ($recaps as $recap) {
                $employee = $recap['employee'];
                $totals = $recap['totals'];
                $setting = $recap['setting'];

                fputcsv($handle, [
                    $employee->name,
                    $employee->employee_code,
                    $employee->position,
                    $setting->modeLabel(),
                    $totals['days'],
                    decimal_hours($totals['worked_minutes']),
                    decimal_hours($totals['overtime_minutes']),
                    $totals['base_pay'],
                    $totals['overtime_pay'],
                    $totals['total_pay'],
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Unduh rekap gaji bulanan sebagai berkas Excel (.xlsx).
     */
    public function exportExcel(Request $request, PayrollService $payrollService, PayrollExcelExport $excelExport): BinaryFileResponse
    {
        $month = $this->resolveMonth($request->query('month'));
        $employeeId = $request->integer('employee_id') ?: null;
        $recaps = $payrollService->recapAll($month, $employeeId, $request->query('search'));

        return $excelExport->download($recaps, $month);
    }
}
