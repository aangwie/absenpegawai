<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\GuardsGeofence;
use App\Http\Controllers\Controller;
use App\Http\Resources\OvertimeRequestResource;
use App\Models\Geotag;
use App\Models\OvertimeRequest;
use App\Rules\AttendancePhoto;
use App\Services\AdminWhatsAppNotifier;
use App\Support\Geofence;
use App\Support\PhotoGeotag;
use App\Support\PhotoStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class OvertimeRequestController extends Controller
{
    use GuardsGeofence;

    /**
     * Daftar pengajuan lembur milik pegawai yang sedang masuk.
     */
    public function index(Request $request): JsonResponse
    {
        $requests = $request->user()->overtimeRequests()
            ->withCount('progressPhotos')
            ->with(['geotags', 'progressPhotos.geotags'])
            ->orderByDesc('requested_date')
            ->get();

        $activeRequest = $requests->first(fn (OvertimeRequest $overtime) => $overtime->isSessionActive());

        return response()->json([
            'active_request' => $activeRequest
                ? new OvertimeRequestResource($activeRequest)
                : null,
            'pending_count' => $requests->filter->isPending()->count(),
            'geofence' => Geofence::payload(),
            'data' => OvertimeRequestResource::collection($requests),
        ]);
    }

    /**
     * Ajukan lembur untuk tanggal tertentu.
     */
    public function store(Request $request, AdminWhatsAppNotifier $notifier): JsonResponse
    {
        $user = $request->user();

        // Pengajuan baru ditahan selama sesi lembur sebelumnya belum selesai.
        $active = $user->overtimeRequests()
            ->approved()
            ->orderByDesc('requested_date')
            ->get()
            ->first(fn (OvertimeRequest $overtime) => $overtime->isSessionActive());

        if ($active) {
            throw ValidationException::withMessages([
                'requested_date' => sprintf(
                    'Masih ada lembur yang belum diselesaikan pada %s. Akhiri lembur tersebut terlebih dahulu sebelum mengajukan lembur baru.',
                    tanggal_indonesia($active->requested_date, 'j F Y')
                ),
            ]);
        }

        $data = $request->validate([
            'requested_date' => ['required', 'date', 'after_or_equal:today'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'requested_date.required' => 'Tanggal lembur wajib dipilih.',
            'requested_date.after_or_equal' => 'Tanggal lembur tidak boleh sebelum hari ini.',
            'reason.required' => 'Alasan lembur wajib diisi.',
            'reason.min' => 'Alasan lembur minimal 10 karakter.',
            'reason.max' => 'Alasan lembur maksimal 1000 karakter.',
        ]);

        $date = Carbon::parse($data['requested_date']);

        $existing = $user->overtimeRequests()
            ->whereDate('requested_date', $date->toDateString())
            ->first();

        if ($existing && ! $existing->isRejected()) {
            throw ValidationException::withMessages([
                'requested_date' => 'Sudah ada pengajuan untuk tanggal tersebut.',
            ]);
        }

        if ($existing) {
            $existing->update([
                'reason' => $data['reason'],
                'status' => OvertimeRequest::STATUS_PENDING,
                'approved_hours' => null,
                'overtime_ended_at' => null,
                'admin_note' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ]);

            $overtimeRequest = $existing;
        } else {
            $overtimeRequest = $user->overtimeRequests()->create([
                'requested_date' => $date->toDateString(),
                'reason' => $data['reason'],
                'status' => OvertimeRequest::STATUS_PENDING,
            ]);
        }

        $overtimeRequest->loadCount('progressPhotos');

        // Notifikasi WhatsApp ke admin: pengajuan dari aplikasi Android juga
        // harus memberi tahu admin, sama seperti pengajuan dari web.
        $notifier->overtimeSubmitted($overtimeRequest->setRelation('user', $user));

        return response()->json([
            'message' => 'Pengajuan lembur terkirim. Admin sudah diberi tahu lewat WhatsApp.',
            'data' => new OvertimeRequestResource($overtimeRequest),
        ], 201);
    }

    /**
     * Batalkan pengajuan lembur yang masih menunggu persetujuan.
     */
    public function destroy(Request $request, OvertimeRequest $overtimeRequest): JsonResponse
    {
        abort_unless($overtimeRequest->user_id === $request->user()->id, 403);

        if (! $overtimeRequest->isPending()) {
            throw ValidationException::withMessages([
                'requested_date' => 'Hanya pengajuan yang masih menunggu yang bisa dibatalkan.',
            ]);
        }

        $overtimeRequest->delete();

        return response()->json([
            'message' => 'Pengajuan lembur dibatalkan.',
        ]);
    }

    /**
     * Simpan foto bukti proses lembur saat sesi sedang berjalan.
     */
    public function storeProgressPhoto(Request $request, OvertimeRequest $overtimeRequest): JsonResponse
    {
        abort_unless($overtimeRequest->user_id === $request->user()->id, 403);
        $overtimeRequest->load('user.salarySetting');

        if ($overtimeRequest->sessionState() !== OvertimeRequest::SESSION_RUNNING) {
            throw ValidationException::withMessages([
                'progress_photo' => 'Foto bukti proses hanya bisa diambil saat waktu lembur sedang berjalan.',
            ]);
        }

        $request->validate(array_merge([
            'progress_photo' => ['required', 'file', new AttendancePhoto('Foto bukti proses lembur')],
        ], PhotoGeotag::rules()), array_merge([
            'progress_photo.required' => 'Foto bukti proses lembur wajib diambil dari kamera.',
            'progress_photo.file' => 'Foto bukti proses lembur gagal diunggah. Silakan ambil foto ulang.',
        ], PhotoGeotag::messages('Lokasi foto proses lembur')));

        $this->ensureWithinGeofence($request, 'Lokasi foto proses lembur');

        $takenAt = now();
        $path = PhotoStorage::store(
            $request->file('progress_photo'),
            'overtime/progress/'.$takenAt->format('Y/m')
        );

        $progressPhoto = $overtimeRequest->progressPhotos()->create([
            'photo' => $path,
            'taken_at' => $takenAt,
        ]);

        // Simpan geotag foto bukti proses.
        PhotoGeotag::store($request, $progressPhoto, Geotag::KIND_OVERTIME_PROGRESS);

        return response()->json([
            'message' => sprintf('Foto bukti proses lembur tersimpan pukul %s.', $takenAt->format('H:i')),
        ], 201);
    }

    /**
     * Akhiri sesi lembur lebih awal dengan foto bukti dari kamera. Rekap
     * lembur tetap memakai jam yang disetujui admin.
     */
    public function finish(Request $request, OvertimeRequest $overtimeRequest): JsonResponse
    {
        abort_unless($overtimeRequest->user_id === $request->user()->id, 403);
        $overtimeRequest->load('user.salarySetting');

        if (! $overtimeRequest->isApproved() || ! $overtimeRequest->hasApprovedHours()) {
            throw ValidationException::withMessages([
                'photo' => 'Pengajuan lembur ini belum disetujui admin.',
            ]);
        }

        if ($overtimeRequest->hasSessionEnded()) {
            throw ValidationException::withMessages([
                'photo' => 'Sesi lembur sudah diakhiri sebelumnya.',
            ]);
        }

        if (! $overtimeRequest->sessionStartAt()) {
            throw ValidationException::withMessages([
                'photo' => 'Lembur belum dimulai. Lakukan absen masuk terlebih dahulu.',
            ]);
        }

        $request->validate(array_merge([
            'photo' => ['required', 'file', new AttendancePhoto('Foto bukti lembur')],
        ], PhotoGeotag::rules()), array_merge([
            'photo.required' => 'Foto bukti lembur wajib diambil dari kamera.',
            'photo.file' => 'Foto bukti lembur gagal diunggah. Silakan ambil foto ulang.',
        ], PhotoGeotag::messages('Lokasi foto bukti lembur')));

        $this->ensureWithinGeofence($request, 'Lokasi foto bukti lembur');

        $endedAt = now();

        if (! $overtimeRequest->endSession($endedAt)) {
            throw ValidationException::withMessages([
                'photo' => 'Lembur belum memasuki waktu pengerjaan.',
            ]);
        }

        $photoPath = PhotoStorage::store(
            $request->file('photo'),
            'overtime/'.$endedAt->format('Y/m')
        );

        $overtimeRequest->forceFill(['overtime_photo' => $photoPath])->save();
        $overtimeRequest->refresh();

        // Simpan geotag foto bukti saat mengakhiri lembur.
        PhotoGeotag::store($request, $overtimeRequest, Geotag::KIND_OVERTIME_FINISH);

        $overtimeRequest->load(['geotags', 'progressPhotos.geotags']);

        return response()->json([
            'message' => sprintf(
                'Lembur diakhiri pukul %s. Rekap lembur %s sesuai jam yang disetujui admin.',
                $overtimeRequest->overtime_ended_at?->format('H:i') ?? $endedAt->format('H:i'),
                duration_label($overtimeRequest->paidOvertimeMinutes())
            ),
            'data' => new OvertimeRequestResource($overtimeRequest),
        ]);
    }
}
