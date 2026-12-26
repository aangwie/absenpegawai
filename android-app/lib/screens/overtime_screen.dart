import 'dart:async';

import 'package:material_ui/material_ui.dart';
import 'package:intl/intl.dart';

import '../app.dart';
import '../core/api_exception.dart';
import '../core/camera_service.dart' show CameraDevice;
import '../core/format.dart';
import '../models/geofence.dart';
import '../models/overtime_request.dart';
import '../widgets/common.dart';
import 'capture_screen.dart';

class OvertimeScreen extends StatefulWidget {
  const OvertimeScreen({super.key});

  @override
  State<OvertimeScreen> createState() => _OvertimeScreenState();
}

class _OvertimeScreenState extends State<OvertimeScreen> {
  List<OvertimeRequest> _items = const [];
  GeoFence _geofence = GeoFence.disabled;
  OvertimeRequest? _active;
  String? _error;
  bool _loading = true;
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  Future<void> _load() async {
    final service = AppScope.of(context).service;

    if (mounted) {
      setState(() => _loading = _items.isEmpty);
    }

    try {
      final result = await service.overtimeList();

      if (!mounted) {
        return;
      }

      setState(() {
        _items = result.data;
        _active = result.active;
        _geofence = result.geofence;
        _error = null;
        _loading = false;
      });
    } on ApiException catch (error) {
      if (!mounted) {
        return;
      }

      if (error.statusCode == 401) {
        await AppScope.of(context).logout();
        return;
      }

      setState(() {
        _error = error.message;
        _loading = false;
      });
    } catch (_) {
      if (!mounted) {
        return;
      }

      setState(() {
        _error = 'Gagal memuat data lembur. Periksa koneksi internet Anda.';
        _loading = false;
      });
    }
  }

  Future<void> _openForm() async {
    final submitted = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (context) => const _OvertimeFormSheet(),
    );

