import 'dart:async';

import 'package:geocoding/geocoding.dart' as geo;
import 'package:geolocator/geolocator.dart';

/// Titik lokasi perangkat saat foto absensi diambil.
class DeviceLocation {
  const DeviceLocation({
    required this.latitude,
    required this.longitude,
    required this.capturedAt,
    this.accuracy,
    this.altitude,
    this.address,
  });

  final double latitude;
  final double longitude;
  final DateTime capturedAt;
  final double? accuracy;
  final double? altitude;
  final String? address;

  /// Koordinat ringkas, mis. "-6.2000000, 106.8166667".
  String get coordinateLabel =>
      '${latitude.toStringAsFixed(7)}, ${longitude.toStringAsFixed(7)}';

  /// Akurasi GPS, mis. "±12 m".
  String? get accuracyLabel =>
      accuracy == null ? null : '±${accuracy!.round()} m';

  /// Tautan peta untuk titik ini.
  String get mapsUrl => 'https://www.google.com/maps?q=$latitude,$longitude';

  /// Payload yang dikirim ke API Laravel.
  Map<String, String> toRequestFields() => {
        'latitude': latitude.toString(),
        'longitude': longitude.toString(),
        if (accuracy != null) 'accuracy': accuracy!.toStringAsFixed(2),
        if (altitude != null) 'altitude': altitude!.toStringAsFixed(2),
        if (address != null && address!.trim().isNotEmpty)
          'address': address!.trim(),
        'captured_at': capturedAt.toUtc().toIso8601String(),
      };

  DeviceLocation copyWith({String? address}) => DeviceLocation(
        latitude: latitude,
        longitude: longitude,
        capturedAt: capturedAt,
        accuracy: accuracy,
        altitude: altitude,
        address: address ?? this.address,
      );
}

/// Kegagalan mendapatkan lokasi (izin ditolak, GPS mati, timeout, dll).
class LocationException implements Exception {
  LocationException(
    this.message, {
    this.permissionDenied = false,
    this.mockLocation = false,
    this.outOfRange = false,
  });

  final String message;

  /// True bila penyebabnya izin lokasi belum diberikan.
  final bool permissionDenied;

  /// True bila perangkat memakai **lokasi palsu** (mock location).
  final bool mockLocation;

  /// True bila lokasi berada di luar area absensi (geofence).
  final bool outOfRange;

  @override
  String toString() => message;
}

/// Layanan lokasi perangkat.
///
/// Absensi wajib menyertakan titik lokasi yang **asli**, sehingga:
/// - foto tidak boleh diambil sebelum koordinat didapatkan, dan
/// - absensi ditolak bila perangkat memakai lokasi palsu (mock location).
class LocationService {
  LocationService({this.timeout = const Duration(seconds: 30)});

  final Duration timeout;

  /// Pesan yang ditampilkan saat lokasi palsu terdeteksi.
  static const String mockLocationMessage =
      'Lokasi palsu (mock location) terdeteksi. Matikan aplikasi lokasi palsu '
      'dan opsi "Select mock location app" di Opsi Pengembang, lalu coba lagi.';

  /// Ubah [Position] dari platform menjadi [DeviceLocation].
  ///
  /// Melempar [LocationException] bila posisi berasal dari penyedia lokasi
  /// palsu ([Position.isMocked]) sehingga absensi tidak dapat dilakukan.
  static DeviceLocation fromPosition(
    Position position, {
    DateTime? capturedAt,
  }) {
    if (position.isMocked) {
      throw LocationException(
        mockLocationMessage,
        mockLocation: true,
      );
    }

    return DeviceLocation(
      latitude: position.latitude,
      longitude: position.longitude,
      accuracy: position.accuracy,
      altitude: position.altitude,
      capturedAt: capturedAt ?? DateTime.now(),
    );
  }

  /// Pastikan GPS aktif dan izin lokasi sudah diberikan.
  Future<void> ensurePermission() async {
    final serviceEnabled = await Geolocator.isLocationServiceEnabled();

    if (!serviceEnabled) {
      throw LocationException(
        'GPS/lokasi perangkat belum aktif. Aktifkan lokasi lalu coba lagi.',
      );
    }

    var permission = await Geolocator.checkPermission();

    if (permission == LocationPermission.denied) {
      permission = await Geolocator.requestPermission();
    }

    if (permission == LocationPermission.deniedForever) {
      throw LocationException(
        'Izin lokasi ditolak permanen. Buka Pengaturan → Aplikasi → Absen '
        'Pegawai → Izin, lalu aktifkan Lokasi.',
        permissionDenied: true,
      );
    }

    if (permission == LocationPermission.denied) {
      throw LocationException(
        'Izin lokasi diperlukan agar absensi dapat diverifikasi.',
        permissionDenied: true,
      );
    }
  }

  /// Ambil posisi terkini. Melempar [LocationException] bila gagal atau bila
  /// posisi berasal dari lokasi palsu.
  ///
  /// [withAddress] = false dipakai saat verifikasi ulang sebelum data dikirim
  /// agar tidak menunggu proses reverse-geocode.
  Future<DeviceLocation> current({bool withAddress = true}) async {
    await ensurePermission();

    try {
      final position = await Geolocator.getCurrentPosition(
        locationSettings: LocationSettings(
          accuracy: LocationAccuracy.high,
          timeLimit: timeout,
        ),
      ).timeout(timeout);

      final location = fromPosition(position);

      if (!withAddress) {
        return location;
      }

      return location.copyWith(address: await _reverseGeocode(location));
    } on TimeoutException {
      throw LocationException(
        'Lokasi tidak ditemukan dalam ${timeout.inSeconds} detik. '
        'Pastikan Anda berada di area terbuka lalu coba lagi.',
      );
    } on LocationException {
      rethrow;
    } catch (_) {
      throw LocationException(
        'Gagal membaca lokasi perangkat. Aktifkan GPS lalu coba lagi.',
      );
    }
  }

  /// Ubah koordinat menjadi alamat. Bila gagal, cukup koordinat yang dipakai.
  Future<String?> _reverseGeocode(DeviceLocation location) async {
    try {
      final placemarks = await geo.Geocoding()
          .placemarkFromCoordinates(location.latitude, location.longitude)
          .timeout(const Duration(seconds: 8));

      if (placemarks.isEmpty) {
        return null;
      }

      final place = placemarks.first;
      final parts = <String?>[
        place.street,
        place.subLocality,
        place.locality,
        place.subAdministrativeArea,
        place.administrativeArea,
      ];

      final label = parts
          .where((part) => part != null && part.trim().isNotEmpty)
          .map((part) => part!.trim())
          .toSet()
          .join(', ');

      return label.isEmpty ? null : label;
    } catch (_) {
      return null;
    }
  }

  /// Buka pengaturan aplikasi (dipakai saat izin ditolak permanen).
  Future<void> openAppSettings() => Geolocator.openAppSettings();

  /// Buka pengaturan lokasi perangkat.
  Future<void> openLocationSettings() => Geolocator.openLocationSettings();
}
