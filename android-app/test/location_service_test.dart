import 'package:absen_client/core/location_service.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:geolocator/geolocator.dart';

/// Membuat [Position] uji tanpa memanggil platform channel.
Position _position({
  bool isMocked = false,
  double latitude = -6.2000000,
  double longitude = 106.8166667,
  double accuracy = 12.5,
  double altitude = 15.0,
}) {
  return Position(
    latitude: latitude,
    longitude: longitude,
    timestamp: DateTime.utc(2026, 11, 29, 1, 5),
    accuracy: accuracy,
    altitude: altitude,
    altitudeAccuracy: 0,
    heading: 0,
    headingAccuracy: 0,
    speed: 0,
    speedAccuracy: 0,
    isMocked: isMocked,
  );
}

void main() {
  group('LocationService.fromPosition', () {
    test('menerima lokasi asli dan memetakan koordinat', () {
      final location = LocationService.fromPosition(
        _position(),
        capturedAt: DateTime.utc(2026, 11, 29, 1, 5),
      );

      expect(location.latitude, -6.2);
      expect(location.longitude, 106.8166667);
      expect(location.accuracy, 12.5);
      expect(location.altitude, 15.0);
      expect(location.capturedAt, DateTime.utc(2026, 11, 29, 1, 5));
    });

    test('menolak lokasi palsu (mock location)', () {
      expect(
        () => LocationService.fromPosition(_position(isMocked: true)),
        throwsA(
          isA<LocationException>()
              .having((error) => error.mockLocation, 'mockLocation', isTrue)
              .having(
                (error) => error.message,
                'message',
                contains('Lokasi palsu'),
              ),
        ),
      );
    });

    test('pesan mock location menjelaskan cara mematikannya', () {
      expect(LocationService.mockLocationMessage, contains('Opsi Pengembang'));
      expect(
        LocationService.mockLocationMessage,
        contains('Select mock location app'),
      );
    });

    test('payload request memuat koordinat & waktu', () {
      final location = LocationService.fromPosition(
        _position(),
        capturedAt: DateTime.utc(2026, 11, 29, 1, 5),
      ).copyWith(address: 'Jl. Medan Merdeka Barat');

      final fields = location.toRequestFields();

      expect(fields['latitude'], '-6.2');
      expect(fields['longitude'], '106.8166667');
      expect(fields['accuracy'], '12.50');
      expect(fields['altitude'], '15.00');
      expect(fields['address'], 'Jl. Medan Merdeka Barat');
      expect(fields['captured_at'], '2026-11-29T01:05:00.000Z');
    });

    test('alamat tidak dikirim bila kosong', () {
      final fields = LocationService.fromPosition(_position()).toRequestFields();

      expect(fields.containsKey('address'), isFalse);
    });
  });
}
