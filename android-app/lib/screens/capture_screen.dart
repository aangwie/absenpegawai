import 'dart:io';

import 'package:material_ui/material_ui.dart';

import '../core/app_theme.dart';
import '../core/camera_service.dart';
import '../core/format.dart';
import '../core/location_service.dart';
import '../models/geofence.dart';
import '../widgets/common.dart';

/// Hasil pengambilan foto: path berkas + titik lokasi saat foto diambil.
class CaptureResult {
  const CaptureResult({
    required this.photoPath,
    required this.location,
    this.note,
  });

  final String photoPath;
  final DeviceLocation location;

  /// Catatan opsional (hanya diisi bila [CaptureScreen.showNote] aktif).
  final String? note;
}

/// Layar pengambilan foto ber-geotag.
///
/// Foto **tidak dapat diambil** sebelum titik lokasi berhasil didapatkan,
/// sehingga setiap foto absensi pasti memiliki koordinat yang dikirim ke
/// server Laravel.
class CaptureScreen extends StatefulWidget {
  const CaptureScreen({
    super.key,
    required this.title,
    required this.instruction,
    this.preferredCameraDevice = CameraDevice.front,
    this.showNote = false,
    this.geofence = GeoFence.disabled,
  });

  final String title;
  final String instruction;
  final CameraDevice preferredCameraDevice;

  /// Tampilkan kolom catatan (dipakai untuk absen pulang).
  final bool showNote;

  /// Area absensi dari server; bila aktif, lokasi di luar radius ditolak.
  final GeoFence geofence;

  @override
  State<CaptureScreen> createState() => _CaptureScreenState();
}

class _CaptureScreenState extends State<CaptureScreen> {
  final _camera = CameraService();
  final _locationService = LocationService();
  final _noteController = TextEditingController();

