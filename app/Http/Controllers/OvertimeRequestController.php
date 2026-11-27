<?php

namespace App\Http\Controllers;

use App\Models\OvertimeRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class OvertimeRequestController extends Controller
{
    public function index(Request $request): View
    {
        $requests = $request->user()->overtimeRequests()
            ->orderByDesc('requested_date')
            ->get();

        $nextSunday = Carbon::today();
        while (! $nextSunday->isSunday()) {
            $nextSunday->addDay();
        }

        return view('pegawai.overtime', [
            'requests' => $requests,
            'nextSunday' => $nextSunday,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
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

        if (! $date->isSunday()) {
            return back()->withInput()->withErrors([
                'requested_date' => 'Pengajuan hanya untuk masuk di hari Minggu (hari libur).',
            ]);
        }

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
                'admin_note' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ]);
        } else {
            $request->user()->overtimeRequests()->create([
                'requested_date' => $date->toDateString(),
                'reason' => $data['reason'],
                'status' => OvertimeRequest::STATUS_PENDING,
            ]);
        }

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
}
