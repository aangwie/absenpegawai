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
  });
}
