/// Konfigurasi aplikasi.
class AppConfig {
  const AppConfig._();

  /// Alamat API Laravel bawaan (server produksi).
  ///
  /// Nilai ini bisa diubah dari layar login / tab Profil dan disimpan di
  /// perangkat, misalnya untuk pengembangan lokal:
  /// - Emulator: http://10.0.2.2:8000/api
  /// - Perangkat fisik: http://IP-LAN-KOMPUTER:8000/api
  static const String defaultBaseUrl = 'https://absensipegawai.medianetkom.net/api';

  static const String appName = 'Absen Pegawai';

  /// Versi yang ditampilkan di layar Profil. Samakan dengan `version` pada
  /// `pubspec.yaml` saat merilis APK baru.
  static const String appVersion = 'V26.12.5';

  /// Android versionCode (bagian setelah `+` pada pubspec.yaml) yang dikirim
  /// ke server lewat header `X-App-Version-Code`.
  static const int appVersionCode = 261205;

  /// Versi minimum yang diterima server dan nama versi terbaru.
  static const int minimumVersionCode = 261205;
  static const String latestVersionName = 'V26.12.5';

  /// Halaman rilis APK di GitHub.
  static const String releaseUrl =
      'https://github.com/aangwie/absenpegawai/releases/tag/android-latest';
  static const String releasePageUrl =
      'https://github.com/aangwie/absenpegawai/releases/download/android-latest';

  /// Tautan unduhan dua APK resmi (ARM 64-bit dan ARM 32-bit).
  static const String apkArm64V8aUrl =
      '$releasePageUrl/absen-pegawai-arm64-v8a.apk';
  static const String apkArmeabiV7aUrl =
      '$releasePageUrl/absen-pegawai-armeabi-v7a.apk';

  /// Halaman web untuk meminta tautan reset password.
  ///
  /// Tautan pembuatan password baru dikirim ke **nomor WhatsApp** pegawai,
  /// sehingga prosesnya dibuka di browser (halaman web), bukan di dalam
  /// aplikasi.
  static const String forgotPasswordPath = '/lupa-password';

  /// Ubah base URL API (`.../api`) menjadi URL halaman web pada host yang sama.
  ///
  /// Contoh: `https://absensipegawai.medianetkom.net/api` + `/lupa-password`
  /// → `https://absensipegawai.medianetkom.net/lupa-password`.
  static String webUrl(String apiBaseUrl, String path) {
    var base = apiBaseUrl.trim();

    if (base.isEmpty) {
      base = defaultBaseUrl;
    }

    while (base.endsWith('/')) {
      base = base.substring(0, base.length - 1);
    }

    if (base.endsWith('/api')) {
      base = base.substring(0, base.length - '/api'.length);
    }

    final suffix = path.startsWith('/') ? path : '/$path';

    return '$base$suffix';
  }

  /// URL halaman "lupa password" pada server yang sedang dipakai.
  static String forgotPasswordUrl(String apiBaseUrl) =>
      webUrl(apiBaseUrl, forgotPasswordPath);
}
