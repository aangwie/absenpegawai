<?php

namespace App\Http\Middleware;

use App\Support\AndroidRelease;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menolak permintaan API dari aplikasi Android versi lama.
 *
 * Header `X-App-Version-Code` wajib dikirim oleh aplikasi. Bila tidak ada
 * atau lebih kecil dari versi minimum, server membalas HTTP 426 Upgrade
 * Required lengkap dengan tautan unduhan APK terbaru.
 */
class EnsureAndroidAppVersion
{
    public function handle(Request $request, Closure $next): Response
    {
        $raw = $request->header(AndroidRelease::HEADER);
        $versionCode = is_numeric($raw) ? (int) $raw : 0;

        if ($versionCode >= AndroidRelease::MIN_VERSION_CODE) {
            return $next($request);
        }

        $info = AndroidRelease::info();

        return response()->json([
            'message' => 'Versi aplikasi Anda sudah tidak didukung. Silakan perbarui ke '.AndroidRelease::LATEST_VERSION_NAME.'.',
            'code' => 'app_version_unsupported',
            'update_required' => true,
            'current_version_code' => $versionCode,
            'minimum_version_code' => $info['minimum_version_code'],
            'latest_version_code' => $info['latest_version_code'],
            'latest_version_name' => $info['latest_version_name'],
            'release_url' => $info['release_url'],
            'download_url' => $info['download_url'],
            'apks' => $info['apks'],
        ], 426);
    }
}
