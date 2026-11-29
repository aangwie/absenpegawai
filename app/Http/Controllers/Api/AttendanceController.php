<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AttendanceResource;
use App\Models\Attendance;
use App\Models\Geotag;
use App\Models\SalarySetting;
use App\Rules\AttendancePhoto;
use App\Support\AttendanceSchedule;
use App\Support\PhotoGeotag;
use App\Support\PhotoStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    /**
     * Daftar absensi pegawai pada bulan tertentu.
     */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $month = isset($data['month'])
            ? Carbon::createFromFormat('Y-m', $data['month'])->startOfMonth()
            : Carbon::today()->startOfMonth();

        $attendances = $request->user()->attendances()
            ->forMonth($month)
            ->with('geotags')
            ->orderByDesc('work_date')
            ->get();

        return response()->json([
            'month' => $month->format('Y-m'),
            'month_label' => tanggal_indonesia($month, 'F Y'),
            'summary' => [
                'records' => $attendances->count(),
                'complete_records' => $attendances->filter(fn (Attendance $attendance) => $attendance->isComplete())->count(),
                'worked_minutes' => (int) $attendances->sum('worked_minutes'),
                'worked_label' => duration_label($attendances->sum('worked_minutes')),
            ],
            'data' => AttendanceResource::collection($attendances),
        ]);
    }

    /**
     * Status absen hari ini beserta kelayakan tombol absen masuk/pulang.
     */
    public function today(Request $request): JsonResponse
    {
        $user = $request->user();
        $today = Carbon::today();
        $now = now();
        $setting = $user->salarySetting ?? SalarySetting::fallback();
        $workHours = max(1, (int) $setting->work_hours_per_day);

        $attendance = Attendance::findForToday($user);

        if ($attendance) {
            $attendance->load('geotags');
        }

        $approvedOvertime = $user->approvedOvertimeRequestFor($today);

        $checkOutAvailableAt = null;
        $canCheckOut = false;
        $remainingMinutes = 0;

        if ($attendance && ! $attendance->isComplete()) {
            $checkOutAvailableAt = $attendance->checkOutAvailableAt($workHours);
            $windowStart = AttendanceSchedule::startOfWindow($today, AttendanceSchedule::checkOutStart());

            if ($windowStart->greaterThan($checkOutAvailableAt)) {
                $checkOutAvailableAt = $windowStart;
            }

            $canCheckOut = $now->greaterThanOrEqualTo($checkOutAvailableAt)
                && AttendanceSchedule::isWithinCheckOut($now);

            $remainingMinutes = max(0, (int) ceil($now->diffInMinutes($checkOutAvailableAt, false)));
        }

        return response()->json([
            'today' => $today->toDateString(),
            'today_label' => tanggal_indonesia($today, 'l, j F Y'),
            'server_time' => $now->toIso8601String(),
            'is_sunday' => $today->isSunday(),
            'has_approved_overtime' => $approvedOvertime !== null,
            'attendance' => $attendance ? new AttendanceResource($attendance) : null,
            'schedule' => [
                'check_in_window' => AttendanceSchedule::checkInLabel(),
                'check_out_window' => AttendanceSchedule::checkOutLabel(),
                'work_hours_per_day' => $workHours,
            ],
            'can_check_in' => ! $attendance
                && AttendanceSchedule::isWithinCheckIn($now)
                && (! $today->isSunday() || $approvedOvertime !== null),
            'can_check_out' => $canCheckOut,
            'check_out_available_at' => $checkOutAvailableAt?->toIso8601String(),
            'check_out_remaining_minutes' => $remainingMinutes,
            'check_out_remaining_label' => $remainingMinutes > 0 ? duration_label($remainingMinutes) : null,
        ]);
    }

    /**
     * Absen masuk dengan foto + titik lokasi dari kamera perangkat.
     */
    public function checkIn(Request $request): JsonResponse
    {
        $request->validate(array_merge([
            'photo' => ['required', 'file', new AttendancePhoto('Foto absen masuk')],
        ], PhotoGeotag::rules()), array_merge([
            'photo.required' => 'Foto absen masuk wajib diambil.',
            'photo.file' => 'Foto absen masuk gagal diunggah. Silakan ambil foto ulang.',
        ], PhotoGeotag::messages('Lokasi absen masuk')));

        $user = $request->user();
        $today = Carbon::today();
        $now = now();

        if (Attendance::findForToday($user)) {
            throw ValidationException::withMessages([
                'photo' => 'Anda sudah absen masuk hari ini.',
            ]);
        }

        if (! AttendanceSchedule::isWithinCheckIn($now)) {
            throw ValidationException::withMessages([
                'photo' => 'Absen masuk hanya dapat dilakukan pukul '.AttendanceSchedule::checkInLabel().'.',
            ]);
        }

        if ($today->isSunday() && ! $user->approvedOvertimeRequestFor($today)) {
            throw ValidationException::withMessages([
                'photo' => 'Hari Minggu adalah hari libur. Ajukan lembur dan tunggu persetujuan admin sebelum absen.',
            ]);
        }

        $photoPath = PhotoStorage::store($request->file('photo'), 'attendance/'.$today->format('Y/m'));

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => $today->toDateString(),
            'check_in_at' => $now,
            'check_in_photo' => $photoPath,
        ]);

        // Simpan geotag foto absen masuk.
        PhotoGeotag::store($request, $attendance, Geotag::KIND_CHECK_IN);

        return response()->json([
            'message' => 'Absen masuk berhasil dicatat pada '.$now->format('H:i').'.',
            'attendance' => new AttendanceResource($attendance->load('geotags')),
        ], 201);
    }

    /**
     * Absen pulang dengan foto dari kamera perangkat.
     */
    public function checkOut(Request $request): JsonResponse
    {
        $attendance = Attendance::findForToday($request->user());

        if (! $attendance) {
            throw ValidationException::withMessages([
                'photo' => 'Anda belum absen masuk hari ini.',
            ]);
        }

        if ($attendance->isComplete()) {
            throw ValidationException::withMessages([
                'photo' => 'Anda sudah absen pulang hari ini.',
            ]);
        }

        $request->validate(array_merge([
            'photo' => ['required', 'file', new AttendancePhoto('Foto absen pulang')],
            'note' => ['nullable', 'string', 'max:255'],
        ], PhotoGeotag::rules()), array_merge([
            'photo.required' => 'Foto absen pulang wajib diambil.',
            'photo.file' => 'Foto absen pulang gagal diunggah. Silakan ambil foto ulang.',
            'note.max' => 'Catatan maksimal 255 karakter.',
        ], PhotoGeotag::messages('Lokasi absen pulang')));

        $setting = $request->user()->salarySetting ?? SalarySetting::fallback();
        $workHours = max(1, (int) $setting->work_hours_per_day);
        $availableAt = $attendance->checkOutAvailableAt($workHours);
        $now = now();

        if (! AttendanceSchedule::isWithinCheckOut($now)) {
            throw ValidationException::withMessages([
                'photo' => 'Absen pulang hanya dapat dilakukan pukul '.AttendanceSchedule::checkOutLabel().'.',
            ]);
        }

        if ($now->lessThan($availableAt)) {
            throw ValidationException::withMessages([
                'photo' => sprintf(
                    'Absen pulang baru bisa dilakukan pukul %s (%s lagi).',
                    $availableAt->format('H:i'),
                    duration_label($attendance->minutesUntilCheckOut($workHours))
                ),
            ]);
        }

        $checkOutAt = now();
        $photoPath = PhotoStorage::store($request->file('photo'), 'attendance/'.$checkOutAt->format('Y/m'));
        $workedMinutes = Attendance::calculateWorkedMinutes($attendance->check_in_at, $checkOutAt);

        $attendance->update([
            'check_out_at' => $checkOutAt,
            'check_out_photo' => $photoPath,
            'worked_minutes' => $workedMinutes,
            'note' => $request->input('note'),
        ]);

        // Simpan geotag foto absen pulang.
        PhotoGeotag::store($request, $attendance, Geotag::KIND_CHECK_OUT);

        // Sesi lembur yang masih berjalan ikut berakhir saat absen pulang.
        $overtimeRequest = $request->user()->approvedOvertimeRequestFor($attendance->work_date);

        if ($overtimeRequest && ! $overtimeRequest->hasSessionEnded()) {
            $overtimeRequest->endSession($checkOutAt);
        }

        $overtimeMinutes = $attendance->overtimeMinutes($setting);

        return response()->json([
            'message' => sprintf(
                'Absen pulang berhasil. Durasi kerja %s%s.',
                duration_label($workedMinutes),
                $overtimeMinutes > 0 ? ', lembur '.duration_label($overtimeMinutes) : ''
            ),
            'attendance' => new AttendanceResource($attendance->refresh()->load('geotags')),
        ]);
    }
}
