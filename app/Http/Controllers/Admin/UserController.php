<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\WhatsAppGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as ValidatorContract;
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
}
