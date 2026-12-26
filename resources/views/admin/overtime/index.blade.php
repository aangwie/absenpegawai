@extends('layouts.app')

@section('title', 'Persetujuan Lembur')

@section('content')
    @php
        $tabs = [
            ['value' => 'pending', 'label' => 'Menunggu', 'count' => $counts['pending']],
            ['value' => 'approved', 'label' => 'Disetujui', 'count' => $counts['approved']],
            ['value' => 'rejected', 'label' => 'Ditolak', 'count' => $counts['rejected']],
            ['value' => 'all', 'label' => 'Semua', 'count' => $counts['pending'] + $counts['approved'] + $counts['rejected']],
        ];
    @endphp

    <div>
        <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Persetujuan lembur</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Semua lembur, termasuk masuk di hari Minggu, harus disetujui admin. Jam yang disetujui saat menyetujui menjadi acuan rekap lembur.</p>
    </div>

    <div class="no-scrollbar flex gap-2 overflow-x-auto">
        @foreach ($tabs as $tab)
            <a href="{{ route('admin.lembur.index', ['status' => $tab['value'], 'per_page' => $perPage]) }}"
               class="flex shrink-0 items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition {{ $status === $tab['value'] ? 'bg-brand-600 text-white shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 ring-1 ring-slate-200 dark:ring-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                {{ $tab['label'] }}
                <span class="rounded-full px-1.5 py-0.5 text-xs {{ $status === $tab['value'] ? 'bg-white/20' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400' }}">{{ $tab['count'] }}</span>
            </a>
        @endforeach
    </div>

    <x-data-table
        :paginator="$requests"
        :action="route('admin.lembur.index')"
        :search="$search"
        :per-page="$perPage"
        :preserve="['status' => $status]"
        search-placeholder="Cari nama pegawai, alasan, atau catatan"
        title="Daftar pengajuan lembur"
        :subtitle="$requests->total().' pengajuan'"
        card-class="card-soft-amber"
        empty-message="Tidak ada pengajuan pada filter ini."
    >
        @if ($requests->isEmpty())
            <div class="p-10 text-center">
                <x-icon name="calendar" class="mx-auto size-9 text-slate-300" />
                <p class="mt-2 text-sm font-medium text-slate-600 dark:text-slate-400">Tidak ada pengajuan pada filter ini</p>
            </div>
        @else
            <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-800">
                <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                    <tr>
                        <th class="table-th">Pegawai</th>
                        <th class="table-th">Tanggal Lembur</th>
                        <th class="table-th">Alasan</th>
                        <th class="table-th">Status</th>
                        <th class="table-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 bg-white dark:bg-slate-900">
                    @foreach ($requests as $overtimeRequest)
                        <tr class="align-top hover:bg-slate-50/70 dark:hover:bg-slate-800/60">
                            <td class="table-td align-top">
                                <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $overtimeRequest->user->name }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $overtimeRequest->user->employee_code ?: $overtimeRequest->user->email }}</p>
                            </td>
                            <td class="table-td align-top">
                                <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $overtimeRequest->requested_date->format('d M Y') }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $overtimeRequest->requested_date->translatedFormat('l') }}</p>
                            </td>
                            <td class="table-td whitespace-normal align-top">
                                <p class="max-w-xs text-sm text-slate-700 dark:text-slate-300">{{ $overtimeRequest->reason }}</p>
                                @if ($overtimeRequest->admin_note)
                                    <p class="mt-1 max-w-xs text-xs text-brand-700 dark:text-brand-300">Catatan admin: {{ $overtimeRequest->admin_note }}</p>
                                @endif
                                <p class="mt-1 text-xs text-slate-400 dark:text-slate-500">Diajukan {{ $overtimeRequest->created_at->diffForHumans() }}</p>
                            </td>
                            <td class="table-td align-top">
                                <span class="badge {{ $overtimeRequest->statusClasses() }}">{{ $overtimeRequest->statusLabel() }}</span>
                                @if ($overtimeRequest->approved_hours)
                                    <p class="mt-1 text-xs font-semibold text-slate-600 dark:text-slate-400">Batas {{ $overtimeRequest->approvedHoursLabel() }}</p>
                                    @php
                                        $adminSessionStart = $overtimeRequest->sessionStartAt();
                                        $adminSessionDeadline = $overtimeRequest->sessionDeadlineAt();
                                        $adminSessionEnd = $overtimeRequest->sessionEndAt();
                                        $adminSessionState = $overtimeRequest->sessionState();
                                    @endphp
                                    @if ($adminSessionStart && $adminSessionDeadline)
                                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                            Sesi {{ $adminSessionStart->format('H:i') }}–{{ $adminSessionDeadline->format('H:i') }}
                                        </p>
                                        @if (in_array($adminSessionState, ['ended', 'expired'], true))
                                            <p class="mt-1 text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                                                Rekap {{ duration_label($overtimeRequest->paidOvertimeMinutes()) }}
                                                (selesai {{ $adminSessionEnd?->format('H:i') }})
                                            </p>
                                        @endif
                                    @endif
                                    @if ($overtimeRequest->progressPhotos->isNotEmpty())
                                        <div class="mt-2">
                                            <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Bukti proses ({{ $overtimeRequest->progressPhotos->count() }})</p>
                                            <div class="mt-1 flex flex-wrap gap-1">
                                                @foreach ($overtimeRequest->progressPhotos as $index => $progressPhoto)
                                                    <button type="button"
                                                            class="group relative overflow-hidden rounded-md ring-1 ring-slate-200 dark:ring-slate-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/30"
                                                            data-lightbox="{{ $progressPhoto->photo_url }}"
                                                            data-lightbox-group="proses-lembur-admin-{{ $overtimeRequest->id }}"
                                                            data-lightbox-caption="Bukti proses ke-{{ $index + 1 }} · {{ $overtimeRequest->user->name }} · {{ tanggal_indonesia($overtimeRequest->requested_date, 'j F Y') }} · {{ $progressPhoto->timeLabel() }}"
                                                            title="Perbesar bukti proses lembur"
                                                            aria-label="Perbesar bukti proses lembur {{ $overtimeRequest->user->name }} pukul {{ $progressPhoto->timeLabel() }}">
                                                        <img src="{{ $progressPhoto->photo_url }}" alt="Bukti proses lembur {{ $overtimeRequest->user->name }}" class="size-9 object-cover transition group-hover:scale-105">
                                                    </button>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    @if ($overtimeRequest->overtime_photo_url)
                                        <button type="button"
                                                class="group relative mt-2 block overflow-hidden rounded-lg ring-1 ring-slate-200 dark:ring-slate-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/30"
                                                data-lightbox="{{ $overtimeRequest->overtime_photo_url }}"
                                                data-lightbox-group="bukti-lembur-admin"
                                                data-lightbox-caption="Bukti lembur · {{ $overtimeRequest->user->name }} · {{ tanggal_indonesia($overtimeRequest->requested_date, 'j F Y') }}"
                                                title="Perbesar bukti lembur"
                                                aria-label="Perbesar bukti lembur {{ $overtimeRequest->user->name }}">
                                            <img src="{{ $overtimeRequest->overtime_photo_url }}" alt="Bukti lembur {{ $overtimeRequest->user->name }}" class="size-12 object-cover transition group-hover:scale-105">
                                        </button>
                                    @endif
                                @endif
                                @if ($overtimeRequest->reviewed_at)
                                    <p class="mt-1 text-xs text-slate-400 dark:text-slate-500">
                                        {{ $overtimeRequest->reviewed_at->diffForHumans() }}@if ($overtimeRequest->reviewer) · {{ $overtimeRequest->reviewer->name }}@endif
                                    </p>
                                @endif
                            </td>
                            <td class="px-4 py-3 align-top">
                                @php
                                    $editingThis = (string) old('edit_id') === (string) $overtimeRequest->id;
                                    $editDate = $editingThis ? old('requested_date', $overtimeRequest->requested_date->toDateString()) : $overtimeRequest->requested_date->toDateString();
                                    $editReason = $editingThis ? old('reason', $overtimeRequest->reason) : $overtimeRequest->reason;
                                    $editHours = $editingThis ? old('approved_hours', $overtimeRequest->approved_hours) : $overtimeRequest->approved_hours;
                                    $editNote = $editingThis ? old('admin_note', $overtimeRequest->admin_note) : $overtimeRequest->admin_note;
                                @endphp

                                <div class="flex min-w-64 flex-col gap-2">
                                    @if ($overtimeRequest->isPending())
                                        <form method="POST" action="{{ route('admin.lembur.approve', $overtimeRequest) }}" class="flex flex-col gap-2">
                                            @csrf
                                            <div>
                                                <label for="approved_hours_{{ $overtimeRequest->id }}" class="label !mb-1 !text-xs">Batas jam lembur</label>
                                                <input id="approved_hours_{{ $overtimeRequest->id }}" name="approved_hours" type="number" min="0.5" max="24" step="0.5" class="input !py-2 text-xs" placeholder="Contoh: 3" required>
                                            </div>
                                            <input name="admin_note" type="text" class="input !py-2 text-xs" placeholder="Catatan admin (opsional)">
                                            <div class="flex gap-2">
                                                <button type="submit" class="btn-primary flex-1 !py-2 text-xs">
                                                    <x-icon name="check" class="size-4" /> Setujui
                                                </button>
                                                <button type="submit" formaction="{{ route('admin.lembur.reject', $overtimeRequest) }}" formnovalidate class="btn-danger flex-1 !py-2 text-xs">
                                                    <x-icon name="x-mark" class="size-4" /> Tolak
                                                </button>
                                            </div>
                                        </form>
                                    @else
                                        <p class="text-xs text-slate-400 dark:text-slate-500">Sudah diproses</p>
                                    @endif

                                    <div class="flex gap-2">
                                        <details class="min-w-0 flex-1" @if ($editingThis) open @endif>
                                            <summary class="btn-ghost w-full cursor-pointer list-none !px-2 !py-1.5 text-xs">
                                                <x-icon name="pencil" class="size-4" /> Edit
                                            </summary>

                                            <form method="POST" action="{{ route('admin.lembur.update', $overtimeRequest) }}" class="mt-2 space-y-2 rounded-xl bg-slate-50 dark:bg-slate-800/50 p-2.5">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="edit_id" value="{{ $overtimeRequest->id }}">

                                                <div>
                                                    <label for="edit_date_{{ $overtimeRequest->id }}" class="label !mb-1 !text-xs">Tanggal lembur</label>
                                                    <input id="edit_date_{{ $overtimeRequest->id }}" name="requested_date" type="date" class="input !py-2 text-xs" value="{{ $editDate }}" required>
                                                </div>

                                                <div>
                                                    <label for="edit_reason_{{ $overtimeRequest->id }}" class="label !mb-1 !text-xs">Alasan lembur</label>
                                                    <textarea id="edit_reason_{{ $overtimeRequest->id }}" name="reason" rows="2" class="input !py-2 text-xs" required>{{ $editReason }}</textarea>
                                                </div>

                                                <div>
                                                    <label for="edit_hours_{{ $overtimeRequest->id }}" class="label !mb-1 !text-xs">Batas jam lembur</label>
                                                    <input id="edit_hours_{{ $overtimeRequest->id }}" name="approved_hours" type="number" min="0.5" max="24" step="0.5" class="input !py-2 text-xs" value="{{ $editHours }}" placeholder="Contoh: 3" @if ($overtimeRequest->isApproved()) required @endif>
                                                </div>

                                                <div>
                                                    <label for="edit_note_{{ $overtimeRequest->id }}" class="label !mb-1 !text-xs">Catatan admin</label>
                                                    <input id="edit_note_{{ $overtimeRequest->id }}" name="admin_note" type="text" class="input !py-2 text-xs" value="{{ $editNote }}" placeholder="Opsional">
                                                </div>

                                                <button type="submit" class="btn-primary w-full !py-2 text-xs">
                                                    <x-icon name="check" class="size-4" /> Simpan Perubahan
                                                </button>
                                            </form>
                                        </details>

                                        <form method="POST"
                                              action="{{ route('admin.lembur.destroy', $overtimeRequest) }}"
                                              class="min-w-0 flex-1"
                                              onsubmit="return confirm('Hapus pengajuan lembur ini? Riwayat lembur di halaman pegawai juga ikut terhapus.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger w-full !px-2 !py-1.5 text-xs">
                                                <x-icon name="trash" class="size-4" /> Hapus
                                            </button>
                                        </form>
                                    </div>

                                    @if ($editingThis)
                                        @foreach (['requested_date', 'reason', 'approved_hours', 'admin_note'] as $editField)
                                            @error($editField)
                                                <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                            @enderror
                                        @endforeach
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

        @endif
    </x-data-table>
@endsection
