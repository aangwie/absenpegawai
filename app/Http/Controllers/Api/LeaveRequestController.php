<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LeaveRequestResource;
use App\Models\LeaveRequest;
use App\Services\AdminWhatsAppNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class LeaveRequestController extends Controller
{
    /**
     * Daftar pengajuan ijin milik pegawai yang sedang masuk.
     */
    public function index(Request $request): JsonResponse
    {
        $requests = $request->user()->leaveRequests()
            ->with('reviewer')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'types' => collect(LeaveRequest::typeOptions())
                ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])
                ->values(),
            'pending_count' => $requests->filter(fn (LeaveRequest $leave) => $leave->isPending())->count(),
            'approved_days' => $requests
                ->filter(fn (LeaveRequest $leave) => $leave->isApproved())
                ->sum(fn (LeaveRequest $leave) => $leave->daysCount()),
            'data' => LeaveRequestResource::collection($requests),
        ]);
    }

    /**
     * Ajukan ijin / sakit / cuti.
     */
    public function store(Request $request, AdminWhatsAppNotifier $notifier): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:'.implode(',', array_keys(LeaveRequest::typeOptions()))],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'type.required' => 'Jenis pengajuan wajib dipilih.',
            'type.in' => 'Jenis pengajuan tidak valid.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'start_date.after_or_equal' => 'Tanggal mulai tidak boleh sebelum hari ini.',
            'end_date.required' => 'Tanggal selesai wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'reason.required' => 'Keterangan wajib diisi.',
            'reason.min' => 'Keterangan minimal 10 karakter.',
            'reason.max' => 'Keterangan maksimal 1000 karakter.',
        ]);

        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end = Carbon::parse($data['end_date'])->startOfDay();

        $overlap = $request->user()->leaveRequests()
            ->whereIn('status', [LeaveRequest::STATUS_PENDING, LeaveRequest::STATUS_APPROVED])
            ->overlapping($start, $end)
            ->first();

        if ($overlap) {
            throw ValidationException::withMessages([
                'start_date' => sprintf(
                    'Sudah ada pengajuan %s pada %s. Pilih tanggal lain atau batalkan pengajuan tersebut.',
                    mb_strtolower($overlap->typeLabel()),
                    $overlap->periodLabel()
                ),
            ]);
        }

        $leaveRequest = $request->user()->leaveRequests()->create([
            'type' => $data['type'],
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'reason' => $data['reason'],
            'status' => LeaveRequest::STATUS_PENDING,
        ]);

        $leaveRequest->load('reviewer');

        // Notifikasi WhatsApp ke admin: pengajuan dari aplikasi Android juga
        // harus memberi tahu admin, sama seperti pengajuan dari web.
        $notifier->leaveSubmitted($leaveRequest->setRelation('user', $request->user()));

        return response()->json([
            'message' => 'Pengajuan ijin terkirim. Admin sudah diberi tahu lewat WhatsApp.',
            'data' => new LeaveRequestResource($leaveRequest),
        ], 201);
    }

    /**
     * Batalkan pengajuan yang masih menunggu persetujuan.
     */
    public function destroy(Request $request, LeaveRequest $leaveRequest): JsonResponse
    {
        abort_unless($leaveRequest->user_id === $request->user()->id, 403);

        if (! $leaveRequest->isPending()) {
            throw ValidationException::withMessages([
                'start_date' => 'Hanya pengajuan yang masih menunggu yang bisa dibatalkan.',
            ]);
        }

        $leaveRequest->delete();

        return response()->json([
            'message' => 'Pengajuan ijin dibatalkan.',
        ]);
    }
}
