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
     *
     * Identitas akun dapat berupa email atau nomor HP yang terdaftar.
     */
    public function store(Request $request, WhatsAppGateway $gateway): RedirectResponse
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:150'],
        ], [
            'identifier.required' => 'Email atau nomor HP wajib diisi.',
            'identifier.max' => 'Email atau nomor HP maksimal 150 karakter.',
        ]);

        $identifier = trim($data['identifier']);

        $user = User::query()->where('email', $identifier)->first()
            ?? $this->findByPhone($identifier);

        if ($user !== null && $user->is_active) {
            // Admin menerima tautan di nomor HP-nya sendiri; bila nomor belum
            // diisi, tautan dikirim ke nomor penerima admin. Untuk pegawai,
            // tautan tetap dikirim ke nomor penerima admin (fallback nomor pegawai).
            $recipient = $user->isAdmin()
                ? ($user->phone ?: $this->adminRecipientNumber())
                : ($this->adminRecipientNumber() ?? $user->phone);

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
            ->with('success', 'Bila email atau nomor HP terdaftar, tautan reset password sudah dikirim ke WhatsApp admin. Hubungi admin bila tautan tidak diterima.');
    }

    /**
     * Cari akun berdasarkan nomor HP yang dinormalkan ke format `62…`.
     */
    private function findByPhone(string $identifier): ?User
    {
        // Email tidak boleh diperlakukan sebagai nomor HP.
        if (str_contains($identifier, '@')) {
            return null;
        }

        $phone = WhatsAppGateway::normalizePhone($identifier);

        if ($phone === '' || strlen($phone) < 8) {
            return null;
        }

        return User::query()
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->get()
            ->first(fn (User $user) => WhatsAppGateway::normalizePhone($user->phone) === $phone);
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
