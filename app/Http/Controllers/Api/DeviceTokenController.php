<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Pendaftaran token FCM perangkat Android.
 */
class DeviceTokenController extends Controller
{
    /**
     * Daftarkan (atau perbarui) token FCM perangkat.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'platform' => ['nullable', 'string', 'max:20'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ], [
            'token.required' => 'Token perangkat wajib dikirim.',
            'token.max' => 'Token perangkat terlalu panjang.',
        ]);

        $token = trim($data['token']);

        if ($token === '') {
            throw ValidationException::withMessages([
                'token' => 'Token perangkat tidak valid.',
            ]);
        }

        // Token yang sama bisa berpindah pemilik (mis. pegawai berganti akun
        // pada perangkat yang sama), jadi kepemilikan diperbarui.
        DeviceToken::query()->updateOrCreate(
            ['token' => $token],
            [
                'user_id' => $request->user()->id,
                'platform' => $data['platform'] ?? 'android',
                'device_name' => $data['device_name'] ?? null,
                'last_used_at' => now(),
            ]
        );

        return response()->json([
            'message' => 'Perangkat terdaftar untuk notifikasi.',
        ], 201);
    }

    /**
     * Hapus token perangkat (dipakai saat logout).
     */
    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:255'],
        ], [
            'token.required' => 'Token perangkat wajib dikirim.',
        ]);

        DeviceToken::query()
            ->where('user_id', $request->user()->id)
            ->where('token', trim($data['token']))
            ->delete();

        return response()->json([
            'message' => 'Perangkat tidak lagi menerima notifikasi.',
        ]);
    }
}
