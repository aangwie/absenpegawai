<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\WhatsAppGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

/**
 * Lupa password: tautan pembuatan password baru dikirim ke **nomor WhatsApp
 * admin (penerima notifikasi)** agar admin dapat meneruskannya ke pemilik
 * email. Bila nomor admin belum diatur, tautan dikirim ke nomor pengguna.
 */
class PasswordResetController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Buat token reset lalu kirim tautannya lewat gateway WhatsApp.
     */
    public function store(Request $request, WhatsAppGateway $gateway): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $user = User::query()->where('email', $data['email'])->first();

        if ($user !== null && $user->is_active) {
            // Permintaan reset dikirim ke nomor penerima admin; nomor pengguna
            // hanya dipakai sebagai cadangan bila admin belum mengaturnya.
            $recipient = $this->adminRecipientNumber() ?? $user->phone;

            if (filled($recipient)) {
                $token = Password::broker()->createToken($user);

                $result = $gateway->sendPasswordResetTo($user, route('password.reset', [
                    'token' => $token,
                    'email' => $user->email,
                ]), $recipient);

                if (! $result['success']) {
                    Log::warning('Tautan reset password gagal dikirim via WhatsApp: '.$result['message']);
                }
            }
        }

        // Pesan dibuat netral agar keberadaan akun tidak dapat ditebak.
        return redirect()
            ->route('login')
            ->with('success', 'Bila email terdaftar, tautan reset password sudah dikirim ke WhatsApp admin. Hubungi admin bila tautan tidak diterima.');
    }

    /**
     * Nomor penerima notifikasi milik admin aktif pertama.
     */
    private function adminRecipientNumber(): ?string
    {
        $number = User::query()
            ->where('role', User::ROLE_ADMIN)
            ->whereNotNull('whatsapp_recipient')
            ->where('whatsapp_recipient', '!=', '')
            ->orderBy('id')
            ->value('whatsapp_recipient');

        return filled($number) ? (string) $number : null;
    }

    public function edit(Request $request, string $token): View|RedirectResponse
    {
        $email = (string) $request->query('email', '');
        $user = $email !== '' ? User::query()->where('email', $email)->first() : null;

        if ($user === null || ! Password::broker()->tokenExists($user, $token)) {
            return redirect()
                ->route('password.request')
                ->with('error', 'Tautan reset password tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.');
        }

        return view('auth.reset-password', [
            'token' => $token,
            'email' => $user->email,
        ]);
    }

    /**
     * Simpan password baru bila token masih berlaku.
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'token.required' => 'Token reset password tidak ditemukan. Silakan minta tautan baru.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $status = Password::broker()->reset($data, function (User $user, string $password): void {
            // Cast "hashed" pada model User otomatis mengenkripsi nilai ini.
            $user->update(['password' => $password]);
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()
                ->withInput($request->only('email'))
                ->with('error', 'Tautan reset password tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.');
        }

        return redirect()
            ->route('login')
            ->with('success', 'Password berhasil diperbarui. Silakan masuk dengan password baru.');
    }
}
