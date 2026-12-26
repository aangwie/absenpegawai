<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\InteractsWithTables;
use App\Http\Controllers\Controller;
use App\Models\OvertimeRequest;
use App\Services\ApprovalPushNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class OvertimeRequestController extends Controller
{
    use InteractsWithTables;

    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), [
            'all',
            OvertimeRequest::STATUS_PENDING,
            OvertimeRequest::STATUS_APPROVED,
            OvertimeRequest::STATUS_REJECTED,
        ], true) ? $request->query('status') : OvertimeRequest::STATUS_PENDING;

        $search = $this->resolveSearch($request);
        $perPage = $this->resolvePerPage($request);

        $requests = OvertimeRequest::query()
            ->with(['user', 'reviewer', 'progressPhotos'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('reason', 'like', "%{$search}%")
                        ->orWhere('admin_note', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($query) use ($search) {
                            $query->where('name', 'like', "%{$search}%")
                                ->orWhere('employee_code', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('requested_date')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.overtime.index', [
            'requests' => $requests,
            'status' => $status,
            'search' => $search,
            'perPage' => $perPage,
            'counts' => [
                'pending' => OvertimeRequest::pending()->count(),
                'approved' => OvertimeRequest::approved()->count(),
                'rejected' => OvertimeRequest::where('status', OvertimeRequest::STATUS_REJECTED)->count(),
            ],
        ]);
    }

    public function approve(Request $request, OvertimeRequest $overtimeRequest, ApprovalPushNotifier $notifier): RedirectResponse
    {
        $data = $request->validate([
            'approved_hours' => ['required', 'numeric', 'min:0.5', 'max:24'],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ], [
            'approved_hours.required' => 'Batas jam lembur wajib diisi.',
            'approved_hours.numeric' => 'Batas jam lembur harus berupa angka.',
            'approved_hours.min' => 'Batas jam lembur minimal 0,5 jam.',
            'approved_hours.max' => 'Batas jam lembur maksimal 24 jam.',
            'admin_note.max' => 'Catatan admin maksimal 500 karakter.',
        ]);

        if (! $overtimeRequest->isPending()) {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        $overtimeRequest->update([
            'status' => OvertimeRequest::STATUS_APPROVED,
            'approved_hours' => (float) $data['approved_hours'],
            'overtime_ended_at' => null,
            'admin_note' => $data['admin_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $notifier->overtimeProcessed($overtimeRequest->refresh()->load('user'));

        return back()->with('success', sprintf(
            'Pengajuan lembur %s disetujui dengan jam lembur %s.',
            $overtimeRequest->user->name,
            duration_label($overtimeRequest->approvedMinutes())
        ));
    }

    public function reject(Request $request, OvertimeRequest $overtimeRequest, ApprovalPushNotifier $notifier): RedirectResponse
    {
        $data = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:500'],
        ], [
            'admin_note.max' => 'Catatan admin maksimal 500 karakter.',
        ]);

        if (! $overtimeRequest->isPending()) {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        $overtimeRequest->update([
            'status' => OvertimeRequest::STATUS_REJECTED,
            'approved_hours' => null,
            'admin_note' => $data['admin_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $notifier->overtimeProcessed($overtimeRequest->refresh()->load('user'));

        return back()->with('success', 'Pengajuan lembur '.$overtimeRequest->user->name.' ditolak.');
    }

    /**
     * Ubah data pengajuan lembur (tanggal, alasan, batas jam, catatan admin).
     */
    public function update(Request $request, OvertimeRequest $overtimeRequest): RedirectResponse
    {
        $rules = [
            'requested_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
            'admin_note' => ['nullable', 'string', 'max:500'],
            'approved_hours' => $overtimeRequest->isApproved()
                ? ['required', 'numeric', 'min:0.5', 'max:24']
                : ['nullable', 'numeric', 'min:0.5', 'max:24'],
        ];

        $messages = [
            'requested_date.required' => 'Tanggal lembur wajib dipilih.',
            'reason.required' => 'Alasan lembur wajib diisi.',
            'reason.min' => 'Alasan lembur minimal 10 karakter.',
            'reason.max' => 'Alasan lembur maksimal 1000 karakter.',
            'admin_note.max' => 'Catatan admin maksimal 500 karakter.',
            'approved_hours.required' => 'Batas jam lembur wajib diisi.',
            'approved_hours.numeric' => 'Batas jam lembur harus berupa angka.',
            'approved_hours.min' => 'Batas jam lembur minimal 0,5 jam.',
            'approved_hours.max' => 'Batas jam lembur maksimal 24 jam.',
        ];

        $data = $request->validate($rules, $messages);

        $date = Carbon::parse($data['requested_date'])->startOfDay();

        // Satu pegawai hanya boleh punya satu pengajuan per tanggal.
        $duplicate = OvertimeRequest::query()
            ->where('user_id', $overtimeRequest->user_id)
            ->whereDate('requested_date', $date->toDateString())
            ->whereKeyNot($overtimeRequest->getKey())
            ->exists();

        if ($duplicate) {
            return back()->withInput()->withErrors([
                'requested_date' => 'Pegawai ini sudah memiliki pengajuan lembur pada tanggal tersebut.',
            ]);
        }

        $dateChanged = ! $overtimeRequest->requested_date->isSameDay($date);
        $previousDeadline = $overtimeRequest->sessionDeadlineAt();
        $endedAt = $overtimeRequest->overtime_ended_at;

        $attributes = [
            'requested_date' => $date->toDateString(),
            'reason' => $data['reason'],
            'admin_note' => $data['admin_note'] ?? null,
        ];

        if ($overtimeRequest->isApproved()) {
            $attributes['approved_hours'] = (float) $data['approved_hours'];
        }

        if ($dateChanged) {
            // Tanggal berubah berarti sesi lembur harus dihitung ulang.
            $attributes['overtime_ended_at'] = null;
        } elseif ($endedAt && $previousDeadline && $endedAt->greaterThanOrEqualTo($previousDeadline)) {
            // Sesi sebelumnya berhenti otomatis karena batas waktu. Setelah
            // batas jam diubah, sesi mengikuti batas baru.
            $attributes['overtime_ended_at'] = null;
        }

        $overtimeRequest->update($attributes);

        return back()->with('success', sprintf(
            'Pengajuan lembur %s pada %s berhasil diperbarui.',
            $overtimeRequest->user->name,
            tanggal_indonesia($overtimeRequest->requested_date, 'j F Y')
        ));
    }

    /**
     * Hapus pengajuan lembur. Riwayat pada halaman pegawai ikut terhapus
     * karena memakai data yang sama.
     */
    public function destroy(OvertimeRequest $overtimeRequest): RedirectResponse
    {
        $employeeName = $overtimeRequest->user?->name ?? 'Pegawai';
        $date = $overtimeRequest->requested_date->copy();
        $photos = $overtimeRequest->progressPhotoPaths();

        if ($overtimeRequest->overtime_photo) {
            $photos[] = $overtimeRequest->overtime_photo;
        }

        $overtimeRequest->delete();

        if ($photos !== []) {
            Storage::disk('public')->delete($photos);
        }

        return back()->with('success', sprintf(
            'Pengajuan lembur %s pada %s dihapus. Riwayat lembur di halaman pegawai ikut terhapus.',
            $employeeName,
            tanggal_indonesia($date, 'j F Y')
        ));
    }
}
