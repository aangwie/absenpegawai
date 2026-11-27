<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\SalarySetting;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class PayrollService
{
    /**
     * Rekap gaji satu pegawai untuk satu bulan.
     *
     * Aturan: jam kerja normal dibatasi 8 jam/hari (dapat diatur), lembur baru
     * dihitung setelah melewati batas 9 jam/hari. Hari dengan jam kerja kurang
     * dari 8 jam dibayar prorata berdasarkan tarif per jam.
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

        $attendances = $employee->attendances()
            ->forMonth($month)
            ->whereNotNull('check_out_at')
            ->orderBy('work_date')
            ->get();

        $rows = $attendances->map(function (Attendance $attendance) use ($setting, $month) {
            $normalMinutes = $attendance->normalMinutes($setting);
            $overtimeMinutes = $attendance->overtimeMinutes($setting);
            $basePay = $setting->basePay($attendance->worked_minutes, $month);
            $overtimePay = $setting->overtimePay($overtimeMinutes);

            return [
                'attendance' => $attendance,
                'normal_minutes' => $normalMinutes,
                'overtime_minutes' => $overtimeMinutes,
                'base_pay' => $basePay,
                'overtime_pay' => $overtimePay,
                'total_pay' => round($basePay + $overtimePay, 2),
            ];
        });

        $totals = [
            'days' => $rows->count(),
            'worked_minutes' => (int) $rows->sum(fn (array $row) => $row['attendance']->worked_minutes),
            'normal_minutes' => (int) $rows->sum('normal_minutes'),
            'overtime_minutes' => (int) $rows->sum('overtime_minutes'),
            'base_pay' => round((float) $rows->sum('base_pay'), 2),
            'overtime_pay' => round((float) $rows->sum('overtime_pay'), 2),
        ];
        $totals['total_pay'] = round($totals['base_pay'] + $totals['overtime_pay'], 2);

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