  DeviceLocation? _location;
  String? _locationError;
  bool _permissionDenied = false;
  bool _mockLocation = false;
  bool _outOfRange = false;
  bool _locating = true;
  bool _capturing = false;
  bool _verifying = false;
  String? _photoPath;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _locate());
  }

  @override
  void dispose() {
    _noteController.dispose();
    super.dispose();
  }

  /// Pastikan lokasi berada di dalam area absensi (geofence).
  ///
  /// Melempar [LocationException] ber-flag `outOfRange` bila jarak ke titik
  /// pusat kantor melebihi radius yang diatur admin.
  void _ensureInRange(DeviceLocation location) {
    final fence = widget.geofence;

    if (!fence.active) {
      return;
    }

    final distance = fence.distanceMeters(location.latitude, location.longitude);

    if (distance == null || distance <= fence.radiusMeters) {
      return;
    }

    throw LocationException(
      'Lokasi Anda ${GeoFence.formatDistance(distance)} dari titik pusat kantor, '
      'melebihi radius ${fence.radiusLabel}. Mendekatlah ke area kantor lalu coba lagi.',
      outOfRange: true,
    );
  }

  Future<void> _locate() async {
    setState(() {
      _locating = true;
      _locationError = null;
      _permissionDenied = false;
      _mockLocation = false;
      _outOfRange = false;
    });

    try {
      final location = await _locationService.current();
      _ensureInRange(location);

      if (!mounted) {
        return;
      }

      setState(() {
        _location = location;
        _locating = false;
      });
    } on LocationException catch (error) {
      if (!mounted) {
        return;
      }

      setState(() {
        _location = null;
        _locationError = error.message;
        _permissionDenied = error.permissionDenied;
        _mockLocation = error.mockLocation;
        _outOfRange = error.outOfRange;
        _locating = false;
      });
    }
  }

  Future<void> _capture() async {
    final location = _location;

    // Kunci utama: tanpa lokasi, kamera tidak boleh dibuka.
    if (location == null) {
      showMessage(
        context,
        'Lokasi belum didapatkan. Foto tidak dapat diambil.',
        error: true,
      );
      return;
    }

    setState(() => _capturing = true);

    try {
      // Verifikasi ulang tepat sebelum kamera dibuka: menolak lokasi palsu
      // yang mungkin baru diaktifkan setelah layar ini dibuka.
      final fresh = await _locationService.current(withAddress: false);
      _ensureInRange(fresh);

      if (!mounted) {
        return;
      }

      final path = await _camera.capture(
        title: widget.title,
        preferredCameraDevice: widget.preferredCameraDevice,
      );

      if (path == null || !mounted) {
        return;
      }

      // Tandai waktu foto diambil pada titik lokasi yang sudah diverifikasi.
      setState(() {
        _photoPath = path;
        _location = DeviceLocation(
          latitude: fresh.latitude,
          longitude: fresh.longitude,
          capturedAt: DateTime.now(),
          accuracy: fresh.accuracy,
          altitude: fresh.altitude,
          address: location.address,
        );
      });
    } on LocationException catch (error) {
      if (!mounted) {
        return;
      }

      setState(() {
        _location = null;
        _locationError = error.message;
        _permissionDenied = error.permissionDenied;
        _mockLocation = error.mockLocation;
        _outOfRange = error.outOfRange;
      });

      showMessage(context, error.message, error: true);
    } on CameraException catch (error) {
      if (mounted) {
        showMessage(context, error.message, error: true);
      }
    } finally {
      if (mounted) {
        setState(() => _capturing = false);
      }
    }
  }

  /// Kirim hasil foto. Sebelum data dikirim, lokasi diverifikasi **ulang**
  /// agar absensi tetap ditolak bila mock location diaktifkan setelah foto
  /// diambil.
  Future<void> _submit() async {
    final location = _location;
    final path = _photoPath;

    if (location == null || path == null || _verifying) {
      return;
    }

    setState(() => _verifying = true);

    try {
      final fresh = await _locationService.current(withAddress: false);
      _ensureInRange(fresh);

      if (!mounted) {
        return;
      }

      Navigator.of(context).pop(
        CaptureResult(
          photoPath: path,
          // Pertahankan alamat yang sudah di-resolve, tetapi pakai koordinat
          // & waktu terbaru hasil verifikasi.
          location: fresh.copyWith(address: location.address),
          note: widget.showNote ? _noteController.text.trim() : null,
        ),
      );
    } on LocationException catch (error) {
      if (!mounted) {
        return;
      }

      // Lokasi palsu / di luar radius / gagal verifikasi: batalkan pengiriman.
      setState(() {
        _location = null;
        _locationError = error.message;
        _permissionDenied = error.permissionDenied;
        _mockLocation = error.mockLocation;
        _outOfRange = error.outOfRange;
      });

      showMessage(context, error.message, error: true);
    } finally {
      if (mounted) {
        setState(() => _verifying = false);
      }
    }
  }

  Future<void> _openSettings() async {
    if (_permissionDenied) {
      await _locationService.openAppSettings();
    } else {
      await _locationService.openLocationSettings();
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final location = _location;
    final hasPhoto = _photoPath != null;
    final canCapture = location != null && !_capturing;

    return Scaffold(
      appBar: AppBar(
        title: Text(widget.title),
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1),
          child: Divider(height: 1, color: theme.colorScheme.outlineVariant),
        ),
      ),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
        children: [
          _LocationPanel(
            location: location,
            locating: _locating,
            error: _locationError,
            permissionDenied: _permissionDenied,
            mockLocation: _mockLocation,
            outOfRange: _outOfRange,
            geofence: widget.geofence,
            onRetry: _locate,
            onOpenSettings: _openSettings,
          ),
          const SizedBox(height: 14),
          if (hasPhoto)
            _PhotoPreview(
              path: _photoPath!,
              location: location,
            )
          else
            _CameraPlaceholder(
              enabled: canCapture,
              capturing: _capturing,
              onTap: _capture,
            ),
          if (widget.showNote && hasPhoto) ...[
            const SizedBox(height: 14),
            TextField(
              controller: _noteController,
              maxLength: 255,
              maxLines: 2,
              decoration: const InputDecoration(
                labelText: 'Catatan (opsional)',
                prefixIcon: Icon(Icons.notes_rounded),
              ),
            ),
          ],
          const SizedBox(height: 14),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(
                Icons.info_outline_rounded,
                size: 15,
                color: theme.colorScheme.onSurfaceVariant,
              ),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  widget.instruction,
                  style: theme.textTheme.bodySmall?.copyWith(
                    color: theme.colorScheme.onSurfaceVariant,
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
          child: hasPhoto
              ? Row(
                  children: [
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: _verifying
                            ? null
                            : () => setState(() => _photoPath = null),
                        icon: const Icon(Icons.refresh_rounded, size: 19),
                        label: const Text('Foto Ulang'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: FilledButton.icon(
                        onPressed: _verifying ? null : _submit,
                        icon: _verifying
                            ? const SizedBox(
                                width: 18,
                                height: 18,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  valueColor:
                                      AlwaysStoppedAnimation(Colors.white),
                                ),
                              )
                            : const Icon(Icons.check_rounded, size: 19),
                        label: Text(
                          _verifying ? 'Memverifikasi…' : 'Gunakan Foto',
                        ),
                        style: FilledButton.styleFrom(
                          backgroundColor: AppTheme.emerald,
                        ),
                      ),
                    ),
                  ],
                )
              : FilledButton.icon(
                  onPressed: canCapture ? _capture : null,
                  icon: _capturing
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            valueColor: AlwaysStoppedAnimation(Colors.white),
                          ),
                        )
                      : const Icon(Icons.photo_camera_rounded, size: 20),
                  label: Text(
                    canCapture ? 'Ambil Foto' : 'Menunggu lokasi…',
                  ),
                  style: FilledButton.styleFrom(
                    backgroundColor: AppTheme.emerald,
                    padding: const EdgeInsets.symmetric(vertical: 17),
                  ),
                ),
        ),
      ),
    );
  }
}

