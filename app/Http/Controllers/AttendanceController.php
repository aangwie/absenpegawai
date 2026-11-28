<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\InteractsWithTables;
use App\Models\Attendance;
use App\Models\SalarySetting;
use App\Rules\AttendancePhoto;
use App\Support\AttendanceSchedule;
use App\Support\PhotoStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    use InteractsWithTables;

    public function index(Request $request): View
    {
        $user = $request->user();
        $today = Carbon::today();
        $now = now();
        $setting = $user->salarySetting ?? SalarySetting::fallback();
        $workHours = max(1, (int) $setting->work_hours_per_day);
        $search = $this->resolveSearch($request);
        $perPage = $this->resolvePerPage($request);

        $todayAttendance = Attendance::findForToday($user);
        $todayOvertimeRequest = $user->overtimeRequests()
            ->whereDate('requested_date', $today->toDateString())
            ->first();
        $canCheckInWindow = AttendanceSchedule::isWithinCheckIn($now);
        $canCheckOutWindow = AttendanceSchedule::isWithinCheckOut($now);

        $checkOutAvailableAt = $todayAttendance && ! $todayAttendance->isComplete()
            ? $todayAttendance->checkOutAvailableAt($workHours)
            : null;

        if ($checkOutAvailableAt) {
            $windowStart = AttendanceSchedule::startOfWindow($today, AttendanceSchedule::checkOutStart());

            if ($windowStart->greaterThan($checkOutAvailableAt)) {
                $checkOutAvailableAt = $windowStart;
            }
        }

        $canCheckOut = $todayAttendance
            && ! $todayAttendance->isComplete()
            && $checkOutAvailableAt !== null
            && $now->greaterThanOrEqualTo($checkOutAvailableAt)
            && $canCheckOutWindow;

        $checkOutRemainingMinutes = $checkOutAvailableAt
            ? max(0, (int) ceil($now->diffInMinutes($checkOutAvailableAt, false)))
            : 0;

        $checkOutWindowEndAt = AttendanceSchedule::startOfWindow($today, AttendanceSchedule::checkOutEnd());

        if (AttendanceSchedule::checkOutEnd() <= AttendanceSchedule::checkOutStart()) {
            $checkOutWindowEndAt->addDay();
        }

        $monthAttendances = $user->attendances()
            ->forMonth($today)
            ->get();

        $attendances = $user->attendances()
            ->forMonth($today)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('note', 'like', "%{$search}%")
                        ->orWhere('work_date', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('work_date')
            ->paginate($perPage)
            ->withQueryString();

        return view('pegawai.attendance', [
            'today' => $today,
            'todayAttendance' => $todayAttendance,
            'todayOvertimeRequest' => $todayOvertimeRequest,
            'setting' => $setting,
            'workHours' => $workHours,
            'checkOutAvailableAt' => $checkOutAvailableAt,
            'canCheckOut' => $canCheckOut,
            'canCheckInWindow' => $canCheckInWindow,
            'canCheckOutWindow' => $canCheckOutWindow,
            'checkInWindow' => AttendanceSchedule::checkInLabel(),
            'checkOutWindow' => AttendanceSchedule::checkOutLabel(),
            'checkOutWindowEndAt' => $checkOutWindowEndAt,
            'checkOutRemainingMinutes' => $checkOutRemainingMinutes,
            'attendances' => $attendances,
            'search' => $search,
            'perPage' => $perPage,
            'monthDays' => $monthAttendances->count(),
            'monthWorkedMinutes' => (int) $monthAttendances->sum('worked_minutes'),
            'monthOvertimeMinutes' => (int) $monthAttendances->sum(fn (Attendance $attendance) => $attendance->overtimeMinutes($setting)),
        ]);
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $request->validate([
            'photo' => ['required', 'file', new AttendancePhoto('Foto absen masuk')],
        ], [
            'photo.required' => 'Foto absen masuk wajib diambil.',
            'photo.file' => 'Foto absen masuk gagal diunggah. Silakan ambil foto ulang.',
        ]);

        $user = $request->user();
        $today = Carbon::today();
        $now = now();

        if (Attendance::findForToday($user)) {
            return back()->with('error', 'Anda sudah absen masuk hari ini.');
        }

        if (! AttendanceSchedule::isWithinCheckIn($now)) {
            return back()->with('error', 'Absen masuk hanya dapat dilakukan pukul '.AttendanceSchedule::checkInLabel().'.');
        }

        if ($today->isSunday() && ! $user->approvedOvertimeRequestFor($today)) {
            return back()->with('error', 'Hari Minggu adalah hari libur. Ajukan lembur dan tunggu persetujuan admin sebelum absen.');
        }

        $photo = $request->file('photo');
        $photoPath = PhotoStorage::store($photo, 'attendance/'.$today->format('Y/m'));

        Attendance::create([
            'user_id' => $user->id,
            'work_date' => $today->toDateString(),
            'check_in_at' => $now,
            'check_in_photo' => $photoPath,
        ]);

        return redirect()->route('pegawai.absensi')->with('success', 'Absen masuk berhasil dicatat pada '.$now->format('H:i').'.');
    }

    public function checkOut(Request $request): RedirectResponse
    {
        $attendance = Attendance::findForToday($request->user());

        if (! $attendance) {
            return back()->with('error', 'Anda belum absen masuk hari ini.');
        }

        if ($attendance->isComplete()) {
            return back()->with('error', 'Anda sudah absen pulang hari ini.');
        }

        $setting = $request->user()->salarySetting ?? SalarySetting::fallback();
        $workHours = max(1, (int) $setting->work_hours_per_day);
        $availableAt = $attendance->checkOutAvailableAt($workHours);
        $now = now();

        if (! AttendanceSchedule::isWithinCheckOut($now)) {
            return back()->with('error', 'Absen pulang hanya dapat dilakukan pukul '.AttendanceSchedule::checkOutLabel().'.');
        }

        if ($now->lessThan($availableAt)) {
            return back()->with('error', sprintf(
                'Absen pulang baru bisa dilakukan pukul %s (%s lagi).',
                $availableAt->format('H:i'),
                duration_label($attendance->minutesUntilCheckOut($workHours))
            ));
        }

        $request->validate([
            'photo' => ['required', 'file', new AttendancePhoto('Foto absen pulang')],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'photo.required' => 'Foto absen pulang wajib diambil.',
            'photo.file' => 'Foto absen pulang gagal diunggah. Silakan ambil foto ulang.',
            'note.max' => 'Catatan maksimal 255 karakter.',
        ]);

        $checkOutAt = now();
        $photo = $request->file('photo');
        $photoPath = PhotoStorage::store($photo, 'attendance/'.$checkOutAt->format('Y/m'));
        $workedMinutes = Attendance::calculateWorkedMinutes($attendance->check_in_at, $checkOutAt);

        $attendance->update([
            'check_out_at' => $checkOutAt,
            'check_out_photo' => $photoPath,
            'worked_minutes' => $workedMinutes,
            'note' => $request->input('note'),
        ]);

        // Sesi lembur yang masih berjalan ikut berakhir saat absen pulang.
        $overtimeRequest = $request->user()->approvedOvertimeRequestFor($attendance->work_date);

        if ($overtimeRequest && ! $overtimeRequest->hasSessionEnded()) {
            $overtimeRequest->endSession($checkOutAt);
        }

        $overtimeMinutes = $attendance->overtimeMinutes($setting);

        return redirect()->route('pegawai.absensi')->with('success', sprintf(
            'Absen pulang berhasil. Durasi kerja %s%s.',
            duration_label($workedMinutes),
            $overtimeMinutes > 0 ? ', lembur '.duration_label($overtimeMinutes) : ''
        ));
    }
}
