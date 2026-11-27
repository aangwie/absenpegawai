<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\InteractsWithTables;
use App\Http\Controllers\Controller;
use App\Models\OvertimeRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function approve(Request $request, OvertimeRequest $overtimeRequest): RedirectResponse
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
            'status' => OvertimeRequest::STATUS_APPROVED,
            'admin_note' => $data['admin_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return back()->with('success', 'Pengajuan lembur '.$overtimeRequest->user->name.' disetujui.');
    }

    public function reject(Request $request, OvertimeRequest $overtimeRequest): RedirectResponse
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
            'admin_note' => $data['admin_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return back()->with('success', 'Pengajuan lembur '.$overtimeRequest->user->name.' ditolak.');
    }
}
