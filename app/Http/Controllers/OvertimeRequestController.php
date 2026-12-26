<?php

namespace App\Http\Controllers;

use App\Models\OvertimeRequest;
use App\Models\SalarySetting;
use App\Rules\AttendancePhoto;
use App\Services\AdminWhatsAppNotifier;
use App\Support\PhotoStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class OvertimeRequestController extends Controller
{
    public function index(Request $request): View
    {
        $requests = $request->user()->overtimeRequests()
            ->withCount('progressPhotos')
            ->with('progressPhotos')
            ->orderByDesc('requested_date')
            ->get();

        return view('pegawai.overtime', [
            'requests' => $requests,
            'defaultDate' => Carbon::today(),
            'activeRequest' => $requests->first(fn (OvertimeRequest $overtime) => $overtime->isSessionActive()),
            'setting' => $request->user()->salarySetting ?? SalarySetting::fallback(),
        ]);
    }

    public function store(Request $request, AdminWhatsAppNotifier $notifier): RedirectResponse
    {
        // Pengajuan baru ditahan selama sesi lembur sebelumnya belum selesai.
        $active = $request->user()->overtimeRequests()
            ->approved()
            ->orderByDesc('requested_date')
            ->get()
            ->first(fn (OvertimeRequest $overtime) => $overtime->isSessionActive());

        if ($active) {
            return back()->withInput()->with('error', sprintf(
                'Masih ada lembur yang belum diselesaikan pada %s. Akhiri lembur tersebut terlebih dahulu sebelum mengajukan lembur baru.',
                tanggal_indonesia($active->requested_date, 'j F Y')
            ));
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

        $existing = $request->user()->overtimeRequests()
            ->whereDate('requested_date', $date->toDateString())
            ->first();

        if ($existing && ! $existing->isRejected()) {
            return back()->withInput()->withErrors([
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
            $overtimeRequest = $request->user()->overtimeRequests()->create([
                'requested_date' => $date->toDateString(),
                'reason' => $data['reason'],
                'status' => OvertimeRequest::STATUS_PENDING,
            ]);
        }

        // Beri tahu admin lewat WhatsApp bahwa ada pengajuan lembur baru.
        $notifier->overtimeSubmitted($overtimeRequest->setRelation('user', $request->user()));

        return redirect()->route('pegawai.lembur')->with('success', 'Pengajuan lembur terkirim. Menunggu persetujuan admin.');
    }

    public function destroy(Request $request, OvertimeRequest $overtimeRequest): RedirectResponse
    {
        abort_unless($overtimeRequest->user_id === $request->user()->id, 403);

        if (! $overtimeRequest->isPending()) {
            return back()->with('error', 'Hanya pengajuan yang masih menunggu yang bisa dibatalkan.');
        }

        $overtimeRequest->delete();

        return redirect()->route('pegawai.lembur')->with('success', 'Pengajuan lembur dibatalkan.');
    }

    /**
     * Simpan foto bukti proses lembur. Hanya bisa dipakai saat sesi lembur
     * benar-benar sedang berjalan.
     */
    public function storeProgressPhoto(Request $request, OvertimeRequest $overtimeRequest): RedirectResponse
    {
        abort_unless($overtimeRequest->user_id === $request->user()->id, 403);

        if ($overtimeRequest->sessionState() !== OvertimeRequest::SESSION_RUNNING) {
            return back()->with('error', 'Foto bukti proses hanya bisa diambil saat waktu lembur sedang berjalan.');
        }

        $request->validate([
            'progress_photo' => ['required', 'file', new AttendancePhoto('Foto bukti proses lembur')],
        ], [
            'progress_photo.required' => 'Foto bukti proses lembur wajib diambil dari kamera.',
            'progress_photo.file' => 'Foto bukti proses lembur gagal diunggah. Silakan ambil foto ulang.',
        ]);

        $takenAt = now();
        $path = PhotoStorage::store(
            $request->file('progress_photo'),
            'overtime/progress/'.$takenAt->format('Y/m')
        );

        $overtimeRequest->progressPhotos()->create([
            'photo' => $path,
            'taken_at' => $takenAt,
        ]);

        return back()->with('success', sprintf(
            'Foto bukti proses lembur tersimpan pukul %s.',
            $takenAt->format('H:i')
        ));
    }

    /**
     * Akhiri sesi lembur lebih awal dengan foto bukti dari kamera. Rekap
     * lembur tetap memakai jam yang disetujui admin.
     */
    public function finish(Request $request, OvertimeRequest $overtimeRequest): RedirectResponse
    {
        abort_unless($overtimeRequest->user_id === $request->user()->id, 403);

        if (! $overtimeRequest->isApproved() || ! $overtimeRequest->hasApprovedHours()) {
            return back()->with('error', 'Pengajuan lembur ini belum disetujui admin.');
        }

        if ($overtimeRequest->hasSessionEnded()) {
            return back()->with('error', 'Sesi lembur sudah diakhiri sebelumnya.');
        }

        if (! $overtimeRequest->sessionStartAt()) {
            return back()->with('error', 'Lembur belum dimulai. Lakukan absen masuk terlebih dahulu.');
        }

        $request->validate([
            'photo' => ['required', 'file', new AttendancePhoto('Foto bukti lembur')],
        ], [
            'photo.required' => 'Foto bukti lembur wajib diambil dari kamera.',
            'photo.file' => 'Foto bukti lembur gagal diunggah. Silakan ambil foto ulang.',
        ]);

        $endedAt = now();

        if (! $overtimeRequest->endSession($endedAt)) {
            return back()->with('error', 'Lembur belum memasuki waktu pengerjaan.');
        }

        $photoPath = PhotoStorage::store(
            $request->file('photo'),
            'overtime/'.$endedAt->format('Y/m')
        );

        $overtimeRequest->forceFill(['overtime_photo' => $photoPath])->save();

        return redirect()->route('pegawai.lembur')->with('success', sprintf(
            'Lembur diakhiri pukul %s. Rekap lembur %s sesuai jam yang disetujui admin.',
            $overtimeRequest->overtime_ended_at?->format('H:i') ?? $endedAt->format('H:i'),
            duration_label($overtimeRequest->paidOvertimeMinutes())
        ));
    }
}