/// Panel status lokasi: memuat, berhasil, atau gagal.
class _LocationPanel extends StatelessWidget {
  const _LocationPanel({
    required this.location,
    required this.locating,
    required this.error,
    required this.permissionDenied,
    required this.mockLocation,
    required this.outOfRange,
    required this.geofence,
    required this.onRetry,
    required this.onOpenSettings,
  });

  final DeviceLocation? location;
  final bool locating;
  final String? error;
  final bool permissionDenied;

  /// True bila perangkat memakai lokasi palsu (mock location).
  final bool mockLocation;

  /// True bila lokasi berada di luar radius area absensi.
  final bool outOfRange;

  final GeoFence geofence;
  final Future<void> Function() onRetry;
  final Future<void> Function() onOpenSettings;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final current = location;

    if (locating) {
      return _Panel(
        color: theme.colorScheme.surface,
        borderColor: theme.colorScheme.outlineVariant,
        child: Row(
          children: [
            const SizedBox(
              width: 20,
              height: 20,
              child: CircularProgressIndicator(strokeWidth: 2.2),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Mendeteksi lokasi…',
                    style: theme.textTheme.titleSmall?.copyWith(
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  Text(
                    'Mohon tunggu, GPS sedang mencari titik Anda.',
                    style: theme.textTheme.bodySmall?.copyWith(
                      color: theme.colorScheme.onSurfaceVariant,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      );
    }

    if (outOfRange) {
      return _Panel(
        color: const Color(0xFFEA580C).withValues(alpha: 0.10),
        borderColor: const Color(0xFFEA580C).withValues(alpha: 0.45),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(
                  Icons.wrong_location_rounded,
                  size: 22,
                  color: Color(0xFFEA580C),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    'Di luar area absensi',
                    style: theme.textTheme.titleSmall?.copyWith(
                      fontWeight: FontWeight.w800,
                      color: const Color(0xFFEA580C),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Text(
              error ??
                  'Lokasi Anda berada di luar radius area absensi yang ditetapkan admin.',
              style: theme.textTheme.bodySmall,
            ),
            if (geofence.active) ...[
              const SizedBox(height: 8),
              Row(
                children: [
                  Icon(
                    Icons.radio_button_checked_rounded,
                    size: 13,
                    color: theme.colorScheme.onSurfaceVariant,
                  ),
                  const SizedBox(width: 5),
                  Text(
                    'Radius area absensi: ${geofence.radiusLabel}',
                    style: theme.textTheme.labelSmall?.copyWith(
                      color: theme.colorScheme.onSurfaceVariant,
                    ),
                  ),
                ],
              ),
            ],
            const SizedBox(height: 12),
            FilledButton.tonalIcon(
              onPressed: () => onRetry(),
              icon: const Icon(Icons.refresh_rounded, size: 17),
              label: const Text('Coba Lagi'),
            ),
          ],
        ),
      );
    }

    if (mockLocation) {
      return _Panel(
        color: const Color(0xFFDC2626).withValues(alpha: 0.10),
        borderColor: const Color(0xFFDC2626).withValues(alpha: 0.45),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(
                  Icons.gpp_bad_rounded,
                  size: 22,
                  color: Color(0xFFDC2626),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    'Lokasi palsu terdeteksi',
                    style: theme.textTheme.titleSmall?.copyWith(
                      fontWeight: FontWeight.w800,
                      color: const Color(0xFFDC2626),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Text(
              error ?? LocationService.mockLocationMessage,
              style: theme.textTheme.bodySmall,
            ),
            const SizedBox(height: 8),
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: theme.colorScheme.surface,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Cara mematikan lokasi palsu:',
                    style: theme.textTheme.labelSmall?.copyWith(
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    '1. Buka Pengaturan → Opsi Pengembang (Developer options).\n'
                    '2. Ketuk "Select mock location app" → pilih "Tidak ada / None".\n'
                    '3. Tutup aplikasi lokasi palsu (mis. Fake GPS).\n'
                    '4. Kembali ke sini lalu tekan Coba Lagi.',
                    style: theme.textTheme.labelSmall?.copyWith(
                      height: 1.45,
                      color: theme.colorScheme.onSurfaceVariant,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                FilledButton.tonalIcon(
                  onPressed: () => onRetry(),
                  icon: const Icon(Icons.refresh_rounded, size: 17),
                  label: const Text('Coba Lagi'),
                ),
                const SizedBox(width: 8),
                TextButton(
                  onPressed: () => onOpenSettings(),
                  child: const Text('Buka Pengaturan'),
                ),
              ],
            ),
          ],
        ),
      );
    }

    if (current == null) {
      return _Panel(
        color: theme.colorScheme.errorContainer.withValues(alpha: 0.55),
        borderColor: theme.colorScheme.error.withValues(alpha: 0.35),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Icon(
                  Icons.location_off_rounded,
                  size: 20,
                  color: theme.colorScheme.error,
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    'Lokasi belum didapatkan',
                    style: theme.textTheme.titleSmall?.copyWith(
                      fontWeight: FontWeight.w800,
                      color: theme.colorScheme.error,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Text(
              error ??
                  'Aktifkan GPS dan izinkan akses lokasi untuk melanjutkan.',
              style: theme.textTheme.bodySmall,
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                FilledButton.tonalIcon(
                  onPressed: () => onRetry(),
                  icon: const Icon(Icons.refresh_rounded, size: 17),
                  label: const Text('Coba Lagi'),
                ),
                const SizedBox(width: 8),
                TextButton(
                  onPressed: () => onOpenSettings(),
                  child: Text(
                    permissionDenied ? 'Buka Pengaturan' : 'Aktifkan GPS',
                  ),
                ),
              ],
            ),
          ],
        ),
      );
    }

    return _Panel(
      color: AppTheme.emerald.withValues(alpha: 0.10),
      borderColor: AppTheme.emerald.withValues(alpha: 0.35),
      child: _DetectedLocation(
        location: current,
        geofence: geofence,
        onRefresh: onRetry,
      ),
    );
  }
}

class _Panel extends StatelessWidget {
  const _Panel({
    required this.color,
    required this.borderColor,
    required this.child,
  });

  final Color color;
  final Color borderColor;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: color,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: borderColor),
      ),
      child: child,
    );
  }
}

