<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\InteractsWithTables;
use App\Http\Controllers\Controller;
use App\Models\SalarySetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SalarySettingController extends Controller
{
    use InteractsWithTables;

    public function index(Request $request): View
    {
        $search = $this->resolveSearch($request);
        $perPage = $this->resolvePerPage($request);
        $modes = SalarySetting::modeOptions();
        $mode = in_array($request->query('pay_mode'), array_keys($modes), true)
            ? $request->query('pay_mode')
            : null;

        $employees = User::query()
            ->employees()
            ->with('salarySetting')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('employee_code', 'like', "%{$search}%");
                });
            })
            ->when($mode, fn ($query) => $query->whereHas('salarySetting', fn ($query) => $query->where('pay_mode', $mode)))
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.salaries.index', [
            'employees' => $employees,
            'modes' => $modes,
            'mode' => $mode,
            'search' => $search,
            'perPage' => $perPage,
        ]);
    }

    public function edit(User $employee): View
    {
        $this->ensureEmployee($employee);

        $setting = $employee->salarySetting()->firstOrCreate([], SalarySetting::defaultAttributes());

        return view('admin.salaries.edit', [
            'employee' => $employee,
            'setting' => $setting,
        ]);
    }

    public function update(Request $request, User $employee): RedirectResponse
    {
        $this->ensureEmployee($employee);

        $data = $request->validate([
            'pay_mode' => ['required', Rule::in(array_keys(SalarySetting::modeOptions()))],
            'monthly_rate' => ['nullable', 'numeric', 'min:0', 'required_if:pay_mode,monthly'],
            'daily_rate' => ['nullable', 'numeric', 'min:0', 'required_if:pay_mode,daily'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0', 'required_if:pay_mode,hourly'],
            'overtime_rate' => ['required', 'numeric', 'min:0'],
            'work_hours_per_day' => ['required', 'integer', 'between:1,24'],
            'overtime_threshold_hours' => ['required', 'numeric', 'gte:work_hours_per_day', 'max:24'],
        ], [
            'pay_mode.required' => 'Pilih jenis gaji pokok.',
            'pay_mode.in' => 'Jenis gaji pokok tidak valid.',
            'monthly_rate.required_if' => 'Gaji pokok bulanan wajib diisi.',
            'daily_rate.required_if' => 'Gaji pokok per 8 jam wajib diisi.',
            'hourly_rate.required_if' => 'Gaji pokok per jam wajib diisi.',
            'overtime_rate.required' => 'Upah lembur per jam wajib diisi.',
            'overtime_rate.min' => 'Upah lembur tidak boleh negatif.',
            'work_hours_per_day.between' => 'Jam kerja normal harus antara 1 sampai 24 jam.',
            'overtime_threshold_hours.gte' => 'Batas lembur tidak boleh lebih kecil dari jam kerja normal.',
        ]);

        // Kolom tarif tidak boleh null agar konsisten dengan skema database.
        foreach (['monthly_rate', 'daily_rate', 'hourly_rate'] as $field) {
            $data[$field] = (float) ($data[$field] ?? 0);
        }

        $employee->salarySetting()->updateOrCreate([], $data);

        return redirect()
            ->route('admin.gaji.index')
            ->with('success', 'Gaji pokok dan upah lembur '.$employee->name.' berhasil disimpan.');
    }

    private function ensureEmployee(User $employee): void
    {
        abort_unless($employee->isEmployee(), 404);
    }
}