    if (submitted == true) {
      await _load();

      if (mounted) {
        showMessage(
          context,
          'Pengajuan lembur terkirim. Admin sudah diberi tahu lewat WhatsApp.',
        );
      }
    }
  }

  Future<void> _cancel(OvertimeRequest request) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Batalkan Pengajuan?'),
        content: Text(
          'Pengajuan lembur tanggal ${request.requestedDateLabel} akan dihapus.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(context).pop(false),
            child: const Text('Tidak'),
          ),
          FilledButton(
            onPressed: () => Navigator.of(context).pop(true),
            child: const Text('Batalkan'),
          ),
        ],
      ),
    );

    if (confirmed != true || !mounted) {
      return;
    }

    setState(() => _busy = true);

    try {
      await AppScope.of(context).service.cancelOvertime(request.id);
      if (mounted) {
        showMessage(context, 'Pengajuan lembur dibatalkan.');
      }
    } on ApiException catch (error) {
      if (mounted) {
        showMessage(context, error.message, error: true);
      }
    } finally {
      if (mounted) {
        setState(() => _busy = false);
      }
    }

    if (mounted) {
      await _load();
    }
  }

  Future<void> _uploadProgress(OvertimeRequest request) async {
    final result = await Navigator.of(context).push<CaptureResult>(
      MaterialPageRoute(
        builder: (_) => CaptureScreen(
          title: 'Foto Bukti Proses Lembur',
          instruction:
              'Ambil foto kondisi pekerjaan selama lembur berlangsung. '
              'Foto bisa diambil lebih dari sekali sebagai bukti proses dan '
              'lokasi foto ikut tersimpan.',
          preferredCameraDevice: CameraDevice.rear,
          geofence: _geofence,
        ),
      ),
    );

    if (result == null || !mounted) {
      return;
    }

    setState(() => _busy = true);

    try {
      final message = await AppScope.of(context)
          .service
          .uploadProgressPhoto(request.id, result.photoPath, result.location);

      if (mounted) {
        showMessage(context, message);
      }
    } on ApiException catch (error) {
      if (mounted) {
        showMessage(context, error.message, error: true);
      }
    } catch (_) {
      if (mounted) {
        showMessage(context, 'Gagal menyimpan foto proses. Coba lagi.', error: true);
      }
    } finally {
      if (mounted) {
        setState(() => _busy = false);
      }
    }

    if (mounted) {
      await _load();
    }
  }

  Future<void> _finish(OvertimeRequest request) async {
    final result = await Navigator.of(context).push<CaptureResult>(
      MaterialPageRoute(
        builder: (_) => CaptureScreen(
          title: 'Foto Bukti Lembur',
          instruction:
              'Ambil foto bukti pekerjaan lembur sebelum mengakhiri sesi. '
              'Rekap lembur tetap sebesar jam yang disetujui admin meskipun '
              'sesi diakhiri lebih awal, dan lokasi foto ikut tersimpan.',
          preferredCameraDevice: CameraDevice.rear,
          geofence: _geofence,
        ),
      ),
    );

    if (result == null || !mounted) {
      return;
    }

    setState(() => _busy = true);

    try {
      await AppScope.of(context)
          .service
          .finishOvertime(request.id, result.photoPath, result.location);

      if (mounted) {
        showMessage(context, 'Sesi lembur berhasil diakhiri.');
      }
    } on ApiException catch (error) {
      if (mounted) {
        showMessage(context, error.message, error: true);
      }
    } catch (_) {
      if (mounted) {
        showMessage(context, 'Gagal mengakhiri lembur. Coba lagi.', error: true);
      }
    } finally {
      if (mounted) {
        setState(() => _busy = false);
      }
    }

    if (mounted) {
      await _load();
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final active = _active;

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
          child: Row(
            children: [
              Expanded(
                child: FilledButton.icon(
                  onPressed: active != null || _busy ? null : _openForm,
                  icon: const Icon(Icons.add_task_rounded, size: 18),
                  label: const Text('Ajukan Lembur'),
                  style: FilledButton.styleFrom(
                    padding: const EdgeInsets.symmetric(vertical: 14),
                  ),
                ),
              ),
              const SizedBox(width: 8),
              IconButton.filledTonal(
                onPressed: _loading ? null : _load,
                icon: const Icon(Icons.refresh),
                tooltip: 'Muat ulang',
              ),
            ],
          ),
        ),
        if (active != null)
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
            child: Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: Colors.amber.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: Colors.amber.withValues(alpha: 0.4)),
              ),
              child: Row(
                children: [
                  const Icon(Icons.info_outline_rounded, size: 16, color: Colors.orange),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      'Masih ada lembur ${active.requestedDateLabel} yang belum '
                      'diselesaikan. Akhiri lembur tersebut atau tunggu '
                      'waktunya habis sebelum mengajukan lembur baru.',
                      style: theme.textTheme.bodySmall?.copyWith(
                        color: theme.colorScheme.onSurfaceVariant,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        if (_busy) const LinearProgressIndicator(minHeight: 3),
        Expanded(child: _buildBody(theme)),
      ],
    );
  }

  Widget _buildBody(ThemeData theme) {
    if (_loading) {
      return const Center(child: CircularProgressIndicator());
    }

    if (_error != null && _items.isEmpty) {
      return ErrorRetry(message: _error!, onRetry: _load);
    }

    if (_items.isEmpty) {
      return const EmptyState(
        message: 'Belum ada pengajuan lembur. Ajukan lembur untuk hari ini atau '
            'tanggal mendatang.',
        icon: Icons.more_time_outlined,
      );
    }

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.separated(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
        itemCount: _items.length,
        separatorBuilder: (_, _) => const SizedBox(height: 10),
        itemBuilder: (context, index) {
          final request = _items[index];

          return _OvertimeCard(
            key: ValueKey(request.id),
            request: request,
            busy: _busy,
            onCancel: () => _cancel(request),
            onProgress: () => _uploadProgress(request),
            onFinish: () => _finish(request),
            onExpired: _load,
          );
        },
      ),
    );
  }
}

class _OvertimeCard extends StatefulWidget {
  const _OvertimeCard({
    super.key,
    required this.request,
    required this.busy,
    required this.onCancel,
    required this.onProgress,
    required this.onFinish,
    required this.onExpired,
  });

  final OvertimeRequest request;
  final bool busy;
  final VoidCallback onCancel;
  final VoidCallback onProgress;
  final VoidCallback onFinish;
  final VoidCallback onExpired;

  @override
  State<_OvertimeCard> createState() => _OvertimeCardState();
}

class _OvertimeCardState extends State<_OvertimeCard> {
  Timer? _timer;
  int _remainingSeconds = 0;
  DateTime? _deadline;
  bool _expiryNotified = false;

  @override
  void initState() {
    super.initState();
    _syncFromRequest();
  }