/// Ringkasan lokasi yang sudah terdeteksi.
class _DetectedLocation extends StatelessWidget {
  const _DetectedLocation({
    required this.location,
    required this.geofence,
    required this.onRefresh,
  });

  final DeviceLocation location;
  final GeoFence geofence;
  final Future<void> Function() onRefresh;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final distance = geofence.active
        ? geofence.distanceMeters(location.latitude, location.longitude)
        : null;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            const Icon(
              Icons.location_on_rounded,
              size: 20,
              color: AppTheme.emeraldDark,
            ),
            const SizedBox(width: 8),
            Expanded(
              child: Text(
                'Lokasi terdeteksi',
                style: theme.textTheme.titleSmall?.copyWith(
                  fontWeight: FontWeight.w800,
                  color: AppTheme.emeraldDark,
                ),
              ),
            ),
            if (location.accuracyLabel != null)
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: AppTheme.emerald.withValues(alpha: 0.18),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Text(
                  location.accuracyLabel!,
                  style: const TextStyle(
                    fontSize: 10.5,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.emeraldDark,
                  ),
                ),
              ),
          ],
        ),
        const SizedBox(height: 8),
        Text(
          location.address ?? 'Alamat tidak tersedia',
          style: theme.textTheme.bodyMedium?.copyWith(
            fontWeight: FontWeight.w600,
          ),
        ),
        const SizedBox(height: 2),
        Text(
          location.coordinateLabel,
          style: theme.textTheme.bodySmall?.copyWith(
            color: theme.colorScheme.onSurfaceVariant,
          ),
        ),
        if (distance != null) ...[
          const SizedBox(height: 4),
          Row(
            children: [
              Icon(
                Icons.my_location_rounded,
                size: 12,
                color: AppTheme.emeraldDark,
              ),
              const SizedBox(width: 4),
              Expanded(
                child: Text(
                  '${GeoFence.formatDistance(distance)} dari titik pusat '
                  '(radius ${geofence.radiusLabel})',
                  style: theme.textTheme.labelSmall?.copyWith(
                    color: AppTheme.emeraldDark,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ],
          ),
        ],
        const SizedBox(height: 2),
        Row(
          children: [
            Icon(
              Icons.schedule_rounded,
              size: 12,
              color: theme.colorScheme.onSurfaceVariant,
            ),
            const SizedBox(width: 4),
            Text(
              'Diperbarui ${timeLabel(location.capturedAt.toIso8601String())}',
              style: theme.textTheme.labelSmall?.copyWith(
                color: theme.colorScheme.onSurfaceVariant,
              ),
            ),
            const Spacer(),
            TextButton.icon(
              onPressed: () => onRefresh(),
              icon: const Icon(Icons.my_location_rounded, size: 15),
              label: const Text('Perbarui'),
              style: TextButton.styleFrom(
                visualDensity: VisualDensity.compact,
                padding: const EdgeInsets.symmetric(horizontal: 8),
              ),
            ),
          ],
        ),
      ],
    );
  }
}

