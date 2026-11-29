import 'package:absen_client/core/fcm_service.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  group('FcmService', () {
    test('tidak tersedia sebelum init berhasil', () {
      final fcm = FcmService();

      expect(fcm.isAvailable, isFalse);
    });

    test('token mengembalikan null bila Firebase belum dikonfigurasi', () async {
      final fcm = FcmService();

      // Pada unit test tidak ada google-services.json sehingga init gagal
      // dan token harus null (bukan melempar exception).
      await expectLater(fcm.token(), completion(isNull));
    });

    test('stream default kosong & aman dipakai', () {
      final fcm = FcmService();

      expect(fcm.onTokenRefresh, isA<Stream<String>>());
      expect(fcm.onForegroundMessage, isA<Stream<Object?>>());
      expect(fcm.onMessageOpenedApp, isA<Stream<Object?>>());
    });

    test('registerBackgroundHandler tidak melempar saat Firebase absen', () async {
      final fcm = FcmService();

      await expectLater(fcm.registerBackgroundHandler(), completes);
    });
  });
}
