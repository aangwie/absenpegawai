<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\InteractsWithTables;
use App\Http\Controllers\Controller;
use App\Models\SalarySetting;
use App\Models\User;
use App\Services\EmployeeDataPurger;
use App\Services\WhatsAppGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    use InteractsWithTables;

    public function index(Request $request): View
    {
        $search = $this->resolveSearch($request);
        $perPage = $this->resolvePerPage($request);
        $status = in_array($request->query('status'), ['active', 'inactive'], true)
            ? $request->query('status')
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
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.employees.index', [
            'employees' => $employees,
            'search' => $search,
            'perPage' => $perPage,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('admin.employees.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);

        DB::transaction(function () use ($data) {
            $employee = User::create([
                ...$data,
                'role' => User::ROLE_EMPLOYEE,
            ]);

            $employee->salarySetting()->create(SalarySetting::defaultAttributes());
        });

        return redirect()
            ->route('admin.pegawai.index')
            ->with('success', 'Pegawai berhasil ditambahkan. Jangan lupa atur gajinya.');
    }

    public function edit(User $employee): View
    {
        $this->ensureEmployee($employee);

        return view('admin.employees.edit', [
            'employee' => $employee,
        ]);
    }

    public function update(Request $request, User $employee): RedirectResponse
    {
        $this->ensureEmployee($employee);

        $data = $this->validatedData($request, $employee);

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $employee->update($data);

        return redirect()
            ->route('admin.pegawai.index')
            ->with('success', 'Data pegawai berhasil diperbarui.');
    }

    /**
     * Hapus pegawai beserta seluruh riwayatnya (absensi, lembur, ijin, gaji).
     */
    public function destroy(User $employee, EmployeeDataPurger $purger): RedirectResponse
    {
        $this->ensureEmployee($employee);

        $name = $employee->name;
        $counts = $purger->purge($employee);

        return redirect()
            ->route('admin.pegawai.index')
            ->with('success', sprintf(
                'Pegawai %s dihapus beserta seluruh riwayatnya (%d absensi, %d lembur, %d ijin, %d berkas foto).',
                $name,
                $counts['attendances'],
                $counts['overtime_requests'],
                $counts['leave_requests'],
                $counts['photos'],
            ));
    }

    /**
     * Kirim tautan pembuatan password baru ke nomor WhatsApp pegawai.
     */
    public function sendPasswordResetLink(User $employee, WhatsAppGateway $gateway): RedirectResponse
    {
        $this->ensureEmployee($employee);

        if (blank($employee->phone)) {
            return redirect()
                ->route('admin.pegawai.index')
                ->with('error', 'Pegawai '.$employee->name.' belum punya nomor WhatsApp. Lengkapi nomornya lewat tombol Edit.');
        }

        $token = Password::broker()->createToken($employee);

        $result = $gateway->sendPasswordReset($employee, route('password.reset', [
            'token' => $token,
            'email' => $employee->email,
        ]));

        return redirect()
            ->route('admin.pegawai.index')
            ->with(
                $result['success'] ? 'success' : 'error',
                $result['success']
                    ? 'Tautan reset password dikirim ke WhatsApp '.$employee->name.' ('.$result['phone_number'].').'
                    : 'Gagal mengirim tautan reset ke '.$employee->name.': '.$result['message']
            );
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, ?User $employee = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required', 'string', 'email', 'max:150',
                Rule::unique('users', 'email')->ignore($employee?->id),
            ],
            'employee_code' => [
                'nullable', 'string', 'max:30',
                Rule::unique('users', 'employee_code')->ignore($employee?->id),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'position' => ['nullable', 'string', 'max:100'],
            'joined_at' => ['nullable', 'date'],
            'password' => [$employee ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama pegawai wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan pegawai lain.',
            'employee_code.unique' => 'Kode pegawai sudah digunakan.',
            'password.required' => 'Password wajib diisi untuk pegawai baru.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function ensureEmployee(User $employee): void
    {
        abort_unless($employee->isEmployee(), 404);
    }
}