/// Pratinjau foto dengan stempel lokasi (geotag) di atasnya.
class _PhotoPreview extends StatelessWidget {
  const _PhotoPreview({required this.path, required this.location});

  final String path;
  final DeviceLocation? location;

  @override
  Widget build(BuildContext context) {
    final geotag = location;

    return ClipRRect(
      borderRadius: BorderRadius.circular(20),
      child: AspectRatio(
        aspectRatio: 3 / 4,
        child: Stack(
          fit: StackFit.expand,
          children: [
            Image.file(File(path), fit: BoxFit.cover),
            // Gelapkan bagian bawah agar teks lokasi terbaca.
            Positioned.fill(
              child: DecoratedBox(
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    begin: Alignment.center,
                    end: Alignment.bottomCenter,
                    colors: [
                      Colors.transparent,
                      Colors.black.withValues(alpha: 0.72),
                    ],
                  ),
                ),
              ),
            ),
            if (geotag != null)
              Positioned(
                left: 12,
                right: 12,
                bottom: 12,
                child: _GeotagStamp(location: geotag),
              ),
          ],
        ),
      ),
    );
  }
}

/// Stempel lokasi di atas foto.
class _GeotagStamp extends StatelessWidget {
  const _GeotagStamp({required this.location});

  final DeviceLocation location;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(11),
      decoration: BoxDecoration(
        color: Colors.black.withValues(alpha: 0.55),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.white.withValues(alpha: 0.22)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(
                Icons.location_on_rounded,
                size: 15,
                color: AppTheme.emerald,
              ),
              const SizedBox(width: 5),
              Expanded(
                child: Text(
                  location.address ?? 'Lokasi terdeteksi',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
              if (location.accuracyLabel != null)
                Text(
                  location.accuracyLabel!,
                  style: TextStyle(
                    color: Colors.white.withValues(alpha: 0.75),
                    fontSize: 10,
                    fontWeight: FontWeight.w600,
                  ),
                ),
            ],
          ),
          const SizedBox(height: 3),
          Text(
            '${location.coordinateLabel} · '
            '${timeLabel(location.capturedAt.toIso8601String())}',
            style: TextStyle(
              color: Colors.white.withValues(alpha: 0.82),
              fontSize: 10.5,
            ),
          ),
        ],
      ),
    );
  }
}


