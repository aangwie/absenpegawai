import 'package:absen_client/core/app_config.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  group('AppConfig.webUrl', () {
    test('membuang segmen /api dari base URL API', () {
      expect(
        AppConfig.forgotPasswordUrl(
          'https://absensipegawai.medianetkom.net/api',
        ),
        'https://absensipegawai.medianetkom.net/lupa-password',
      );
    });

    test('membuang garis miring di akhir', () {
      expect(
        AppConfig.forgotPasswordUrl(
          'https://absensipegawai.medianetkom.net/api/',
        ),
        'https://absensipegawai.medianetkom.net/lupa-password',
      );
    });

    test('mendukung base URL tanpa /api (server lokal)', () {
      expect(
        AppConfig.forgotPasswordUrl('http://10.0.2.2:8000'),
        'http://10.0.2.2:8000/lupa-password',
      );
    });

    test('memakai server bawaan bila base URL kosong', () {
      expect(
        AppConfig.forgotPasswordUrl('   '),
        'https://absensipegawai.medianetkom.net/lupa-password',
      );
    });

    test('menambahkan garis miring pada path tanpa awalan', () {
      expect(
        AppConfig.webUrl('https://contoh.test/api', 'lupa-password'),
        'https://contoh.test/lupa-password',
      );
    });

    test('tidak mengubah host yang mengandung kata api', () {
      expect(
        AppConfig.webUrl('https://api.contoh.test/api', '/lupa-password'),
        'https://api.contoh.test/lupa-password',
      );
    });
  });
}
