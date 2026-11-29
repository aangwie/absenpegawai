@extends('layouts.app')

@section('title', 'Monitoring Absensi')

@section('content')
    <div>
        <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Monitoring absensi</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Pantau kehadiran, durasi kerja, dan foto absen pegawai per bulan.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="card card-body card-violet">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Hari tercatat</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ $summary['days'] }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ tanggal_indonesia($month, 'F Y') }}</p>
        </div>
        <div class="card card-body card-emerald">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Total jam kerja</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ decimal_hours($summary['worked_minutes']) }} jam</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ duration_label($summary['worked_minutes']) }}</p>
        </div>
        <div class="card card-body card-amber">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Total lembur</p>
            <p class="mt-2 text-2xl font-bold text-amber-700 dark:text-amber-300">{{ decimal_hours($summary['overtime_minutes']) }} jam</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ duration_label($summary['overtime_minutes']) }}</p>
        </div>
    </div>

    <div data-bulk-table
         data-selected-label=":count catatan dipilih"
         data-delete-label="Hapus :count absensi"
         data-confirm-title="Hapus catatan absensi terpilih?"
         data-confirm-text=":count catatan absensi akan dihapus permanen beserta foto absennya. Tindakan ini tidak dapat dibatalkan."
         data-confirm-button="Ya, hapus :count">

        <x-data-table
            :paginator="$attendances"
            :action="route('admin.absensi.index')"
            :search="$search"
            :per-page="$perPage"
            search-placeholder="Cari nama pegawai, kode, atau catatan"
            title="Daftar absensi"
            :subtitle="$attendances->total().' catatan · urut terbaru'"
        card-class="card-soft-sky"
            empty-message="Belum ada absensi pada periode ini."
        >
            <x-slot:filters>
                <div class="sm:w-44">
                    <label for="month" class="label">Bulan</label>
                    <input id="month" name="month" type="month" value="{{ $monthValue }}" class="input">
                </div>
                <div class="sm:w-56">
                    <x-searchable-select
                        name="employee_id"
                        :options="$employeeOptions"
                        :selected="$employeeId"
                        label="Pegawai"
                        placeholder="Semua pegawai"
                        search-placeholder="Cari nama atau kode pegawai"
                    />
                </div>
            </x-slot:filters>

            @if ($attendances->isEmpty())
                <div class="p-10 text-center">
                    <x-icon name="clipboard" class="mx-auto size-9 text-slate-300" />
                    <p class="mt-2 text-sm font-medium text-slate-600 dark:text-slate-400">Belum ada absensi pada periode ini</p>
                </div>
            @else
                <div class="hidden items-center justify-between gap-3 border-b border-brand-200 bg-brand-50 px-4 py-2.5 text-xs font-semibold text-brand-800 sm:px-5 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-200"
                     data-bulk-bar>
                    <span data-bulk-count>Tidak ada catatan dipilih</span>
                    <div class="flex items-center gap-2">
                        <button type="button"
                                class="btn-ghost !px-2 !py-1 text-xs"
                                data-bulk-clear>
                            Bersihkan pilihan
                        </button>
                        <button type="submit"
                                form="bulk-attendance-form"
                                class="btn-danger !px-3 !py-1.5 text-xs"
                                data-bulk-delete>
                            <x-icon name="trash" class="size-4" />
                            <span data-bulk-delete-label>Hapus terpilih</span>
                        </button>
                    </div>
                </div>

                <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-800">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                        <tr>
                            <th class="table-th w-10 pr-0">
                                <input type="checkbox"
                                       class="size-4 cursor-pointer rounded border-slate-300 text-brand-600 focus:ring-brand-500 dark:border-slate-600 dark:bg-slate-800 dark:text-brand-400"
                                       data-bulk-all
                                       aria-label="Pilih semua absensi pada halaman ini">
                            </th>
                            <th class="table-th">Tanggal</th>
                        <th class="table-th">Pegawai</th>
                        <th class="table-th">Masuk</th>
                        <th class="table-th">Pulang</th>
                        <th class="table-th">Durasi</th>
                        <th class="table-th">Lembur</th>
                        <th class="table-th">Foto</th>
                    </tr>
                </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 bg-white dark:bg-slate-900">
                        @foreach ($attendances as $attendance)
                            @php $setting = $attendance->user->salarySetting ?? \App\Models\SalarySetting::fallback(); @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/60">
                                <td class="table-td w-10 pr-0">
                                    <input type="checkbox"
                                           form="bulk-attendance-form"
                                           name="ids[]"
                                           value="{{ $attendance->id }}"
                                           class="size-4 cursor-pointer rounded border-slate-300 text-brand-600 focus:ring-brand-500 dark:border-slate-600 dark:bg-slate-800 dark:text-brand-400"
                                           data-bulk-checkbox
                                           aria-label="Pilih absensi {{ $attendance->user->name }} tanggal {{ $attendance->work_date->format('d M Y') }}">
                                </td>
                                <td class="table-td">
                                    <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $attendance->work_date->format('d M Y') }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $attendance->work_date->translatedFormat('l') }}</p>
                                </td>
                                <td class="table-td">
                                    <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $attendance->user->name }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $attendance->user->employee_code ?: $attendance->user->email }}</p>
                                </td>
                                <td class="table-td">{{ $attendance->check_in_at->format('H:i') }}</td>
                                <td class="table-td">{{ $attendance->check_out_at?->format('H:i') ?? '—' }}</td>
                                <td class="table-td font-semibold">{{ duration_label($attendance->worked_minutes) }}</td>
                                <td class="table-td">
                                    @if ($attendance->overtimeMinutes($setting) > 0)
                                        <span class="badge bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-amber-600/20 dark:ring-amber-500/30">+{{ duration_label($attendance->overtimeMinutes($setting)) }}</span>
                                    @else
                                        <span class="text-slate-400 dark:text-slate-500">—</span>
                                    @endif
                                </td>
                                <td class="table-td">
                                    <div class="flex gap-1.5">
                                        @if ($attendance->check_in_photo_url)
                                            <button type="button"
                                                    class="group relative overflow-hidden rounded-lg ring-1 ring-slate-200 dark:ring-slate-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/30"
                                                    data-lightbox="{{ $attendance->check_in_photo_url }}"
                                                    data-lightbox-group="monitoring-absensi"
                                                    data-lightbox-caption="Foto masuk · {{ $attendance->user->name }} · {{ tanggal_indonesia($attendance->work_date, 'j F Y') }} · {{ $attendance->check_in_at->format('H:i') }}"
                                                    title="Perbesar foto masuk"
                                                    aria-label="Perbesar foto masuk {{ $attendance->user->name }}">
                                                <img src="{{ $attendance->check_in_photo_url }}" alt="Foto masuk {{ $attendance->user->name }}" class="size-10 object-cover transition group-hover:scale-105">
                                            </button>
                                        @endif
                                        @if ($attendance->check_out_photo_url)
                                            <button type="button"
                                                    class="group relative overflow-hidden rounded-lg ring-1 ring-slate-200 dark:ring-slate-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/30"
                                                    data-lightbox="{{ $attendance->check_out_photo_url }}"
                                                    data-lightbox-group="monitoring-absensi"
                                                    data-lightbox-caption="Foto pulang · {{ $attendance->user->name }} · {{ tanggal_indonesia($attendance->work_date, 'j F Y') }} · {{ $attendance->check_out_at->format('H:i') }}"
                                                    title="Perbesar foto pulang"
                                                    aria-label="Perbesar foto pulang {{ $attendance->user->name }}">
                                                <img src="{{ $attendance->check_out_photo_url }}" alt="Foto pulang {{ $attendance->user->name }}" class="size-10 object-cover transition group-hover:scale-105">
                                            </button>
                                        @endif
                                        @if (! $attendance->check_in_photo_url && ! $attendance->check_out_photo_url)
                                            <span class="text-xs text-slate-400 dark:text-slate-500">Tidak ada</span>
                                        @endif
                                    </div>

                                    {{-- Titik lokasi (geotag) foto absensi dari aplikasi Android. --}}
                                    @php
                                        $geotagRows = collect([
                                            'Masuk' => $attendance->checkInGeotag(),
                                            'Pulang' => $attendance->checkOutGeotag(),
                                        ])->filter();
                                    @endphp
                                    @if ($geotagRows->isNotEmpty())
                                        <div class="mt-2 space-y-1">
                                            @foreach ($geotagRows as $geotagLabel => $geotag)
                                                @php
                                                    $geotagText = $geotag->address ?: $geotag->coordinateLabel();
                                                    $geotagTitle = $geotagLabel.' · '.$geotag->coordinateLabel()
                                                        .($geotag->accuracyLabel() ? ' · '.$geotag->accuracyLabel() : '')
                                                        .' — buka di Google Maps';
                                                @endphp
                                                <a href="{{ $geotag->mapsUrl() }}"
                                                   target="_blank"
                                                   rel="noopener noreferrer"
                                                   class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2 py-1 text-xs font-medium text-brand-700 hover:bg-brand-50 hover:text-brand-800 dark:bg-slate-800 dark:text-brand-300 dark:hover:bg-slate-700"
                                                   style="max-width: 200px;"
                                                   title="{{ $geotagTitle }}"
                                                   aria-label="{{ $geotagTitle }}">
                                                    <x-icon name="map-pin" class="size-3 shrink-0" />
                                                    <span class="truncate" style="min-width: 0;">{{ $geotagLabel }}: {{ $geotagText }}</span>
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

            @endif
        </x-data-table>

        {{-- Form bulk delete berada di luar tabel agar tidak bersarang dengan form filter. --}}
        <form id="bulk-attendance-form"
              method="POST"
              action="{{ route('admin.absensi.destroy-many') }}"
              class="hidden"
              data-bulk-form>
            @csrf
            @method('DELETE')
        </form>
    </div>
@endsection
