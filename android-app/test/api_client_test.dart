import 'dart:convert';

import 'package:absen_client/core/api_client.dart';
import 'package:absen_client/core/api_exception.dart';
import 'package:absen_client/core/app_config.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

void main() {
  test('ApiClient mengirim header versi aplikasi pada setiap permintaan', () async {
    late http.Request captured;

    final client = ApiClient(
      baseUrl: 'https://contoh.test/api',
      httpClient: MockClient((request) async {
        captured = request;
        return http.Response(jsonEncode({'ok': true}), 200, headers: {
          'content-type': 'application/json',
        });
      }),
    );

    await client.get('/app-version');

    expect(
      captured.headers['X-App-Version-Code'],
      '${AppConfig.appVersionCode}',
    );
    expect(captured.headers['Accept'], 'application/json');
  });

  test('ApiClient memanggil onUpdateRequired ketika server membalas 426', () async {
    Map<String, dynamic>? updatePayload;

    final client = ApiClient(
      baseUrl: 'https://contoh.test/api',
      httpClient: MockClient((request) async {
        return http.Response(
          jsonEncode({
            'message': 'Versi aplikasi Anda sudah tidak didukung.',
            'code': 'app_version_unsupported',
            'minimum_version_code': 261205,
            'latest_version_code': 261205,
            'latest_version_name': 'V26.12.5',
            'apks': [
              {
                'abi': 'arm64-v8a',
                'label': 'ARM64',
                'url': 'https://contoh.test/arm64.apk',
              },
              {
                'abi': 'armeabi-v7a',
                'label': 'ARMv7',
                'url': 'https://contoh.test/v7a.apk',
              },
            ],
          }),
          426,
          headers: {'content-type': 'application/json'},
        );
      }),
      onUpdateRequired: (payload) {
        updatePayload = payload;
      },
    );

    await expectLater(
      client.post('/login', body: {'email': 'a@b.c', 'password': 'x'}),
      throwsA(
        isA<ApiException>().having((error) => error.statusCode, 'statusCode', 426),
      ),
    );

    expect(updatePayload, isNotNull);
    expect(updatePayload!['latest_version_name'], 'V26.12.5');
  });

  test('versi aplikasi lokal sudah sesuai rilis terbaru', () {
    expect(AppConfig.appVersion, 'V26.12.5');
    expect(AppConfig.appVersionCode, 261205);
    expect(AppConfig.appVersionCode, greaterThanOrEqualTo(AppConfig.minimumVersionCode));
  });
}
