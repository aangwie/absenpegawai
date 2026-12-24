<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\SalarySetting;
use App\Services\PayrollService;
use App\Support\AndroidRelease;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, PayrollService $payrollService): View
    {
        $user = $request->user();
        $today = Carbon::today();
        $setting = $user->salarySetting ?? SalarySetting::fallback();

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
            $workedMinutes = $attendance?->worked_minutes ?? 0;

            return [
                'date' => $date,
                'attendance' => $attendance,
                'worked_minutes' => $workedMinutes,
                'overtime_minutes' => $attendance ? $attendance->overtimeMinutes($setting) : 0,
                'is_sunday' => $date->isSunday(),
                'has_approved_overtime' => in_array($date->toDateString(), $approvedOvertimeDates, true),
                'leave' => $approvedLeaves->first(fn (LeaveRequest $leave) => $leave->coversDate($date)),
            ];
        });

        $recap = $payrollService->recap($user, $today->copy()->startOfMonth());

        return view('pegawai.dashboard', [
            'today' => $today,
            'todayAttendance' => Attendance::findForToday($user),
            'todayOvertimeRequest' => $user->overtimeRequests()->whereDate('requested_date', $today->toDateString())->first(),
            'setting' => $setting,
            'lastSixDays' => $lastSixDays,
            'sixDayWorkedMinutes' => (int) $lastSixDays->sum('worked_minutes'),
            'sixDayOvertimeMinutes' => (int) $lastSixDays->sum('overtime_minutes'),
            'recap' => $recap,
            'pendingRequests' => $user->overtimeRequests()->pending()->count(),
            'androidRelease' => AndroidRelease::info(),
        ]);
    }
}
