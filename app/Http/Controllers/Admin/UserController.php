<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Menu User: mengelola akun admin yang sedang login
 * (username berupa nama + email, serta password).
 */
class UserController extends Controller
{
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
}