  @override
  void didUpdateWidget(covariant _OvertimeCard oldWidget) {
    super.didUpdateWidget(oldWidget);

    final next = widget.request;
    final previous = oldWidget.request;

    if (next.sessionState != previous.sessionState ||
        next.sessionRemainingSeconds != previous.sessionRemainingSeconds ||
        next.overtimeEndedAt != previous.overtimeEndedAt) {
      _syncFromRequest();
    }
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  void _syncFromRequest() {
    final request = widget.request;

    _remainingSeconds = request.sessionRemainingSeconds;
    _deadline = (request.isRunning || request.isWaiting) &&
            _remainingSeconds > 0
        ? DateTime.now().add(Duration(seconds: _remainingSeconds))
        : null;
    _expiryNotified = false;
    _startTimer();
  }

  void _startTimer() {
    _timer?.cancel();

    final request = widget.request;

    if (!(request.isRunning || request.isWaiting) || _remainingSeconds <= 0) {
      return;
    }

    _timer = Timer.periodic(const Duration(seconds: 1), (_) {
      if (!mounted) {
        _timer?.cancel();
        return;
      }

      setState(() {
        if (_remainingSeconds > 0) {
          _remainingSeconds--;
        }
      });

      if (_remainingSeconds <= 0 && !_expiryNotified) {
        _expiryNotified = true;
        _timer?.cancel();
        widget.onExpired();
      }
    });
  }

  String? get _deadlineLabel => _deadline == null
      ? null
      : DateFormat('HH:mm').format(_deadline!.toLocal());

  String get _sessionStatusText {
    final request = widget.request;

    switch (request.sessionState) {
      case OvertimeSession.waiting:
        if (_deadline != null) {
          final start = _deadline!.subtract(
            Duration(minutes: request.approvedMinutes),
          );
          return 'Lembur dimulai pukul ${DateFormat('HH:mm').format(start.toLocal())} '
              'dan berakhir pukul $_deadlineLabel.';
        }

        return 'Menunggu absen masuk pada ${request.requestedDateLabel}. '
            'Hitungan lembur dimulai otomatis setelah jam kerja normal terpenuhi.';
      case OvertimeSession.running:
        return 'Lembur berjalan sampai pukul ${_deadlineLabel ?? '--:--'}. '
            'Tekan "Akhiri Lembur" bila sudah selesai.';
      case OvertimeSession.ended:
        return 'Lembur diakhiri pukul ${request.overtimeEndedTime ?? '--:--'}. '
            'Rekap lembur ${request.paidLabel} sesuai jam yang disetujui admin.';
      case OvertimeSession.expired:
        return 'Waktu lembur berakhir otomatis. '
            'Rekap lembur ${request.paidLabel} sesuai jam yang disetujui admin.';
      default:
        return '';
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final request = widget.request;
    final busy = widget.busy;

    final (Color color, IconData icon) = switch (request.status) {
      'approved' => (Colors.teal, Icons.verified_outlined),
      'rejected' => (Colors.red, Icons.block_outlined),
      _ => (Colors.orange, Icons.hourglass_empty_rounded),
    };

    final sessionLabel = switch (request.sessionState) {
      OvertimeSession.running => 'Sesi lembur berjalan',
      OvertimeSession.waiting => 'Menunggu waktu lembur',
      OvertimeSession.ended => 'Sesi lembur selesai',
      OvertimeSession.expired => 'Waktu lembur habis',
      _ => 'Sesi belum aktif',
    };

    final hasSessionPanel = request.isApproved && request.hasApprovedHours;
    final approvedMinutes = request.approvedMinutes;
    final liveRemaining = (request.isRunning || request.isWaiting)
        ? _remainingSeconds
        : 0;

    final usedMinutes = request.hasSessionFinished
        ? request.paidMinutes
        : request.isRunning
            ? (approvedMinutes - (liveRemaining / 60).ceil())
                .clamp(0, approvedMinutes)
            : 0;
    final progress = approvedMinutes > 0
        ? ((usedMinutes / approvedMinutes) * 100).round().clamp(0, 100)
        : 0;

    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: theme.colorScheme.surface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: color.withValues(alpha: 0.35)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, size: 18, color: color),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  request.requestedDateLabel,
                  style: theme.textTheme.bodyMedium?.copyWith(
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: color.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Text(
                  request.statusLabel,
                  style: theme.textTheme.labelSmall?.copyWith(
                    color: color,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            request.reason,
            style: theme.textTheme.bodySmall?.copyWith(
              color: theme.colorScheme.onSurfaceVariant,
            ),
          ),
          const SizedBox(height: 10),
          Wrap(
            spacing: 14,
            runSpacing: 6,
            children: [
              if (request.isPending)
                const _InfoChip(
                  icon: Icons.hourglass_empty_rounded,
                  text: 'Menunggu persetujuan admin',
                ),
              if (request.isRejected)
                const _InfoChip(
                  icon: Icons.block_outlined,
                  text: 'Pengajuan ditolak',
                ),
              if (hasSessionPanel) ...[
                _InfoChip(
                  icon: Icons.timer_outlined,
                  text: 'Disetujui ${request.approvedLabel}',
                ),
                _InfoChip(
                  icon: Icons.pending_actions_outlined,
                  text: sessionLabel,
                ),
                if (request.hasSessionFinished)
                  _InfoChip(
                    icon: Icons.timelapse_rounded,
                    text: 'Dibayar ${request.paidLabel}',
                  ),
              ],
            ],
          ),
          if (hasSessionPanel) ...[
            const SizedBox(height: 10),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: Colors.amber.withValues(alpha: 0.10),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: Colors.amber.withValues(alpha: 0.35)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'Sisa waktu lembur',
                              style: theme.textTheme.labelSmall?.copyWith(
                                color: const Color(0xFFB45309),
                                fontWeight: FontWeight.w700,
                                letterSpacing: 0.3,
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              request.isRunning || request.isWaiting
                                  ? countdownLabel(liveRemaining)
                                  : '00:00:00',
                              style: theme.textTheme.headlineSmall?.copyWith(
                                fontFamily: 'monospace',
                                fontWeight: FontWeight.w800,
                                color: const Color(0xFF92400E),
                              ),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              _sessionStatusText,
                              style: theme.textTheme.bodySmall?.copyWith(
                                color: theme.colorScheme.onSurfaceVariant,
                              ),
                            ),
                          ],
                        ),
                      ),
                      if (request.isSessionActive)
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 8,
                            vertical: 4,
                          ),
                          decoration: BoxDecoration(
                            color: Colors.white.withValues(alpha: 0.7),
                            borderRadius: BorderRadius.circular(20),
                          ),
                          child: Text(
                            request.isRunning
                                ? 'Lembur berjalan'
                                : 'Menunggu dimulai',
                            style: theme.textTheme.labelSmall?.copyWith(
                              color: const Color(0xFF92400E),
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          'Terpakai ${durationLabel(usedMinutes)} dari '
                          '${request.approvedLabel}',
                          style: theme.textTheme.labelSmall?.copyWith(
                            color: theme.colorScheme.onSurfaceVariant,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                      Text(
                        '$progress%',
                        style: theme.textTheme.labelSmall?.copyWith(
                          color: const Color(0xFFB45309),
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 5),
                  ClipRRect(
                    borderRadius: BorderRadius.circular(8),
                    child: LinearProgressIndicator(
                      value: progress / 100,
                      minHeight: 6,
                      backgroundColor: Colors.amber.withValues(alpha: 0.25),
                      valueColor:
                          const AlwaysStoppedAnimation<Color>(Colors.orange),
                    ),
                  ),
                ],
              ),
            ),
          ],
          if (request.adminNote != null && request.adminNote!.isNotEmpty) ...[
            const SizedBox(height: 8),
            Text(
              'Catatan admin: ${request.adminNote}',
              style: theme.textTheme.bodySmall?.copyWith(
                fontStyle: FontStyle.italic,
              ),
            ),
          ],
          if (request.totalProgressPhotos > 0) ...[
            const SizedBox(height: 8),
            Text(
              '${request.totalProgressPhotos} foto bukti proses tersimpan',
              style: theme.textTheme.labelSmall?.copyWith(
                color: theme.colorScheme.onSurfaceVariant,
              ),
            ),
          ],
          if (request.isPending || request.isRunning) ...[
            const SizedBox(height: 12),
            if (request.isPending)
              Row(
                children: [
                  OutlinedButton.icon(
                    onPressed: busy ? null : widget.onCancel,
                    icon: const Icon(Icons.close_rounded, size: 16),
                    label: const Text('Batalkan'),
                  ),
                ],
              ),
            if (request.canUploadProgressPhoto) ...[
              SizedBox(
                width: double.infinity,
                child: OutlinedButton.icon(
                  onPressed: busy ? null : widget.onProgress,
                  icon: const Icon(Icons.photo_camera_outlined, size: 18),
                  label: const Text('Ambil Bukti Proses Lembur'),
                ),
              ),
              const SizedBox(height: 8),
            ],
            if (request.canFinish)
              SizedBox(
                width: double.infinity,
                child: FilledButton.icon(
                  onPressed: busy ? null : widget.onFinish,
                  icon: const Icon(Icons.stop_circle_outlined, size: 18),
                  label: const Text('Akhiri Lembur'),
                  style: FilledButton.styleFrom(
                    backgroundColor: Colors.red.shade600,
                    foregroundColor: Colors.white,
                  ),
                ),
              ),
          ],
        ],
      ),
    );
  }
}