/// Kotak ajakan membuka kamera (sebelum foto diambil).
class _CameraPlaceholder extends StatelessWidget {
  const _CameraPlaceholder({
    required this.enabled,
    required this.capturing,
    required this.onTap,
  });

  final bool enabled;
  final bool capturing;
  final Future<void> Function() onTap;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final accent = enabled ? AppTheme.emerald : theme.colorScheme.outline;

    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: enabled && !capturing ? () => onTap() : null,
        borderRadius: BorderRadius.circular(20),
        child: Container(
          height: 300,
          decoration: BoxDecoration(
            color: enabled
                ? AppTheme.emerald.withValues(alpha: 0.07)
                : theme.colorScheme.surfaceContainerHighest
                    .withValues(alpha: 0.5),
            borderRadius: BorderRadius.circular(20),
            border:
                Border.all(color: accent.withValues(alpha: 0.45), width: 1.4),
          ),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(
                enabled
                    ? Icons.photo_camera_rounded
                    : Icons.location_searching_rounded,
                size: 46,
                color: accent,
              ),
              const SizedBox(height: 12),
              Text(
                enabled ? 'Ketuk untuk membuka kamera' : 'Menunggu lokasi GPS',
                style: theme.textTheme.titleSmall?.copyWith(
                  fontWeight: FontWeight.w700,
                  color:
                      enabled ? AppTheme.emeraldDark : theme.colorScheme.outline,
                ),
              ),
              const SizedBox(height: 4),
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 28),
                child: Text(
                  enabled
                      ? 'Pastikan wajah Anda terlihat jelas di dalam foto.'
                      : 'Foto hanya bisa diambil setelah titik lokasi ditemukan.',
                  textAlign: TextAlign.center,
                  style: theme.textTheme.bodySmall?.copyWith(
                    color: theme.colorScheme.onSurfaceVariant,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

