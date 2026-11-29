import 'package:absen_client/models/geofence.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  const centerLat = -6.2000000;
  const centerLng = 106.8166667;

  GeoFence fence({double radiusKm = 30}) => GeoFence(
        enabled: true,
        latitude: centerLat,
        longitude: centerLng,
        radiusMeters: radiusKm * 1000,
        radiusLabel: '${radiusKm.toStringAsFixed(0)} km',
      );

  group('GeoFence', () {
    test('nonaktif bila server mengirim enabled=false', () {
      final parsed = GeoFence.fromJson({'enabled': false});

      expect(parsed.active, isFalse);
      expect(parsed.contains(-8.5, 115.2), isTrue);
    });

    test('aktif hanya bila pusat & radius tersedia', () {
      expect(const GeoFence(enabled: true).active, isFalse);
      expect(
        const GeoFence(
          enabled: true,
          latitude: centerLat,
          longitude: centerLng,
        ).active,
        isFalse,
      );
      expect(fence().active, isTrue);
    });

    test('menghitung jarak Haversine dengan benar', () {
      // 0,01 derajat lintang ≈ 1,11 km.
      final distance = fence().distanceMeters(-6.21, centerLng)!;

      expect(distance, closeTo(1112, 20));
    });

    test('lokasi di dalam radius diterima', () {
      expect(fence().contains(-6.21, centerLng), isTrue);
    });

    test('lokasi di luar radius ditolak', () {
      // 0,3 derajat lintang ≈ 33,4 km (radius 30 km).
      expect(fence().contains(-6.5, centerLng), isFalse);
    });

    test('radius kecil menolak lokasi yang radius besar terima', () {
      expect(fence(radiusKm: 1).contains(-6.25, centerLng), isFalse);
      expect(fence(radiusKm: 10).contains(-6.25, centerLng), isTrue);
    });

    test('format jarak memakai km di atas 1 km', () {
      expect(GeoFence.formatDistance(850), '850 m');
      expect(GeoFence.formatDistance(1250), '1,25 km');
    });

    test('parse payload dari API', () {
      final parsed = GeoFence.fromJson({
        'enabled': true,
        'latitude': centerLat,
        'longitude': centerLng,
        'radius_meters': 5000.0,
        'radius_label': '5 km',
      });

      expect(parsed.active, isTrue);
      expect(parsed.radiusMeters, 5000.0);
      expect(parsed.radiusLabel, '5 km');
      expect(parsed.contains(-6.21, centerLng), isTrue);
    });
  });
}
