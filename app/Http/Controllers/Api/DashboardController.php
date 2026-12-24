<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AttendanceResource;
use App\Http\Resources\OvertimeRequestResource;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\SalarySetting;
use App\Services\PayrollService;
use App\Support\AttendanceSchedule;
use App\Support\Geofence;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    /**
     * Ringkasan beranda aplikasi Android: status absen hari ini, jendela
     * absensi, rekap enam hari terakhir, dan rekap gaji bulan berjalan.
     */
    public function __invoke(Request $request, PayrollService $payrollService): JsonResponse
    {
        $user = $request->user();
        $today = Carbon::today();
        $now = now();
        $setting = $user->salarySetting ?? SalarySetting::fallback();
        $workHours = max(1, (int) $setting->work_hours_per_day);

        $todayAttendance = Attendance::findForToday($user);

        if ($todayAttendance) {
            $todayAttendance->load('geotags');
        }
        $todayOvertimeRequest = $user->overtimeRequests()
            ->whereDate('requested_date', $today->toDateString())
            ->first();

        $startDate = $today->copy()->subDays(5);
        $attendances = $user->attendances()
            ->betweenDates($startDate, $today)
            ->get()
            ->keyBy(fn (Attendance $attendance) => $attendance->work_date->toDateString());

        $approvedOvertimeDates = $user->overtimeRequests()
            ->approved()
            ->whereBetween('requested_date', [$startDate->toDateString(), $today->toDateString()])
            ->get()
            ->map(fn (OvertimeRequest $overtime) => $overtime->requested_date->toDateString())
            ->all();

        $approvedLeaves = $user->leaveRequests()
            ->approved()
            ->overlapping($startDate, $today)
            ->get();

        $lastSixDays = collect(range(5, 0))->map(function (int $daysAgo) use ($today, $attendances, $approvedOvertimeDates, $approvedLeaves, $setting) {
            $date = $today->copy()->subDays($daysAgo);
            $attendance = $attendances->get($date->toDateString());
            $leave = $approvedLeaves->first(fn (LeaveRequest $item) => $item->coversDate($date));

            return [
                'date' => $date->toDateString(),
                'date_label' => tanggal_indonesia($date, 'D, j M'),
                'check_in_time' => $attendance?->check_in_at?->format('H:i'),
                'check_out_time' => $attendance?->check_out_at?->format('H:i'),
                'worked_minutes' => (int) ($attendance?->worked_minutes ?? 0),
                'worked_label' => duration_label($attendance?->worked_minutes ?? 0),
                'overtime_minutes' => $attendance ? $attendance->overtimeMinutes($setting) : 0,
                'is_sunday' => $date->isSunday(),
                'has_approved_overtime' => in_array($date->toDateString(), $approvedOvertimeDates, true),
                'leave_type' => $leave?->type,
                'leave_label' => $leave?->typeLabel(),
            ];
        })->values();

        // Jumlah ijin pegawai untuk kartu beranda Android: hari ijin/sakit/cuti
        // yang sudah disetujui pada bulan berjalan + pengajuan yang masih
        // menunggu persetujuan admin.
        $monthStart = $today->copy()->startOfMonth()->startOfDay();
        $monthEnd = $today->copy()->endOfMonth()->startOfDay();

        $leaveDays = $user->leaveRequests()
            ->approved()
            ->overlapping($monthStart, $monthEnd)
            ->get()
            ->sum(function (LeaveRequest $leave) use ($monthStart, $monthEnd): int {
                $start = $leave->start_date->copy()->startOfDay();
                $end = $leave->end_date->copy()->startOfDay();

                // Ijin yang melewati batas bulan hanya dihitung pada hari yang
                // jatuh di bulan berjalan agar tidak terhitung ganda.
                if ($start->lessThan($monthStart)) {
                    $start = $monthStart->copy();
                }

                if ($end->greaterThan($monthEnd)) {
                    $end = $monthEnd->copy();
                }

                return $start->greaterThan($end) ? 0 : (int) $start->diffInDays($end) + 1;
            });

        $pendingLeaves = $user->leaveRequests()->pending()->count();

        $recap = $payrollService->recap($user, $today->copy()->startOfMonth());

        return response()->json([
            'today' => $today->toDateString(),
            'today_label' => tanggal_indonesia($today, 'l, j F Y'),
            'server_time' => $now->toIso8601String(),
            'schedule' => [
                'check_in_window' => AttendanceSchedule::checkInLabel(),
                'check_out_window' => AttendanceSchedule::checkOutLabel($workHours),
                'check_out_end' => AttendanceSchedule::checkOutEnd(),
                'can_check_in' => AttendanceSchedule::isWithinCheckIn($now),
                'can_check_out_window' => AttendanceSchedule::isWithinCheckOut($now),
                'work_hours_per_day' => $workHours,
            ],
            'geofence' => Geofence::payload(),
            'today_attendance' => $todayAttendance ? new AttendanceResource($todayAttendance) : null,
            'today_overtime_request' => $todayOvertimeRequest
                ? new OvertimeRequestResource($todayOvertimeRequest)
                : null,
            'last_six_days' => $lastSixDays,
            'six_day_worked_minutes' => (int) $lastSixDays->sum('worked_minutes'),
            'six_day_worked_label' => duration_label($lastSixDays->sum('worked_minutes')),
            'six_day_overtime_minutes' => (int) $lastSixDays->sum('overtime_minutes'),
            'six_day_overtime_label' => duration_label($lastSixDays->sum('overtime_minutes')),
            'pending_requests' => $user->overtimeRequests()->pending()->count(),
            'pending_leaves' => $pendingLeaves,
            'month_recap' => [
                'month' => $recap['month']->format('Y-m'),
                'month_label' => tanggal_indonesia($recap['month'], 'F Y'),
                'days' => $recap['totals']['days'],
                'worked_minutes' => $recap['totals']['worked_minutes'],
                'worked_label' => duration_label($recap['totals']['worked_minutes']),
                'overtime_minutes' => $recap['totals']['overtime_minutes'],
                'overtime_label' => duration_label($recap['totals']['overtime_minutes']),
                'leave_days' => (int) $leaveDays,
                'leave_pending' => $pendingLeaves,
                // Nominal upah sengaja tidak dikirim: pegawai tidak boleh
                // melihat estimasi upah dari aplikasi Android.
            ],
        ]);
    }
}
