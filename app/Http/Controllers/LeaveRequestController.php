<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Services\AdminWhatsAppNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Pengajuan ijin / sakit / cuti dari sisi pegawai.
 */
class LeaveRequestController extends Controller
{
    public function index(Request $request): View
    {
        $requests = $request->user()->leaveRequests()
            ->with('reviewer')
            ->orderByDesc('start_date')
            ->get();

        return view('pegawai.leave', [
            'requests' => $requests,
            'typeOptions' => LeaveRequest::typeOptions(),
            'defaultStart' => Carbon::today(),
            'pendingCount' => $requests->filter(fn (LeaveRequest $leave) => $leave->isPending())->count(),
            'approvedDays' => $requests
                ->filter(fn (LeaveRequest $leave) => $leave->isApproved())
                ->sum(fn (LeaveRequest $leave) => $leave->daysCount()),
        ]);
    }

    public function store(Request $request, AdminWhatsAppNotifier $notifier): RedirectResponse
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

        // Pengajuan yang masih menunggu atau sudah disetujui tidak boleh tumpang tindih.
        $overlap = $request->user()->leaveRequests()
            ->whereIn('status', [LeaveRequest::STATUS_PENDING, LeaveRequest::STATUS_APPROVED])
            ->overlapping($start, $end)
            ->first();

        if ($overlap) {
            return back()->withInput()->withErrors([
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

        // Beri tahu admin lewat WhatsApp bahwa ada pengajuan ijin baru.
        $notifier->leaveSubmitted($leaveRequest->setRelation('user', $request->user()));

        return redirect()->route('pegawai.izin')
            ->with('success', 'Pengajuan ijin terkirim. Menunggu persetujuan admin.');
    }

    /**
     * Batalkan pengajuan yang masih menunggu persetujuan.
     */
    public function destroy(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        abort_unless($leaveRequest->user_id === $request->user()->id, 403);

        if (! $leaveRequest->isPending()) {
            return back()->with('error', 'Hanya pengajuan yang masih menunggu yang bisa dibatalkan.');
        }

        $leaveRequest->delete();

        return redirect()->route('pegawai.izin')->with('success', 'Pengajuan ijin dibatalkan.');
    }
}
