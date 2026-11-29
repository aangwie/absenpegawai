@extends('layouts.app')

@section('title', 'Persetujuan Ijin')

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
        <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Persetujuan ijin</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
            Tinjau pengajuan ijin, sakit, dan cuti pegawai. Hari yang disetujui ditandai pada rekap pegawai.
        </p>
    </div>

    <div class="no-scrollbar flex gap-2 overflow-x-auto">
        @foreach ($tabs as $tab)
            <a href="{{ route('admin.izin.index', ['status' => $tab['value'], 'per_page' => $perPage]) }}"
               class="flex shrink-0 items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition {{ $status === $tab['value'] ? 'bg-brand-600 text-white shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 ring-1 ring-slate-200 dark:ring-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                {{ $tab['label'] }}
                <span class="rounded-full px-1.5 py-0.5 text-xs {{ $status === $tab['value'] ? 'bg-white/20' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400' }}">{{ $tab['count'] }}</span>
            </a>
        @endforeach
    </div>

    <x-data-table
        :paginator="$requests"
        :action="route('admin.izin.index')"
        :search="$search"
        :per-page="$perPage"
        :preserve="['status' => $status]"
        search-placeholder="Cari nama pegawai, keterangan, atau catatan"
        title="Daftar pengajuan ijin"
        :subtitle="$requests->total().' pengajuan'"
        card-class="card-soft-sky"
        empty-message="Tidak ada pengajuan pada filter ini."
    >
        @if ($requests->isEmpty())
            <div class="p-10 text-center">
                <x-icon name="document" class="mx-auto size-9 text-slate-300" />
                <p class="mt-2 text-sm font-medium text-slate-600 dark:text-slate-400">Tidak ada pengajuan pada filter ini</p>
            </div>
        @else
            <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-800">
                <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                    <tr>
                        <th class="table-th">Pegawai</th>
                        <th class="table-th">Jenis &amp; Tanggal</th>
                        <th class="table-th">Keterangan</th>
                        <th class="table-th">Status</th>
                        <th class="table-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 bg-white dark:bg-slate-900">
                    @foreach ($requests as $leaveRequest)
                        <tr class="align-top hover:bg-slate-50/70 dark:hover:bg-slate-800/60">
                            <td class="table-td align-top">
                                <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $leaveRequest->user->name }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $leaveRequest->user->employee_code ?: $leaveRequest->user->email }}</p>
                            </td>
                            <td class="table-td align-top">
                                <span class="badge bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 ring-slate-200 dark:ring-slate-700">{{ $leaveRequest->typeLabel() }}</span>
                                <p class="mt-1.5 font-semibold text-slate-900 dark:text-slate-100">{{ $leaveRequest->periodLabel() }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $leaveRequest->daysCount() }} hari</p>
                            </td>
                            <td class="table-td whitespace-normal align-top">
                                <p class="max-w-xs text-sm text-slate-700 dark:text-slate-300">{{ $leaveRequest->reason }}</p>
                                @if ($leaveRequest->admin_note)
                                    <p class="mt-1 max-w-xs text-xs text-brand-700 dark:text-brand-300">Catatan admin: {{ $leaveRequest->admin_note }}</p>
                                @endif
                                <p class="mt-1 text-xs text-slate-400 dark:text-slate-500">Diajukan {{ $leaveRequest->created_at->diffForHumans() }}</p>
                            </td>
                            <td class="table-td align-top">
                                <span class="badge {{ $leaveRequest->statusClasses() }}">{{ $leaveRequest->statusLabel() }}</span>
                                @if ($leaveRequest->reviewer && $leaveRequest->reviewed_at)
                                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                        {{ $leaveRequest->reviewer->name }} · {{ $leaveRequest->reviewed_at->format('d M Y H:i') }}
                                    </p>
                                @endif
                            </td>
                            <td class="table-td align-top">
                                <div class="flex flex-wrap justify-end gap-2">
                                    @if ($leaveRequest->isPending())
                                        <form method="POST" action="{{ route('admin.izin.approve', $leaveRequest) }}" class="flex flex-wrap items-center justify-end gap-2">
                                            @csrf
                                            <input type="text" name="admin_note" class="input !w-40 !py-1.5 text-xs" placeholder="Catatan (opsional)" maxlength="500">
                                            <button type="submit" class="btn-primary !px-3 !py-2 text-xs" title="Setujui pengajuan">
                                                <x-icon name="check" class="size-4" /> Setujui
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.izin.reject', $leaveRequest) }}" class="flex items-center">
                                            @csrf
                                            <input type="hidden" name="admin_note" value="Ditolak admin">
                                            <button type="submit" class="btn-secondary !px-3 !py-2 text-xs text-rose-600 dark:text-rose-400" title="Tolak pengajuan">
                                                <x-icon name="x-mark" class="size-4" /> Tolak
                                            </button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.izin.destroy', $leaveRequest) }}"
                                          onsubmit="return confirm('Hapus pengajuan {{ mb_strtolower($leaveRequest->typeLabel()) }} {{ $leaveRequest->user->name }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-secondary !px-3 !py-2 text-xs text-rose-600 dark:text-rose-400" title="Hapus pengajuan">
                                            <x-icon name="trash" class="size-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-data-table>
@endsection
