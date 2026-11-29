<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\InteractsWithTables;
use App\Http\Controllers\Concerns\ResolvesMonth;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\SalarySetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    use InteractsWithTables, ResolvesMonth;

    public function index(Request $request): View
    {
        $month = $this->resolveMonth($request->query('month'));
        $employeeId = $request->integer('employee_id') ?: null;
        $search = $this->resolveSearch($request);
        $perPage = $this->resolvePerPage($request);
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();

        $filtered = Attendance::query()
            ->with(['user', 'user.salarySetting', 'geotags'])
            ->whereBetween('work_date', [
                $start->copy()->startOfDay()->toDateTimeString(),
                $end->copy()->endOfDay()->toDateTimeString(),
            ])
            ->when($employeeId, fn ($query) => $query->where('user_id', $employeeId))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('note', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($query) use ($search) {
                            $query->where('name', 'like', "%{$search}%")
                                ->orWhere('employee_code', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            });

        $attendances = (clone $filtered)
            ->orderByDesc('work_date')
            ->orderByDesc('check_in_at')
            ->paginate($perPage)
            ->withQueryString();

        $monthAttendances = (clone $filtered)->get();

        $summary = [
            'days' => $monthAttendances->count(),
            'worked_minutes' => (int) $monthAttendances->sum('worked_minutes'),
            'overtime_minutes' => (int) $monthAttendances->sum(function (Attendance $attendance) {
                $setting = $attendance->user?->salarySetting ?? SalarySetting::fallback();

                return $attendance->overtimeMinutes($setting);
            }),
        ];

        $employees = User::employees()->orderBy('name')->get();
        $employeeOptions = ['' => 'Semua pegawai'];

        foreach ($employees as $employee) {
            $employeeOptions[(string) $employee->id] = $employee->name
                .($employee->employee_code ? ' · '.$employee->employee_code : '');
        }

        return view('admin.attendances.index', [
            'attendances' => $attendances,
            'employees' => $employees,
            'employeeOptions' => $employeeOptions,
            'employeeId' => $employeeId,
            'search' => $search,
            'perPage' => $perPage,
            'month' => $month,
            'monthValue' => $this->monthInputValue($month),
            'summary' => $summary,
        ]);
    }

    /**
     * Hapus banyak catatan absensi sekaligus (bulk delete).
     *
     * Foto absen masuk & pulang ikut dihapus dari penyimpanan agar tidak
     * menyisakan berkas yatim.
     */
    public function destroyMany(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:attendances,id'],
        ], [
            'ids.required' => 'Pilih minimal satu catatan absensi yang akan dihapus.',
            'ids.array' => 'Format pilihan absensi tidak valid.',
            'ids.min' => 'Pilih minimal satu catatan absensi yang akan dihapus.',
            'ids.*.integer' => 'ID absensi tidak valid.',
            'ids.*.exists' => 'Sebagian catatan absensi sudah tidak tersedia.',
        ]);

        $attendances = Attendance::query()
            ->whereKey($data['ids'])
            ->get();

        $photos = $attendances
            ->flatMap(fn (Attendance $attendance) => [$attendance->check_in_photo, $attendance->check_out_photo])
            ->filter()
            ->values()
            ->all();

        $deleted = Attendance::query()->whereKey($attendances->modelKeys())->delete();

        if ($photos !== []) {
            Storage::disk('public')->delete($photos);
        }

        return back()->with('success', sprintf(
            '%d catatan absensi berhasil dihapus%s.',
            $deleted,
            $photos !== [] ? ' beserta fotonya' : ''
        ));
    }
}
