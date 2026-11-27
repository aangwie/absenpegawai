@extends('layouts.app')

@section('title', 'Pengaturan Gaji')

@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <a href="{{ route('admin.gaji.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-slate-500 hover:text-slate-700">
                <x-icon name="arrow-left" class="size-4" />
                Kembali ke pengaturan gaji
            </a>
            <h1 class="mt-2 text-xl font-bold tracking-tight text-slate-900">Gaji pokok &amp; upah lembur</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $employee->name }} · {{ $employee->position ?: 'Pegawai' }}{{ $employee->employee_code ? ' · '.$employee->employee_code : '' }}</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <form id="salary-form" method="POST" action="{{ route('admin.pegawai.gaji.update', $employee) }}" class="space-y-6 lg:col-span-2">
            @csrf
            @method('PUT')

            <div class="card card-body">
                <h3 class="text-sm font-semibold text-slate-900">1. Gaji pokok</h3>
                <p class="text-xs text-slate-500">Tentukan dasar perhitungan gaji pokok pegawai ini.</p>

                <div class="mt-4 grid gap-3 sm:grid-cols-3">
                    <label class="flex cursor-pointer gap-3 rounded-2xl border border-slate-200 bg-white p-4 transition has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50/60 has-[:checked]:ring-2 has-[:checked]:ring-brand-500/20">
                        <input type="radio" name="pay_mode" value="monthly" class="mt-0.5 size-4 text-brand-600 focus:ring-brand-500" @checked(old('pay_mode', $setting->pay_mode) === 'monthly')>
                        <span>
                            <span class="block text-sm font-semibold text-slate-900">Bulanan</span>
                            <span class="mt-0.5 block text-xs text-slate-500">Gaji pokok tetap per bulan.</span>
                        </span>
                    </label>
                    <label class="flex cursor-pointer gap-3 rounded-2xl border border-slate-200 bg-white p-4 transition has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50/60 has-[:checked]:ring-2 has-[:checked]:ring-brand-500/20">
                        <input type="radio" name="pay_mode" value="daily" class="mt-0.5 size-4 text-brand-600 focus:ring-brand-500" @checked(old('pay_mode', $setting->pay_mode) === 'daily')>
                        <span>
                            <span class="block text-sm font-semibold text-slate-900">Per 8 jam</span>
                            <span class="mt-0.5 block text-xs text-slate-500">Tarif harian dibagi jam normal.</span>
                        </span>
                    </label>
                    <label class="flex cursor-pointer gap-3 rounded-2xl border border-slate-200 bg-white p-4 transition has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50/60 has-[:checked]:ring-2 has-[:checked]:ring-brand-500/20">
                        <input type="radio" name="pay_mode" value="hourly" class="mt-0.5 size-4 text-brand-600 focus:ring-brand-500" @checked(old('pay_mode', $setting->pay_mode) === 'hourly')>
                        <span>
                            <span class="block text-sm font-semibold text-slate-900">Per jam</span>
                            <span class="mt-0.5 block text-xs text-slate-500">Setiap jam kerja dibayar.</span>
                        </span>
                    </label>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div data-rate="monthly">
                        <label for="monthly_rate" class="label">Gaji pokok per bulan (Rp)</label>
                        <input id="monthly_rate" name="monthly_rate" type="number" min="0" step="10000" class="input" value="{{ old('monthly_rate', (float) $setting->monthly_rate) }}" data-input="monthly">
                    </div>
                    <div data-rate="daily">
                        <label for="daily_rate" class="label">Gaji pokok per 8 jam (Rp)</label>
                        <input id="daily_rate" name="daily_rate" type="number" min="0" step="5000" class="input" value="{{ old('daily_rate', (float) $setting->daily_rate) }}" data-input="daily">
                    </div>
                    <div data-rate="hourly">
                        <label for="hourly_rate" class="label">Gaji pokok per jam (Rp)</label>
                        <input id="hourly_rate" name="hourly_rate" type="number" min="0" step="1000" class="input" value="{{ old('hourly_rate', (float) ($setting->hourly_rate ?? 0)) }}" data-input="hourly">
                    </div>
                </div>
            </div>

            <div class="card card-body">
                <h3 class="text-sm font-semibold text-slate-900">2. Upah lembur</h3>
                <p class="text-xs text-slate-500">Dibayar per jam untuk setiap jam kerja yang melebihi batas lembur.</p>

                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="overtime_rate" class="label">Upah lembur per jam (Rp)</label>
                        <input id="overtime_rate" name="overtime_rate" type="number" min="0" step="1000" class="input" value="{{ old('overtime_rate', (float) $setting->overtime_rate) }}" data-input="overtime">
                    </div>
                    <div>
                        <label for="work_hours_per_day" class="label">Jam kerja normal / hari</label>
                        <input id="work_hours_per_day" name="work_hours_per_day" type="number" min="1" max="24" class="input" value="{{ old('work_hours_per_day', $setting->work_hours_per_day) }}" data-input="work-hours">
                    </div>
                    <div>
                        <label for="overtime_threshold_hours" class="label">Lembur dihitung setelah (jam)</label>
                        <input id="overtime_threshold_hours" name="overtime_threshold_hours" type="number" min="1" max="24" step="0.5" class="input" value="{{ old('overtime_threshold_hours', (float) $setting->overtime_threshold_hours) }}" data-input="threshold">
                    </div>
                </div>
            </div>

            <div class="card card-body">
                <h3 class="text-sm font-semibold text-slate-900">Simulasi perhitungan</h3>
                <div class="mt-3 grid gap-3 text-sm sm:grid-cols-3">
                    <div class="rounded-xl bg-slate-50 p-3">
                        <p class="text-xs text-slate-500">Gaji pokok per bulan</p>
                        <p class="mt-1 font-bold text-slate-900" data-preview="monthly">Rp 0</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3">
                        <p class="text-xs text-slate-500">Setara per jam</p>
                        <p class="mt-1 font-bold text-slate-900" data-preview="hourly">Rp 0</p>
                    </div>
                    <div class="rounded-xl bg-amber-50 p-3">
                        <p class="text-xs text-amber-700">Contoh kerja 10 jam</p>
                        <p class="mt-1 font-bold text-amber-800" data-preview="ten">Rp 0</p>
                    </div>
                </div>
                <p class="mt-3 text-xs text-slate-500">
                    Gaji pokok bulanan dibagi hari kerja efektif (Senin–Sabtu) lalu dibayar prorata sesuai jam kehadiran. Gaji per 8 jam dibagi jam kerja normal, sedangkan gaji per jam dibayar langsung.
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
            <div class="card card-body">
                <h3 class="text-sm font-semibold text-slate-900">Ringkasan aturan</h3>
                <ul class="mt-3 space-y-3 text-sm text-slate-600">
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-emerald-600" /> Gaji pokok dihitung maksimal {{ $setting->work_hours_per_day }} jam per hari.</li>
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-emerald-600" /> Upah lembur hanya untuk jam setelah batas {{ (float) $setting->overtime_threshold_hours }} jam.</li>
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-emerald-600" /> Hari dengan jam kerja kurang dari {{ $setting->work_hours_per_day }} jam dibayar prorata.</li>
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-emerald-600" /> Absensi hari Minggu hanya dihitung jika pengajuan lembur disetujui.</li>
                </ul>
            </div>

            <div class="rounded-2xl border border-dashed border-slate-300 bg-white/60 p-4 text-xs text-slate-500">
                <p class="font-semibold text-slate-700">Contoh</p>
                <p class="mt-1">Gaji pokok Rp 200.000 per 8 jam dan upah lembur Rp 30.000/jam. Pegawai bekerja 10 jam: Rp 200.000 + (1 jam × Rp 30.000) = <strong>Rp 230.000</strong>.</p>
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
                daily: form.querySelector('[data-rate="daily"]'),
                hourly: form.querySelector('[data-rate="hourly"]'),
            };
            const inputs = {
                monthly: form.querySelector('[data-input="monthly"]'),
                daily: form.querySelector('[data-input="daily"]'),
                hourly: form.querySelector('[data-input="hourly"]'),
                overtime: form.querySelector('[data-input="overtime"]'),
                workHours: form.querySelector('[data-input="work-hours"]'),
                threshold: form.querySelector('[data-input="threshold"]'),
            };
            const previews = {
                monthly: form.querySelector('[data-preview="monthly"]'),
                hourly: form.querySelector('[data-preview="hourly"]'),
                ten: form.querySelector('[data-preview="ten"]'),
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

                const normalHours = Math.max(1, parseFloat(inputs.workHours.value) || 8);
                const threshold = parseFloat(inputs.threshold.value) || 9;
                const overtimeRate = parseFloat(inputs.overtime.value) || 0;
                const workingDays = workingDaysThisMonth();

                const monthly = parseFloat(inputs.monthly.value) || 0;
                const daily = parseFloat(inputs.daily.value) || 0;
                const hourly = parseFloat(inputs.hourly.value) || 0;

                let hourlyEquivalent;
                let monthlyEquivalent;

                if (current === 'monthly') {
                    hourlyEquivalent = monthly / (workingDays * normalHours);
                    monthlyEquivalent = monthly;
                } else if (current === 'hourly') {
                    hourlyEquivalent = hourly;
                    monthlyEquivalent = hourly * normalHours * workingDays;
                } else {
                    hourlyEquivalent = daily / normalHours;
                    monthlyEquivalent = daily * workingDays;
                }

                previews.monthly.textContent = money(monthlyEquivalent);
                previews.hourly.textContent = money(hourlyEquivalent);
                previews.ten.textContent = money(hourlyEquivalent * normalHours + Math.max(0, 10 - threshold) * overtimeRate);
            };

            form.querySelectorAll('input[name="pay_mode"]').forEach((input) => input.addEventListener('change', update));
            Object.values(inputs).forEach((input) => input?.addEventListener('input', update));
            update();
        })();
    </script>

@endpush
