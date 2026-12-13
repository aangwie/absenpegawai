<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\InteractsWithTables;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\WhatsAppGateway;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as ValidatorContract;
use Illuminate\View\View;

/**
 * Menu User:
 * - CRUD akun administrator (menambah admin lain), dan
 * - pengaturan akun admin yang sedang login (username, password, nomor WhatsApp).
 */
class UserController extends Controller
{
    use InteractsWithTables;

    /**
     * Daftar seluruh akun administrator.
     */
    public function index(Request $request): View
    {
        $search = $this->resolveSearch($request);
        $perPage = $this->resolvePerPage($request);

        $users = $this->adminQuery()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
            'perPage' => $perPage,
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedAdminData($request);

        User::create([
            ...$data,
            'role' => User::ROLE_ADMIN,
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Admin baru berhasil ditambahkan.');
    }

    public function editAdmin(User $user): View
    {
        $this->ensureAdmin($user);

        return view('admin.users.edit', [
            'user' => $user,
        ]);
    }

    public function updateAdmin(Request $request, User $user): RedirectResponse
    {
        $this->ensureAdmin($user);

        $data = $this->validatedAdminData($request, $user);

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        if ($user->is(auth()->user()) && ! $data['is_active']) {
            return back()
                ->withInput()
                ->with('error', 'Anda tidak dapat menonaktifkan akun yang sedang Anda gunakan.');
        }

        $user->update($data);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Data admin berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->ensureAdmin($user);

        if ($user->is(auth()->user())) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'Anda tidak dapat menghapus akun yang sedang Anda gunakan.');
        }

        if ($this->adminQuery()->count() <= 1) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'Minimal harus ada satu admin yang tersisa.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Admin '.$name.' berhasil dihapus.');
    }

    /**
     * Halaman akun admin yang sedang login.
     */
    public function edit(Request $request): View
    {
        return view('admin.user.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Simpan username admin: nama tampilan dan email yang dipakai untuk login.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required', 'string', 'email', 'max:150',
                Rule::unique('users', 'email')->ignore($user->getKey()),
            ],
        ], [
            'name.required' => 'Nama admin wajib diisi.',
            'name.max' => 'Nama admin maksimal 100 karakter.',
            'email.required' => 'Email (username login) wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 150 karakter.',
            'email.unique' => 'Email sudah dipakai akun lain.',
        ]);

        $user->update($data);

        return redirect()
            ->route('admin.user.index')
            ->with('success', 'Username berhasil diperbarui. Gunakan email baru saat login berikutnya.');
    }

    /**
     * Simpan dua nomor WhatsApp admin: pengirim notifikasi & penerima notifikasi.
     *
     * Nomor pengirim dan penerima **wajib berbeda** — admin tidak boleh memakai
     * satu nomor untuk keduanya, termasuk bila ditulis dengan format berbeda
     * (mis. `0812…` dan `+62 812…` dianggap nomor yang sama).
     */
    public function updateWhatsApp(Request $request, WhatsAppGateway $gateway): RedirectResponse
    {
        $rules = [
            'whatsapp_sender' => ['required', 'string', 'max:25', 'regex:/^[0-9+()\-\s]+$/'],
            'whatsapp_recipient' => ['required', 'string', 'max:25', 'regex:/^[0-9+()\-\s]+$/'],
        ];

        $messages = [
            'whatsapp_sender.required' => 'Nomor pengirim notifikasi wajib diisi.',
            'whatsapp_sender.regex' => 'Nomor pengirim hanya boleh berisi angka, spasi, +, -, atau tanda kurung.',
            'whatsapp_recipient.required' => 'Nomor penerima notifikasi wajib diisi.',
            'whatsapp_recipient.regex' => 'Nomor penerima hanya boleh berisi angka, spasi, +, -, atau tanda kurung.',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        $validator->after(function (ValidatorContract $validator) use ($request, $gateway): void {
            $sender = $gateway->normalizePhone((string) $request->input('whatsapp_sender'));
            $recipient = $gateway->normalizePhone((string) $request->input('whatsapp_recipient'));

            if ($sender === '' || $recipient === '') {
                return;
            }

            if ($sender === $recipient) {
                $validator->errors()->add(
                    'whatsapp_recipient',
                    'Nomor pengirim dan nomor penerima tidak boleh sama. Gunakan dua nomor WhatsApp yang berbeda.'
                );
            }
        });

        $data = $validator->validate();

        $request->user()->update([
            'whatsapp_sender' => (string) $data['whatsapp_sender'],
            'whatsapp_recipient' => (string) $data['whatsapp_recipient'],
        ]);

        return redirect()
            ->route('admin.user.index')
            ->with('success', 'Nomor WhatsApp notifikasi disimpan. Notifikasi pengajuan pegawai akan dikirim dari '.$gateway->normalizePhone($data['whatsapp_sender']).' ke '.$gateway->normalizePhone($data['whatsapp_recipient']).'.');
    }

    /**
     * Ganti password admin. Password saat ini wajib benar sebagai konfirmasi.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini tidak cocok.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        // Cast "hashed" pada model User otomatis mengenkripsi nilai ini.
        $request->user()->update([
            'password' => (string) $request->input('password'),
        ]);

        return redirect()
            ->route('admin.user.index')
            ->with('success', 'Password berhasil diganti. Gunakan password baru saat login berikutnya.');
    }

    /**
     * @return Builder<User>
     */
    private function adminQuery(): Builder
    {
        return User::query()->where('role', User::ROLE_ADMIN);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedAdminData(Request $request, ?User $user = null): array
    {
        $phone = WhatsAppGateway::normalizePhone((string) $request->input('phone'));

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required', 'string', 'email', 'max:150',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]+$/'],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama admin wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan akun lain.',
            'phone.regex' => 'Nomor HP hanya boleh berisi angka, spasi, +, -, atau tanda kurung.',
            'phone.max' => 'Nomor HP maksimal 30 karakter.',
            'password.required' => 'Password wajib diisi untuk admin baru.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        // Nomor HP harus unik secara isi, bukan hanya teks persisnya:
        // `0812…`, `+62 812…`, dan `62812…` dianggap nomor yang sama.
        $validator->after(function (ValidatorContract $validator) use ($phone, $user): void {
            if ($phone === '') {
                return;
            }

            $query = User::query()
                ->whereNotNull('phone')
                ->where('phone', '!=', '');

            if ($user !== null) {
                $query->whereKeyNot($user->getKey());
            }

            $duplicate = $query
                ->get(['id', 'phone'])
                ->first(fn (User $existing) => WhatsAppGateway::normalizePhone($existing->phone) === $phone);

            if ($duplicate !== null) {
                $validator->errors()->add('phone', 'Nomor HP sudah terdaftar pada akun lain.');
            }
        });

        $data = $validator->validate();
        $data['phone'] = $phone !== '' ? $phone : null;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function ensureAdmin(User $user): void
    {
        abort_unless($user->isAdmin(), 404);
    }
}
