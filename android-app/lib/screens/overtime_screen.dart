import 'package:material_ui/material_ui.dart';
import 'package:intl/intl.dart';

import '../app.dart';
import '../core/api_exception.dart';
import '../core/camera_service.dart' show CameraDevice;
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

  Future<void> _finish(OvertimeRequest request) async {
    final result = await Navigator.of(context).push<CaptureResult>(
      MaterialPageRoute(
        builder: (_) => CaptureScreen(
          title: 'Foto Bukti Lembur',
          instruction:
              'Ambil foto bukti pekerjaan lembur sebelum mengakhiri sesi. '
              'Durasi lembur dihitung sampai waktu ini dan lokasi foto '
              'ikut tersimpan.',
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

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
          child: Row(
            children: [
              Expanded(
                child: FilledButton.icon(
                  onPressed: _active != null || _busy ? null : _openForm,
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
            request: request,
            busy: _busy,
            onCancel: () => _cancel(request),
            onFinish: () => _finish(request),
          );
        },
      ),
    );
  }
}

class _OvertimeCard extends StatelessWidget {
  const _OvertimeCard({
    required this.request,
    required this.busy,
    required this.onCancel,
    required this.onFinish,
  });

  final OvertimeRequest request;
  final bool busy;
  final VoidCallback onCancel;
  final VoidCallback onFinish;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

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
              _InfoChip(
                icon: Icons.timer_outlined,
                text: 'Disetujui ${request.approvedLabel}',
              ),
              _InfoChip(
                icon: Icons.timelapse_rounded,
                text: 'Tercatat ${request.paidLabel}',
              ),
              _InfoChip(
                icon: Icons.pending_actions_outlined,
                text: sessionLabel,
              ),
            ],
          ),
          if (request.adminNote != null && request.adminNote!.isNotEmpty) ...[
            const SizedBox(height: 8),
            Text(
              'Catatan admin: ${request.adminNote}',
              style: theme.textTheme.bodySmall?.copyWith(
                fontStyle: FontStyle.italic,
              ),
            ),
          ],
          if (request.progressPhotos.isNotEmpty) ...[
            const SizedBox(height: 8),
            Text(
              '${request.progressPhotos.length} foto bukti proses tersimpan',
              style: theme.textTheme.labelSmall?.copyWith(
                color: theme.colorScheme.onSurfaceVariant,
              ),
            ),
          ],
          if (request.isPending || request.canFinish) ...[
            const SizedBox(height: 12),
            Row(
              children: [
                if (request.isPending)
                  OutlinedButton.icon(
                    onPressed: busy ? null : onCancel,
                    icon: const Icon(Icons.close_rounded, size: 16),
                    label: const Text('Batalkan'),
                  ),
                if (request.isPending && request.canFinish)
                  const SizedBox(width: 8),
                if (request.canFinish)
                  Expanded(
                    child: FilledButton.icon(
                      onPressed: busy ? null : onFinish,
                      icon: const Icon(Icons.stop_circle_outlined, size: 18),
                      label: const Text('Akhiri Lembur'),
                    ),
                  ),
              ],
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
              'Pengajuan akan direview admin. Lembur hanya dibayar setelah '
              'disetujui dan sesi lembur diakhiri.',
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
