import 'app_config.dart';

/// Satu berkas APK yang tersedia untuk diunduh.
class AppReleaseApk {
  const AppReleaseApk({
    required this.abi,
    required this.label,
    required this.url,
  });

  factory AppReleaseApk.fromJson(Map<String, dynamic> json) {
    return AppReleaseApk(
      abi: '${json['abi'] ?? ''}',
      label: '${json['label'] ?? json['abi'] ?? ''}',
      url: '${json['url'] ?? ''}',
    );
  }

  final String abi;
  final String label;
  final String url;

  bool get isRecommended => abi == 'arm64-v8a';
}

/// Dua APK resmi (ARM 64-bit dan ARM 32-bit).
const List<AppReleaseApk> defaultReleaseApks = [
  AppReleaseApk(
    abi: 'arm64-v8a',
    label: 'ARM64 (64-bit) — disarankan',
    url: AppConfig.apkArm64V8aUrl,
  ),
  AppReleaseApk(
    abi: 'armeabi-v7a',
    label: 'ARMv7 (32-bit) — perangkat lama',
    url: AppConfig.apkArmeabiV7aUrl,
  ),
];

/// Informasi versi aplikasi terbaru dari endpoint `/app-version` maupun
/// respons HTTP 426 saat aplikasi ditolak karena terlalu lama.
class AppReleaseInfo {
  const AppReleaseInfo({
    required this.minimumVersionCode,
    required this.latestVersionCode,
    required this.latestVersionName,
    required this.releaseUrl,
    required this.apks,
  });

  factory AppReleaseInfo.fromJson(Map<String, dynamic> json) {
    final rawApks = json['apks'];
    final apks = rawApks is List
        ? rawApks
            .whereType<Map<String, dynamic>>()
            .map(AppReleaseApk.fromJson)
            .where((item) => item.url.isNotEmpty)
            .toList()
        : <AppReleaseApk>[];

    return AppReleaseInfo(
      minimumVersionCode:
          (json['minimum_version_code'] as num?)?.toInt() ??
              AppConfig.minimumVersionCode,
      latestVersionCode:
          (json['latest_version_code'] as num?)?.toInt() ??
              AppConfig.appVersionCode,
      latestVersionName:
          '${json['latest_version_name'] ?? AppConfig.latestVersionName}',
      releaseUrl: '${json['release_url'] ?? AppConfig.releaseUrl}',
      apks: apks.isEmpty ? defaultReleaseApks : apks,
    );
  }

  /// Nilai bawaan bila informasi server belum/tidak bisa diambil.
  static AppReleaseInfo fallback() => AppReleaseInfo(
        minimumVersionCode: AppConfig.minimumVersionCode,
        latestVersionCode: AppConfig.appVersionCode,
        latestVersionName: AppConfig.latestVersionName,
        releaseUrl: AppConfig.releaseUrl,
        apks: defaultReleaseApks,
      );

  final int minimumVersionCode;
  final int latestVersionCode;
  final String latestVersionName;
  final String releaseUrl;
  final List<AppReleaseApk> apks;
}
