<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\OvertimeRequest;
use App\Models\SalarySetting;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class PayrollService
{
    /**
     * Rekap gaji satu pegawai untuk satu bulan.
     *
     * Aturan gaji pokok:
     * - bulanan: gaji bulanan tetap, jumlah hari diabaikan
     * - mingguan: (jumlah hari masuk / 4) x gaji mingguan
     * - harian: jumlah hari masuk x gaji harian
     *
     * Hari dihitung masuk hanya jika absen masuk dan absen pulang sama-sama
     * ada. Hari Minggu tidak dihitung sebagai hari gaji pokok karena seluruh
     * jam kerjanya dibayar sebagai lembur (bila disetujui admin).
     *
     * @return array{
     *     employee: User,
     *     setting: SalarySetting,
     *     month: CarbonInterface,
     *     rows: Collection<int, array<string, mixed>>,
     *     totals: array<string, float|int>
     * }
     */
    public function recap(User $employee, CarbonInterface $month): array
    {
        $setting = $employee->salarySetting ?? SalarySetting::fallback();

        $approvedRequests = $employee->overtimeRequests()
            ->approved()
            ->whereBetween('requested_date', [
                $month->copy()->startOfMonth()->startOfDay()->toDateTimeString(),
                $month->copy()->endOfMonth()->endOfDay()->toDateTimeString(),
            ])
            ->get()
            ->keyBy(fn (OvertimeRequest $request) => $request->requested_date->toDateString());

        $attendances = $employee->attendances()
            ->forMonth($month)
            ->whereNotNull('check_in_at')
            ->whereNotNull('check_out_at')
            ->orderBy('work_date')
            ->get();

        $paidDays = $attendances
            ->filter(fn (Attendance $attendance) => ! $attendance->work_date->isSunday())
            ->count();

        $rows = $attendances->map(function (Attendance $attendance) use ($setting, $approvedRequests) {
            $approvedRequest = $approvedRequests->get($attendance->work_date->toDateString());
            $overtimeMinutes = $attendance->overtimeMinutes($setting, $approvedRequest);
            $overtimePay = $setting->overtimePay($overtimeMinutes);
            $isPaidDay = ! $attendance->work_date->isSunday();
            $basePay = $isPaidDay ? $setting->basePayPerAttendanceDay() : 0.0;

            return [
                'attendance' => $attendance,
                'approved_request' => $approvedRequest,
                'is_paid_day' => $isPaidDay,
                'normal_minutes' => $attendance->normalMinutes($setting),
                'overtime_minutes' => $overtimeMinutes,
                'base_pay' => $basePay,
                'overtime_pay' => $overtimePay,
                'total_pay' => round($basePay + $overtimePay, 2),
            ];
        });

        $basePay = $setting->basePayForDays($paidDays);
        $overtimePay = round((float) $rows->sum('overtime_pay'), 2);

        $totals = [
            'days' => $paidDays,
            'attendance_records' => $rows->count(),
            'worked_minutes' => (int) $rows->sum(fn (array $row) => $row['attendance']->worked_minutes),
            'normal_minutes' => (int) $rows->sum(fn (array $row) => $row['is_paid_day'] ? $row['normal_minutes'] : 0),
            'overtime_minutes' => (int) $rows->sum('overtime_minutes'),
            'base_pay' => $basePay,
            'overtime_pay' => $overtimePay,
            'total_pay' => round($basePay + $overtimePay, 2),
        ];

        return [
            'employee' => $employee,
            'setting' => $setting,
            'month' => $month->copy(),
            'rows' => $rows,
            'totals' => $totals,
        ];
    }

    /**
     * Rekap semua pegawai aktif untuk satu bulan.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function recapAll(CarbonInterface $month, ?int $employeeId = null, ?string $search = null): Collection
    {
        $search = trim((string) $search);

        return User::query()
            ->employees()
            ->active()
            ->with('salarySetting')
            ->when($employeeId, fn ($query) => $query->whereKey($employeeId))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('employee_code', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->get()
            ->map(fn (User $employee) => $this->recap($employee, $month));
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $recaps
     * @return array<string, float|int>
     */
    public function grandTotals(Collection $recaps): array
    {
        return [
            'employees' => $recaps->count(),
            'days' => (int) $recaps->sum(fn (array $recap) => $recap['totals']['days']),
            'worked_minutes' => (int) $recaps->sum(fn (array $recap) => $recap['totals']['worked_minutes']),
            'overtime_minutes' => (int) $recaps->sum(fn (array $recap) => $recap['totals']['overtime_minutes']),
            'base_pay' => round((float) $recaps->sum(fn (array $recap) => $recap['totals']['base_pay']), 2),
            'overtime_pay' => round((float) $recaps->sum(fn (array $recap) => $recap['totals']['overtime_pay']), 2),
            'total_pay' => round((float) $recaps->sum(fn (array $recap) => $recap['totals']['total_pay']), 2),
        ];
    }
}
