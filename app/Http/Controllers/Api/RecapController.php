<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AttendanceResource;
use App\Services\PayrollService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class RecapController extends Controller
{
    /**
     * Rekap kehadiran pegawai untuk satu bulan.
     *
     * Nominal upah (gaji pokok, upah lembur, total) sengaja **tidak** dikirim:
     * aplikasi Android hanya menampilkan rekap kehadiran, bukan penggajian.
     */
    public function __invoke(Request $request, PayrollService $payrollService): JsonResponse
    {
        $data = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $month = isset($data['month'])
            ? Carbon::createFromFormat('Y-m', $data['month'])->startOfMonth()
            : Carbon::today()->startOfMonth();

        $user = $request->user();
        $recap = $payrollService->recap($user, $month);

        $rows = collect($recap['rows'])->map(fn (array $row) => [
            'attendance' => new AttendanceResource($row['attendance']),
            'approved_request' => $row['approved_request'] ? [
                'id' => $row['approved_request']->id,
                'approved_hours' => (float) $row['approved_request']->approved_hours,
            ] : null,
            'is_paid_day' => $row['is_paid_day'],
            'normal_minutes' => $row['normal_minutes'],
            'normal_label' => duration_label($row['normal_minutes']),
            'overtime_minutes' => $row['overtime_minutes'],
            'overtime_label' => duration_label($row['overtime_minutes']),
        ])->values();

        return response()->json([
            'month' => $month->format('Y-m'),
            'month_label' => tanggal_indonesia($month, 'F Y'),
            'totals' => [
                'days' => $recap['totals']['days'],
                'attendance_records' => $recap['totals']['attendance_records'],
                'worked_minutes' => $recap['totals']['worked_minutes'],
                'worked_label' => duration_label($recap['totals']['worked_minutes']),
                'normal_minutes' => $recap['totals']['normal_minutes'],
                'normal_label' => duration_label($recap['totals']['normal_minutes']),
                'overtime_minutes' => $recap['totals']['overtime_minutes'],
                'overtime_label' => duration_label($recap['totals']['overtime_minutes']),
            ],
            'rows' => $rows,
            'pending_requests' => $user->overtimeRequests()->pending()->count(),
        ]);
    }
}
