import 'dart:math' as math;

/// Pembatas area absensi (geofence) yang dikirim server.
class GeoFence {
  const GeoFence({
    required this.enabled,
    this.latitude,
    this.longitude,
    this.radiusMeters = 0,
    this.radiusLabel = '',
  });

  factory GeoFence.fromJson(Map<String, dynamic>? json) {
    json ??= const {};

    return GeoFence(
      enabled: json['enabled'] == true,
      latitude: (json['latitude'] as num?)?.toDouble(),
      longitude: (json['longitude'] as num?)?.toDouble(),
      radiusMeters: (json['radius_meters'] as num?)?.toDouble() ?? 0,
      radiusLabel: '${json['radius_label'] ?? ''}',
    );
  }

  static const GeoFence disabled = GeoFence(enabled: false);

  final bool enabled;
  final double? latitude;
  final double? longitude;
  final double radiusMeters;
  final String radiusLabel;

  bool get hasCenter => latitude != null && longitude != null;

  /// Aktif dan titik pusatnya sudah diatur admin.
  bool get active => enabled && hasCenter && radiusMeters > 0;

  /// Jarak (meter) dari titik pusat kantor ke koordinat tertentu.
  double? distanceMeters(double lat, double lng) {
    final centerLat = latitude;
    final centerLng = longitude;

    if (centerLat == null || centerLng == null) {
      return null;
    }

    const earthRadius = 6371000.0;

    final deltaLat = _toRadians(lat - centerLat);
    final deltaLng = _toRadians(lng - centerLng);

    final a = math.pow(math.sin(deltaLat / 2), 2) +
        math.cos(_toRadians(centerLat)) *
            math.cos(_toRadians(lat)) *
            math.pow(math.sin(deltaLng / 2), 2);

    return earthRadius * 2 * math.atan2(math.sqrt(a), math.sqrt(1 - a));
  }

  /// Apakah koordinat berada di dalam radius (selalu true bila nonaktif).
  bool contains(double lat, double lng) {
    if (!active) {
      return true;
    }

    final distance = distanceMeters(lat, lng);

    return distance == null || distance <= radiusMeters;
  }

  /// Format jarak, mis. "1,25 km" atau "850 m".
  static String formatDistance(double meters) {
    if (meters >= 1000) {
      return '${(meters / 1000).toStringAsFixed(2).replaceAll('.', ',')} km';
    }

    return '${meters.round()} m';
  }

  static double _toRadians(double degrees) => degrees * math.pi / 180;
}
