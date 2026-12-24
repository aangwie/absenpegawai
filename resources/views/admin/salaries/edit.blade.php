@extends('layouts.app')

@section('title', 'Pengaturan Gaji')

@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <a href="{{ route('admin.gaji.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200">
                <x-icon name="arrow-left" class="size-4" />
                Kembali ke pengaturan gaji
            </a>
            <h1 class="mt-2 text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Gaji pokok &amp; upah lembur</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $employee->name }} · {{ $employee->position ?: 'Pegawai' }}{{ $employee->employee_code ? ' · '.$employee->employee_code : '' }}</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <form id="salary-form" method="POST" action="{{ route('admin.pegawai.gaji.update', $employee) }}" class="space-y-6 lg:col-span-2">
            @csrf
            @method('PUT')

            <div class="card card-soft-violet card-body">
                <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">1. Skema gaji pokok</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">Pilih dasar perhitungan gaji pokok pegawai ini.</p>

                <div class="mt-4 grid gap-3 sm:grid-cols-3">
                    <label class="flex cursor-pointer gap-3 rounded-2xl border border-brand-200 bg-gradient-to-br from-brand-50 via-white to-violet-50 p-4 transition hover:border-brand-300 hover:shadow-md hover:shadow-brand-500/10 has-[:checked]:border-brand-500 has-[:checked]:from-brand-100 has-[:checked]:via-indigo-50 has-[:checked]:to-violet-100 has-[:checked]:ring-2 has-[:checked]:ring-brand-500/25 dark:border-brand-500/30 dark:from-slate-900 dark:via-brand-500/10 dark:to-slate-900 dark:hover:border-brand-400/50">
                        <input type="radio" name="pay_mode" value="monthly" class="mt-0.5 size-4 text-brand-600 dark:text-brand-400 focus:ring-brand-500" @checked(old('pay_mode', $setting->pay_mode) === 'monthly')>
                        <span>
                            <span class="block text-sm font-semibold text-brand-900 dark:text-slate-100">Bulanan</span>
                            <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">Gaji pokok tetap per bulan, jumlah hari diabaikan.</span>
                        </span>
                    </label>
                    <label class="flex cursor-pointer gap-3 rounded-2xl border border-sky-200 bg-gradient-to-br from-sky-50 via-white to-cyan-50 p-4 transition hover:border-sky-300 hover:shadow-md hover:shadow-sky-500/10 has-[:checked]:border-sky-500 has-[:checked]:from-sky-100 has-[:checked]:via-cyan-50 has-[:checked]:to-teal-100 has-[:checked]:ring-2 has-[:checked]:ring-sky-500/25 dark:border-sky-500/30 dark:from-slate-900 dark:via-sky-500/10 dark:to-slate-900 dark:hover:border-sky-400/50">
                        <input type="radio" name="pay_mode" value="weekly" class="mt-0.5 size-4 text-sky-600 dark:text-sky-400 focus:ring-sky-500" @checked(old('pay_mode', $setting->pay_mode) === 'weekly')>
                        <span>
                            <span class="block text-sm font-semibold text-sky-900 dark:text-slate-100">Mingguan</span>
                            <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">Gaji per minggu, dihitung (hari masuk ÷ 4).</span>
                        </span>
                    </label>
                    <label class="flex cursor-pointer gap-3 rounded-2xl border border-emerald-200 bg-gradient-to-br from-emerald-50 via-white to-teal-50 p-4 transition hover:border-emerald-300 hover:shadow-md hover:shadow-emerald-500/10 has-[:checked]:border-emerald-500 has-[:checked]:from-emerald-100 has-[:checked]:via-teal-50 has-[:checked]:to-cyan-100 has-[:checked]:ring-2 has-[:checked]:ring-emerald-500/25 dark:border-emerald-500/30 dark:from-slate-900 dark:via-emerald-500/10 dark:to-slate-900 dark:hover:border-emerald-400/50">
                        <input type="radio" name="pay_mode" value="daily" class="mt-0.5 size-4 text-emerald-600 dark:text-emerald-400 focus:ring-emerald-500" @checked(old('pay_mode', $setting->pay_mode) === 'daily')>
                        <span>
                            <span class="block text-sm font-semibold text-emerald-900 dark:text-slate-100">Harian</span>
                            <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">Gaji per hari × jumlah hari masuk.</span>
                        </span>
                    </label>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div data-rate="monthly">
                        <label for="monthly_rate" class="label">Gaji pokok per bulan (Rp)</label>
                        <input id="monthly_rate" name="monthly_rate" type="number" min="0" step="10000" class="input" value="{{ old('monthly_rate', (float) $setting->monthly_rate) }}" data-input="monthly">
                    </div>
                    <div data-rate="weekly">
                        <label for="weekly_rate" class="label">Gaji pokok per minggu (Rp)</label>
                        <input id="weekly_rate" name="weekly_rate" type="number" min="0" step="5000" class="input" value="{{ old('weekly_rate', (float) ($setting->weekly_rate ?? 0)) }}" data-input="weekly">
                    </div>
                    <div data-rate="daily">
                        <label for="daily_rate" class="label">Gaji pokok per hari (Rp)</label>
                        <input id="daily_rate" name="daily_rate" type="number" min="0" step="5000" class="input" value="{{ old('daily_rate', (float) $setting->daily_rate) }}" data-input="daily">
                    </div>
                </div>
            </div>

            <div class="card card-soft-amber card-body">
                <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">2. Upah lembur</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">Dibayar per jam, hanya untuk lembur yang disetujui admin dan maksimal sesuai batas jam yang disetujui.</p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="overtime_rate" class="label">Upah lembur per jam (Rp)</label>
                        <input id="overtime_rate" name="overtime_rate" type="number" min="0" step="1000" class="input" value="{{ old('overtime_rate', (float) $setting->overtime_rate) }}" data-input="overtime">
                    </div>
                    <div>
                        <label for="work_hours_per_day" class="label">Jam kerja normal / hari</label>
                        <input id="work_hours_per_day" name="work_hours_per_day" type="number" min="1" max="24" class="input" value="{{ old('work_hours_per_day', $setting->work_hours_per_day) }}" data-input="work-hours">
                    </div>
                </div>
                <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">Jendela absen pulang dan lembur terbuka setelah jam kerja normal di atas terpenuhi sejak absen masuk. Contoh: masuk 06:00 dengan 8 jam kerja → pulang/lembur mulai 14:00.</p>
            </div>

            <div class="card card-soft-emerald card-body">
                <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Simulasi perhitungan</h3>
                <div class="mt-3 grid gap-3 text-sm sm:grid-cols-3">
                    <div class="rounded-xl bg-slate-50 dark:bg-slate-800/50 p-3">
                        <p class="text-xs text-slate-500 dark:text-slate-400">Setara gaji per bulan</p>
                        <p class="mt-1 font-bold text-slate-900 dark:text-slate-100" data-preview="monthly">Rp 0</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 dark:bg-slate-800/50 p-3">
                        <p class="text-xs text-slate-500 dark:text-slate-400">Setara gaji per minggu</p>
                        <p class="mt-1 font-bold text-slate-900 dark:text-slate-100" data-preview="weekly">Rp 0</p>
                    </div>
                    <div class="rounded-xl bg-amber-50 dark:bg-amber-500/10 p-3">
                        <p class="text-xs text-amber-700 dark:text-amber-300">Contoh 4 hari masuk + 1 jam lembur</p>
                        <p class="mt-1 font-bold text-amber-800 dark:text-amber-200" data-preview="four-days">Rp 0</p>
                    </div>
                </div>
                <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">
                    Bulanan: gaji bulanan tetap. Mingguan: (hari masuk ÷ 4) × gaji mingguan. Harian: hari masuk × gaji harian. Upah lembur = jam lembur × upah per jam, hanya untuk pengajuan yang disetujui admin.
                </p>
            </div>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.gaji.index') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary">
                    <x-icon name="check" class="size-4" />
                    Simpan Gaji
                </button>
            </div>

        </form>

        <div class="space-y-6">
            <div class="card card-soft-sky card-body">
                <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Ringkasan aturan</h3>
                <ul class="mt-3 space-y-3 text-sm text-slate-600 dark:text-slate-400">
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" /> Hari dihitung masuk jika absen masuk dan absen pulang sama-sama ada.</li>
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" /> Skema bulanan mengabaikan jumlah hari; skema mingguan memakai (hari masuk ÷ 4); skema harian memakai hari masuk.</li>
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" /> Lembur wajib diajukan dan disetujui admin. Hitungannya dibatasi jam yang disetujui.</li>
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" /> Lembur mulai dihitung saat jam kerja normal ({{ $setting->work_hours_per_day }} jam) terpenuhi sejak absen masuk, sama untuk hari kerja maupun hari Minggu.</li>
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" /> Waktu persetujuan admin tidak menggeser awal lembur; batas akhirnya tetap mengikuti jam yang disetujui.</li>
                </ul>
            </div>

            <div class="rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-white/60 dark:bg-slate-800/50 p-4 text-xs text-slate-500 dark:text-slate-400">
                <p class="font-semibold text-slate-700 dark:text-slate-300">Contoh</p>
                <p class="mt-1">Gaji harian Rp 200.000, masuk 5 hari, lembur disetujui 2 jam dengan upah Rp 30.000/jam: (5 × Rp 200.000) + (2 × Rp 30.000) = <strong>Rp 1.060.000</strong>.</p>
            </div>
        </div>

    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.getElementById('salary-form');
            if (!form) return;

            const blocks = {
                monthly: form.querySelector('[data-rate="monthly"]'),
                weekly: form.querySelector('[data-rate="weekly"]'),
                daily: form.querySelector('[data-rate="daily"]'),
            };
            const inputs = {
                monthly: form.querySelector('[data-input="monthly"]'),
                weekly: form.querySelector('[data-input="weekly"]'),
                daily: form.querySelector('[data-input="daily"]'),
                overtime: form.querySelector('[data-input="overtime"]'),
                workHours: form.querySelector('[data-input="work-hours"]'),
            };
            const previews = {
                monthly: form.querySelector('[data-preview="monthly"]'),
                weekly: form.querySelector('[data-preview="weekly"]'),
                fourDays: form.querySelector('[data-preview="four-days"]'),
            };

            const money = (value) => new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                maximumFractionDigits: 0,
            }).format(Number.isFinite(value) ? value : 0);

            const mode = () => form.querySelector('input[name="pay_mode"]:checked')?.value || 'daily';

            const workingDaysThisMonth = () => {
                const now = new Date();
                const lastDay = new Date(now.getFullYear(), now.getMonth() + 1, 0).getDate();
                let days = 0;

                for (let day = 1; day <= lastDay; day++) {
                    if (new Date(now.getFullYear(), now.getMonth(), day).getDay() !== 0) {
                        days++;
                    }
                }

                return Math.max(1, days);
            };

            const update = () => {
                const current = mode();

                Object.entries(blocks).forEach(([key, block]) => {
                    block?.classList.toggle('hidden', key !== current);
                });

                const overtimeRate = parseFloat(inputs.overtime.value) || 0;
                const workingDays = workingDaysThisMonth();

                const monthly = parseFloat(inputs.monthly.value) || 0;
                const weekly = parseFloat(inputs.weekly.value) || 0;
                const daily = parseFloat(inputs.daily.value) || 0;

                let monthlyEquivalent;
                let weeklyEquivalent;
                let fourDaysBase;

                if (current === 'monthly') {
                    monthlyEquivalent = monthly;
                    weeklyEquivalent = monthly / (workingDays / 4);
                    fourDaysBase = monthly;
                } else if (current === 'weekly') {
                    monthlyEquivalent = weekly * (workingDays / 4);
                    weeklyEquivalent = weekly;
                    fourDaysBase = weekly;
                } else {
                    monthlyEquivalent = daily * workingDays;
                    weeklyEquivalent = daily * 5;
                    fourDaysBase = daily * 4;
                }

                previews.monthly.textContent = money(monthlyEquivalent);
                previews.weekly.textContent = money(weeklyEquivalent);
                previews.fourDays.textContent = money(fourDaysBase + overtimeRate);
            };

            form.querySelectorAll('input[name="pay_mode"]').forEach((input) => input.addEventListener('change', update));
            Object.values(inputs).forEach((input) => input?.addEventListener('input', update));
            update();
        })();
    </script>

@endpush
