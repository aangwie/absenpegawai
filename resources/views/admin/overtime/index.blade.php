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
        <h1 class="text-xl font-bold tracking-tight text-slate-900">Persetujuan lembur</h1>
        <p class="mt-1 text-sm text-slate-500">Pegawai yang ingin masuk di hari Minggu harus mendapatkan persetujuan Anda.</p>
    </div>

    <div class="no-scrollbar flex gap-2 overflow-x-auto">
        @foreach ($tabs as $tab)
            <a href="{{ route('admin.lembur.index', ['status' => $tab['value'], 'per_page' => $perPage]) }}"
               class="flex shrink-0 items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition {{ $status === $tab['value'] ? 'bg-brand-600 text-white shadow-sm' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">
                {{ $tab['label'] }}
                <span class="rounded-full px-1.5 py-0.5 text-xs {{ $status === $tab['value'] ? 'bg-white/20' : 'bg-slate-100 text-slate-500' }}">{{ $tab['count'] }}</span>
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
        empty-message="Tidak ada pengajuan pada filter ini."
    >
        @if ($requests->isEmpty())
            <div class="p-10 text-center">
                <x-icon name="calendar" class="mx-auto size-9 text-slate-300" />
                <p class="mt-2 text-sm font-medium text-slate-600">Tidak ada pengajuan pada filter ini</p>
            </div>
        @else
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50/70">
                    <tr>
                        <th class="table-th">Pegawai</th>
                        <th class="table-th">Tanggal Lembur</th>
                        <th class="table-th">Alasan</th>
                        <th class="table-th">Status</th>
                        <th class="table-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($requests as $overtimeRequest)
                        <tr class="align-top hover:bg-slate-50/70">
                            <td class="table-td align-top">
                                <p class="font-semibold text-slate-900">{{ $overtimeRequest->user->name }}</p>
                                <p class="text-xs text-slate-500">{{ $overtimeRequest->user->employee_code ?: $overtimeRequest->user->email }}</p>
                            </td>
                            <td class="table-td align-top">
                                <p class="font-semibold text-slate-900">{{ $overtimeRequest->requested_date->format('d M Y') }}</p>
                                <p class="text-xs text-slate-500">{{ $overtimeRequest->requested_date->translatedFormat('l') }}</p>
                            </td>
                            <td class="table-td whitespace-normal align-top">
                                <p class="max-w-xs text-sm text-slate-700">{{ $overtimeRequest->reason }}</p>
                                @if ($overtimeRequest->admin_note)
                                    <p class="mt-1 max-w-xs text-xs text-brand-700">Catatan admin: {{ $overtimeRequest->admin_note }}</p>
                                @endif
                                <p class="mt-1 text-xs text-slate-400">Diajukan {{ $overtimeRequest->created_at->diffForHumans() }}</p>
                            </td>
                            <td class="table-td align-top">
                                <span class="badge {{ $overtimeRequest->statusClasses() }}">{{ $overtimeRequest->statusLabel() }}</span>
                                @if ($overtimeRequest->reviewed_at)
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{ $overtimeRequest->reviewed_at->diffForHumans() }}@if ($overtimeRequest->reviewer) · {{ $overtimeRequest->reviewer->name }}@endif
                                    </p>
                                @endif
                            </td>
                            <td class="px-4 py-3 align-top">
                                @if ($overtimeRequest->isPending())
                                    <form method="POST" action="{{ route('admin.lembur.approve', $overtimeRequest) }}" class="flex min-w-64 flex-col gap-2">
                                        @csrf
                                        <input name="admin_note" type="text" class="input !py-2 text-xs" placeholder="Catatan admin (opsional)">
                                        <div class="flex gap-2">
                                            <button type="submit" class="btn-primary flex-1 !py-2 text-xs">
                                                <x-icon name="check" class="size-4" /> Setujui
                                            </button>
                                            <button type="submit" formaction="{{ route('admin.lembur.reject', $overtimeRequest) }}" class="btn-danger flex-1 !py-2 text-xs">
                                                <x-icon name="x-mark" class="size-4" /> Tolak
                                            </button>
                                        </div>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400">Sudah diproses</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

        @endif
    </x-data-table>
@endsection
