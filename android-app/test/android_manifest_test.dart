import 'dart:io';

import 'package:flutter_test/flutter_test.dart';

void main() {
  group('AndroidManifest', () {
    late String manifest;

    setUpAll(() {
      manifest = File('android/app/src/main/AndroidManifest.xml').readAsStringSync();
    });

    /// firebase_messaging 17.x / firebase_core 5.x menolak mengambil token FCM
    /// ("IllegalStateException: API disabled") bila meta-data ini tidak ada.
    test('mengaktifkan Firebase Installation ID untuk FCM', () {
      expect(
        manifest,
        contains('firebase_messaging_installation_id_enabled'),
        reason: 'Meta-data firebase_messaging_installation_id_enabled wajib ada '
            'agar token FCM dapat diambil.',
      );
      expect(manifest, contains('android:value="true"'));
    });

    test('memuat izin notifikasi & lokasi yang dibutuhkan', () {
      for (final permission in [
        'android.permission.INTERNET',
        'android.permission.CAMERA',
        'android.permission.ACCESS_FINE_LOCATION',
        'android.permission.POST_NOTIFICATIONS',
      ]) {
        expect(manifest, contains(permission), reason: '$permission hilang.');
      }
    });

    test('memakai network security config (HTTPS wajib)', () {
      expect(manifest, contains('android:networkSecurityConfig="@xml/network_security_config"'));
    });

    /// Tombol "Lupa password" membuka halaman web reset di browser lewat
    /// `url_launcher`; Android 11+ membutuhkan deklarasi queries ini.
    test('mengizinkan pembukaan tautan web (url_launcher)', () {
      expect(manifest, contains('android.intent.action.VIEW'));
      expect(manifest, contains('android:scheme="https"'));
    });
  });

  /// Splash screen harus memakai latar merah gelap agar serasi dengan ikon
  /// launcher (huruf M putih) hasil `scripts/generate-android-icons.php`.
  group('Splash screen', () {
    test('latar merah gelap pada launch_background', () {
      for (final path in [
        'android/app/src/main/res/drawable/launch_background.xml',
        'android/app/src/main/res/drawable-v21/launch_background.xml',
      ]) {
        final xml = File(path).readAsStringSync();

        expect(xml, contains('#B91C1C'), reason: '$path harus memakai merah gelap.');
        expect(xml, contains('#7F1D1D'), reason: '$path harus memakai merah sangat gelap.');
        expect(xml, isNot(contains('#10B981')), reason: '$path masih memakai emerald lama.');
      }
    });

    test('aset ikon launcher & splash tersedia', () {
      for (final path in [
        'android/app/src/main/res/mipmap-mdpi/ic_launcher.png',
        'android/app/src/main/res/mipmap-xxxhdpi/ic_launcher.png',
        'android/app/src/main/res/mipmap-xxxhdpi/ic_launcher_round.png',
        'android/app/src/main/res/drawable-xxxhdpi/splash_logo.png',
      ]) {
        expect(File(path).existsSync(), isTrue, reason: '$path tidak ditemukan.');
      }
    });
  });
}
