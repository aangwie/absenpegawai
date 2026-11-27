<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\InteractsWithTables;
use App\Models\Attendance;
use App\Models\SalarySetting;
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
        $setting = $user->salarySetting ?? SalarySetting::fallback();
        $workHours = max(1, (int) $setting->work_hours_per_day);
        $search = $this->resolveSearch($request);
        $perPage = $this->resolvePerPage($request);

        $todayAttendance = Attendance::findForToday($user);
        $checkOutAvailableAt = $todayAttendance && ! $todayAttendance->isComplete()
            ? $todayAttendance->checkOutAvailableAt($workHours)
            : null;
        $canCheckOut = $todayAttendance?->canCheckOut($workHours) ?? false;
        $checkOutRemainingMinutes = $todayAttendance && ! $todayAttendance->isComplete()
            ? $todayAttendance->minutesUntilCheckOut($workHours)
            : 0;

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
            'todayOvertimeRequest' => $user->overtimeRequests()->whereDate('requested_date', $today->toDateString())->first(),
            'setting' => $setting,
            'workHours' => $workHours,
            'checkOutAvailableAt' => $checkOutAvailableAt,
            'canCheckOut' => $canCheckOut,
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
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'photo.required' => 'Foto absen masuk wajib diambil.',
            'photo.image' => 'File harus berupa gambar.',
            'photo.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
        ]);

        $user = $request->user();
        $today = Carbon::today();

        if (Attendance::findForToday($user)) {
            return back()->with('error', 'Anda sudah absen masuk hari ini.');
        }

        if ($today->isSunday() && ! $user->approvedOvertimeRequestFor($today)) {
            return back()->with('error', 'Hari Minggu adalah hari libur. Ajukan lembur dan tunggu persetujuan admin sebelum absen.');
        }

        $photoPath = $request->file('photo')->store('attendance/'.$today->format('Y/m'), 'public');

        Attendance::create([
            'user_id' => $user->id,
            'work_date' => $today->toDateString(),
            'check_in_at' => now(),
            'check_in_photo' => $photoPath,
        ]);

        return redirect()->route('pegawai.absensi')->with('success', 'Absen masuk berhasil dicatat pada '.now()->format('H:i').'.');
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

        if (now()->lessThan($availableAt)) {
            return back()->with('error', sprintf(
                'Absen pulang baru bisa dilakukan pukul %s (%s lagi).',
                $availableAt->format('H:i'),
                duration_label($attendance->minutesUntilCheckOut($workHours))
            ));
        }

        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'photo.required' => 'Foto absen pulang wajib diambil.',
            'photo.image' => 'File harus berupa gambar.',
            'photo.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
            'note.max' => 'Catatan maksimal 255 karakter.',
        ]);

        $checkOutAt = now();
        $photoPath = $request->file('photo')->store('attendance/'.$checkOutAt->format('Y/m'), 'public');
        $workedMinutes = Attendance::calculateWorkedMinutes($attendance->check_in_at, $checkOutAt);

        $attendance->update([
            'check_out_at' => $checkOutAt,
            'check_out_photo' => $photoPath,
            'worked_minutes' => $workedMinutes,
            'note' => $request->input('note'),
        ]);

        $overtimeMinutes = $setting->overtimeMinutes($workedMinutes);

        return redirect()->route('pegawai.absensi')->with('success', sprintf(
            'Absen pulang berhasil. Durasi kerja %s%s.',
            duration_label($workedMinutes),
            $overtimeMinutes > 0 ? ', lembur '.duration_label($overtimeMinutes) : ''
        ));
    }
}
