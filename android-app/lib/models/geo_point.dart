/// Titik lokasi (geotag) yang menempel pada foto absensi.
class GeoPoint {
  const GeoPoint({
    required this.latitude,
    required this.longitude,
    this.address,
    this.accuracyLabel,
    this.coordinateLabel,
    this.mapsUrl,
    this.capturedAt,
  });

  factory GeoPoint.fromJson(Map<String, dynamic> json) {
    return GeoPoint(
      latitude: (json['latitude'] as num?)?.toDouble() ?? 0,
      longitude: (json['longitude'] as num?)?.toDouble() ?? 0,
      address: json['address'] as String?,
      accuracyLabel: json['accuracy_label'] as String?,
      coordinateLabel: json['coordinate_label'] as String?,
      mapsUrl: json['maps_url'] as String?,
      capturedAt: json['captured_at'] as String?,
    );
  }

  final double latitude;
  final double longitude;
  final String? address;
  final String? accuracyLabel;
  final String? coordinateLabel;
  final String? mapsUrl;
  final String? capturedAt;

  /// Alamat bila ada, jika tidak koordinat.
  String get label => address?.trim().isNotEmpty == true
      ? address!.trim()
      : (coordinateLabel ??
          '${latitude.toStringAsFixed(5)}, ${longitude.toStringAsFixed(5)}');
}