class _InfoChip extends StatelessWidget {
  const _InfoChip({required this.icon, required this.text});

  final IconData icon;
  final String text;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 13, color: theme.colorScheme.outline),
        const SizedBox(width: 4),
        Text(
          text,
          style: theme.textTheme.labelSmall?.copyWith(
            color: theme.colorScheme.onSurfaceVariant,
          ),
        ),
      ],
    );
  }
}

/// Formulir pengajuan lembur pada bottom sheet.
class _OvertimeFormSheet extends StatefulWidget {
  const _OvertimeFormSheet();

  @override
  State<_OvertimeFormSheet> createState() => _OvertimeFormSheetState();
}

class _OvertimeFormSheetState extends State<_OvertimeFormSheet> {
  final _formKey = GlobalKey<FormState>();
  final _reasonController = TextEditingController();

  late DateTime _date = DateTime.now();
  bool _submitting = false;

  @override
  void dispose() {
    _reasonController.dispose();
    super.dispose();
  }

  Future<void> _pickDate() async {
    final now = DateTime.now();
    final picked = await showDatePicker(
      context: context,
      initialDate: _date.isBefore(now) ? now : _date,
      firstDate: DateTime(now.year, now.month, now.day),
      lastDate: now.add(const Duration(days: 120)),
      helpText: 'Tanggal lembur',
    );

    if (picked != null) {
      setState(() => _date = picked);
    }
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) {
      return;
    }

