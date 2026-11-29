import 'dart:io';

import 'package:material_ui/material_ui.dart';

import '../core/app_theme.dart';
import '../core/camera_service.dart';
import '../core/format.dart';
import '../core/location_service.dart';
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
  });

  final String title;
  final String instruction;
  final CameraDevice preferredCameraDevice;

  /// Tampilkan kolom catatan (dipakai untuk absen pulang).
  final bool showNote;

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
  bool _locating = true;
  bool _capturing = false;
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

  Future<void> _locate() async {
    setState(() {
      _locating = true;
      _locationError = null;
      _permissionDenied = false;
    });

    try {
      final location = await _locationService.current();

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
      final path = await _camera.capture(
        title: widget.title,
        preferredCameraDevice: widget.preferredCameraDevice,
      );

      if (path == null || !mounted) {
        return;
      }

      // Tandai waktu foto diambil pada titik lokasi yang sama.
      setState(() {
        _photoPath = path;
        _location = DeviceLocation(
          latitude: location.latitude,
          longitude: location.longitude,
          capturedAt: DateTime.now(),
          accuracy: location.accuracy,
          altitude: location.altitude,
          address: location.address,
        );
      });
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

  void _submit() {
    final location = _location;
    final path = _photoPath;

    if (location == null || path == null) {
      return;
    }

    Navigator.of(context).pop(
      CaptureResult(
        photoPath: path,
        location: location,
        note: widget.showNote ? _noteController.text.trim() : null,
      ),
    );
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
                        onPressed: () => setState(() => _photoPath = null),
                        icon: const Icon(Icons.refresh_rounded, size: 19),
                        label: const Text('Foto Ulang'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: FilledButton.icon(
                        onPressed: _submit,
                        icon: const Icon(Icons.check_rounded, size: 19),
                        label: const Text('Gunakan Foto'),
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
    required this.onRetry,
    required this.onOpenSettings,
  });

  final DeviceLocation? location;
  final bool locating;
  final String? error;
  final bool permissionDenied;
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
      child: _DetectedLocation(location: current, onRefresh: onRetry),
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
  const _DetectedLocation({required this.location, required this.onRefresh});

  final DeviceLocation location;
  final Future<void> Function() onRefresh;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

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

