<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Services\PayrollService;
use App\Support\AndroidRelease;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(PayrollService $payrollService): View
    {
        $today = Carbon::today();
        $month = $today->copy()->startOfMonth();

        $recaps = $payrollService->recapAll($month);

        $pendingOvertimeCount = OvertimeRequest::pending()->count();
        $pendingLeaveCount = LeaveRequest::pending()->count();

        return view('admin.dashboard', [
            'today' => $today,
            'employeeCount' => User::employees()->active()->count(),
            'presentToday' => Attendance::whereDate('work_date', $today->toDateString())->count(),
            'pendingRequestCount' => $pendingOvertimeCount,
            'pendingLeaveCount' => $pendingLeaveCount,
            'grandTotals' => $payrollService->grandTotals($recaps),
            'recentAttendances' => Attendance::with('user')
                ->orderByDesc('work_date')
                ->orderByDesc('check_in_at')
                ->limit(6)
                ->get(),
            'pendingRequests' => OvertimeRequest::pending()
                ->with('user')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
            'allPendingRequests' => OvertimeRequest::pending()
                ->with('user')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get(),
            'androidRelease' => AndroidRelease::info(),
        ]);
    }
}