    setState(() => _submitting = true);

    try {
      await AppScope.of(context).service.submitOvertime(
            requestedDate: DateFormat('yyyy-MM-dd').format(_date),
            reason: _reasonController.text.trim(),
          );

      if (!mounted) {
        return;
      }

      Navigator.of(context).pop(true);
    } on ApiException catch (error) {
      if (!mounted) {
        return;
      }

      showMessage(
        context,
        error.errorFor('reason') ??
            error.errorFor('requested_date') ??
            error.message,
        error: true,
      );
    } catch (_) {
      if (!mounted) {
        return;
      }

      showMessage(context, 'Gagal mengirim pengajuan. Coba lagi.', error: true);
    } finally {
      if (mounted) {
        setState(() => _submitting = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Padding(
      padding: EdgeInsets.only(
        left: 20,
        right: 20,
        top: 8,
        bottom: MediaQuery.of(context).viewInsets.bottom + 24,
      ),
      child: Form(
        key: _formKey,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              'Ajukan Lembur',
              style: theme.textTheme.titleLarge?.copyWith(
                fontWeight: FontWeight.w700,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              'Pengajuan akan direview admin. Lembur mulai dihitung setelah '
              'jam pulang (jam masuk + jam kerja normal), berlaku sama untuk '
              'hari kerja maupun Minggu. Rekap lembur selalu memakai jam yang '
              'disetujui admin meskipun sesi diakhiri lebih awal.',
              style: theme.textTheme.bodySmall?.copyWith(
                color: theme.colorScheme.onSurfaceVariant,
              ),
            ),
            const SizedBox(height: 18),
            InkWell(
              onTap: _pickDate,
              borderRadius: BorderRadius.circular(12),
              child: InputDecorator(
                decoration: const InputDecoration(
                  labelText: 'Tanggal lembur',
                  prefixIcon: Icon(Icons.event_outlined),
                ),
                child: Text(
                  DateFormat('EEEE, d MMMM yyyy', 'id_ID').format(_date),
                ),
              ),
            ),
            const SizedBox(height: 14),
            TextFormField(
              controller: _reasonController,
              maxLines: 4,
              maxLength: 1000,
              textCapitalization: TextCapitalization.sentences,
              decoration: const InputDecoration(
                labelText: 'Alasan / pekerjaan lembur',
                alignLabelWithHint: true,
                helperText: 'Minimal 10 karakter.',
              ),
              validator: (value) {
                final text = value?.trim() ?? '';

                if (text.isEmpty) {
                  return 'Alasan lembur wajib diisi.';
                }

                if (text.length < 10) {
                  return 'Alasan lembur minimal 10 karakter.';
                }

                return null;
              },
            ),
            const SizedBox(height: 8),
            FilledButton(
              onPressed: _submitting ? null : _submit,
              style: FilledButton.styleFrom(
                padding: const EdgeInsets.symmetric(vertical: 16),
              ),
              child: _submitting
                  ? const SizedBox(
                      width: 20,
                      height: 20,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : const Text('Kirim Pengajuan'),
            ),
          ],
        ),
      ),
    );
  }
}
