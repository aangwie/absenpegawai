<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\InteractsWithTables;
use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Services\ApprovalPushNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaveRequestController extends Controller
{
    use InteractsWithTables;

    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), [
            'all',
            LeaveRequest::STATUS_PENDING,
            LeaveRequest::STATUS_APPROVED,
            LeaveRequest::STATUS_REJECTED,
        ], true) ? $request->query('status') : LeaveRequest::STATUS_PENDING;

        $search = $this->resolveSearch($request);
        $perPage = $this->resolvePerPage($request);

        $requests = LeaveRequest::query()
            ->with(['user', 'reviewer'])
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
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.leave.index', [
            'requests' => $requests,
            'status' => $status,
            'search' => $search,
            'perPage' => $perPage,
            'counts' => [
                'pending' => LeaveRequest::pending()->count(),
                'approved' => LeaveRequest::approved()->count(),
                'rejected' => LeaveRequest::where('status', LeaveRequest::STATUS_REJECTED)->count(),
            ],
        ]);
    }

    public function approve(Request $request, LeaveRequest $leaveRequest, ApprovalPushNotifier $notifier): RedirectResponse
    {
        $data = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:500'],
        ], [
            'admin_note.max' => 'Catatan admin maksimal 500 karakter.',
        ]);

        if (! $leaveRequest->isPending()) {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        $leaveRequest->update([
            'status' => LeaveRequest::STATUS_APPROVED,
            'admin_note' => $data['admin_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $notifier->leaveProcessed($leaveRequest->refresh()->load('user'));

        return back()->with('success', sprintf(
            'Pengajuan %s %s (%s) disetujui.',
            mb_strtolower($leaveRequest->typeLabel()),
            $leaveRequest->user->name,
            $leaveRequest->periodLabel()
        ));
    }

    public function reject(Request $request, LeaveRequest $leaveRequest, ApprovalPushNotifier $notifier): RedirectResponse
    {
        $data = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:500'],
        ], [
            'admin_note.max' => 'Catatan admin maksimal 500 karakter.',
        ]);

        if (! $leaveRequest->isPending()) {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        $leaveRequest->update([
            'status' => LeaveRequest::STATUS_REJECTED,
            'admin_note' => $data['admin_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $notifier->leaveProcessed($leaveRequest->refresh()->load('user'));

        return back()->with('success', sprintf(
            'Pengajuan %s %s (%s) ditolak.',
            mb_strtolower($leaveRequest->typeLabel()),
            $leaveRequest->user->name,
            $leaveRequest->periodLabel()
        ));
    }

    public function destroy(LeaveRequest $leaveRequest): RedirectResponse
    {
        $label = sprintf(
            '%s %s (%s)',
            mb_strtolower($leaveRequest->typeLabel()),
            $leaveRequest->user?->name ?? 'Pegawai',
            $leaveRequest->periodLabel()
        );

        $leaveRequest->delete();

        return back()->with('success', 'Pengajuan '.$label.' dihapus.');
    }
}
