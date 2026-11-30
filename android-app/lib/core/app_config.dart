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
  static const String appVersion = 'V26.12.1';
}
