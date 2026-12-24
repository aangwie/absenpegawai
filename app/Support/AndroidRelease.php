<?php

namespace App\Support;

/**
 * Sumber kebenaran versi rilis aplikasi Android.
 *
 * Naikkan MIN_VERSION_CODE dan LATEST_VERSION_CODE setiap kali rilis APK
 * baru dipublikasikan. Server menolak (HTTP 426) permintaan dari aplikasi
 * dengan versionCode di bawah MIN_VERSION_CODE agar pengguna segera
 * memperbarui aplikasi.
 */
class AndroidRelease
{
    public const REPOSITORY = 'aangwie/absenpegawai';

    public const RELEASE_TAG = 'android-latest';

    public const MIN_VERSION_CODE = 261202;

    public const LATEST_VERSION_CODE = 261202;

    public const LATEST_VERSION_NAME = 'V26.12.2';

    public const HEADER = 'X-App-Version-Code';

    public const RELEASE_URL = 'https://github.com/'.self::REPOSITORY.'/releases/tag/'.self::RELEASE_TAG;

    /**
     * Daftar APK yang didukung (hanya dua arsitektur ARM).
     *
     * @return array<int, array{abi: string, label: string, filename: string, url: string, recommended: bool}>
     */
    public static function apks(): array
    {
        return [
            [
                'abi' => 'arm64-v8a',
                'label' => 'ARM64 (64-bit) — disarankan',
                'filename' => 'absen-pegawai-arm64-v8a.apk',
                'url' => self::downloadUrl('absen-pegawai-arm64-v8a.apk'),
                'recommended' => true,
            ],
            [
                'abi' => 'armeabi-v7a',
                'label' => 'ARMv7 (32-bit) — perangkat lama',
                'filename' => 'absen-pegawai-armeabi-v7a.apk',
                'url' => self::downloadUrl('absen-pegawai-armeabi-v7a.apk'),
                'recommended' => false,
            ],
        ];
    }

    public static function downloadUrl(string $filename): string
    {
        return 'https://github.com/'.self::REPOSITORY.'/releases/download/'.self::RELEASE_TAG.'/'.$filename;
    }

    /**
     * Informasi versi dan tautan unduhan untuk API maupun halaman dashboard.
     *
     * @return array<string, mixed>
     */
    public static function info(): array
    {
        return [
            'minimum_version_code' => self::MIN_VERSION_CODE,
            'latest_version_code' => self::LATEST_VERSION_CODE,
            'latest_version_name' => self::LATEST_VERSION_NAME,
            'release_url' => self::RELEASE_URL,
            'download_url' => self::apks()[0]['url'],
            'apks' => self::apks(),
        ];
    }
}
