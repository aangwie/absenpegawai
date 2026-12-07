import 'package:material_ui/material_ui.dart';
import 'package:intl/intl.dart';

import '../app.dart';
import '../core/api_exception.dart';
import '../models/leave_request.dart';
import '../widgets/common.dart';

/// Layar pengajuan ijin / sakit / cuti untuk pegawai.
class LeaveScreen extends StatefulWidget {
  const LeaveScreen({super.key});

  @override
  State<LeaveScreen> createState() => _LeaveScreenState();
}

class _LeaveScreenState extends State<LeaveScreen> {
  List<LeaveRequest> _items = const [];
  int _pendingCount = 0;
  int _approvedDays = 0;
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
      final overview = await service.leaves();

      if (!mounted) {
        return;
      }

      setState(() {
        _items = overview.items;
        _pendingCount = overview.pendingCount;
        _approvedDays = overview.approvedDays;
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
        _error = 'Gagal memuat data ijin. Periksa koneksi internet Anda.';
        _loading = false;
      });
    }
  }

  Future<void> _openForm() async {
    final submitted = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (context) => const _LeaveFormSheet(),
    );

    if (submitted == true) {
      await _load();

      if (mounted) {
        showMessage(
          context,
          'Pengajuan ijin terkirim. Admin sudah diberi tahu lewat WhatsApp.',
        );
      }
    }
  }

  Future<void> _cancel(LeaveRequest request) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Batalkan Pengajuan?'),
        content: Text(
          'Pengajuan ${request.typeLabel.toLowerCase()} tanggal '
          '${request.periodLabel} akan dihapus.',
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
      await AppScope.of(context).service.cancelLeave(request.id);
      if (mounted) {
        showMessage(context, 'Pengajuan ijin dibatalkan.');
      }
    } on ApiException catch (error) {
      if (mounted) {
        showMessage(context, error.message, error: true);
      }
    } catch (_) {
      if (mounted) {
        showMessage(context, 'Gagal membatalkan pengajuan.', error: true);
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
                  onPressed: _busy ? null : _openForm,
                  icon: const Icon(Icons.edit_calendar_rounded, size: 18),
                  label: const Text('Ajukan Ijin'),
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
        if (_items.isNotEmpty)
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Row(
              children: [
                Expanded(
                  child: StatCard(
                    label: 'Menunggu',
                    value: '$_pendingCount',
                    icon: Icons.hourglass_empty_rounded,
                    accent: const Color(0xFFD97706),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: StatCard(
                    label: 'Hari disetujui',
                    value: '$_approvedDays',
                    icon: Icons.event_available_rounded,
                  ),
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
        message: 'Belum ada pengajuan ijin. Tekan "Ajukan Ijin" untuk '
            'mengirim ijin, sakit, atau cuti.',
        icon: Icons.event_busy_outlined,
      );
    }

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.separated(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
        itemCount: _items.length,
        separatorBuilder: (_, _) => const SizedBox(height: 10),
        itemBuilder: (context, index) {
          final request = _items[index];

          return _LeaveCard(
            request: request,
            busy: _busy,
            onCancel: () => _cancel(request),
          );
        },
      ),
    );
  }
}

class _LeaveCard extends StatelessWidget {
  const _LeaveCard({
    required this.request,
    required this.busy,
    required this.onCancel,
  });

  final LeaveRequest request;
  final bool busy;
  final VoidCallback onCancel;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    final (Color color, IconData icon) = switch (request.status) {
      'approved' => (const Color(0xFF059669), Icons.verified_outlined),
      'rejected' => (const Color(0xFFDC2626), Icons.block_outlined),
      _ => (const Color(0xFFD97706), Icons.hourglass_empty_rounded),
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
                  request.periodLabel,
                  style: theme.textTheme.bodyMedium?.copyWith(
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
              Container(
                padding:
                    const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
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
          Wrap(
            spacing: 12,
            runSpacing: 6,
            children: [
              _InfoChip(icon: Icons.label_outline, text: request.typeLabel),
              _InfoChip(
                icon: Icons.date_range_rounded,
                text: '${request.days} hari',
              ),
              if (request.createdLabel != null)
                _InfoChip(
                  icon: Icons.schedule_rounded,
                  text: request.createdLabel!,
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
          if (request.adminNote != null && request.adminNote!.isNotEmpty) ...[
            const SizedBox(height: 8),
            Text(
              'Catatan admin: ${request.adminNote}',
              style: theme.textTheme.bodySmall?.copyWith(
                fontStyle: FontStyle.italic,
              ),
            ),
          ],
          if (request.canCancel) ...[
            const SizedBox(height: 12),
            Align(
              alignment: Alignment.centerRight,
              child: OutlinedButton.icon(
                onPressed: busy ? null : onCancel,
                icon: const Icon(Icons.close_rounded, size: 16),
                label: const Text('Batalkan'),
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


/// Formulir pengajuan ijin pada bottom sheet.
class _LeaveFormSheet extends StatefulWidget {
  const _LeaveFormSheet();

  @override
  State<_LeaveFormSheet> createState() => _LeaveFormSheetState();
}

class _LeaveFormSheetState extends State<_LeaveFormSheet> {
  final _formKey = GlobalKey<FormState>();
  final _reasonController = TextEditingController();

  String _type = LeaveRequest.typeIzin;
  late DateTime _startDate = DateTime.now();
  late DateTime _endDate = DateTime.now();
  bool _submitting = false;

  static const _types = <String, String>{
    LeaveRequest.typeIzin: 'Ijin',
    LeaveRequest.typeSakit: 'Sakit',
    LeaveRequest.typeCuti: 'Cuti',
  };

  @override
  void dispose() {
    _reasonController.dispose();
    super.dispose();
  }

  Future<void> _pickDate({required bool isStart}) async {
    final now = DateTime.now();
    final initial = isStart ? _startDate : _endDate;

    final picked = await showDatePicker(
      context: context,
      initialDate: initial.isBefore(now) ? now : initial,
      firstDate: DateTime(now.year, now.month, now.day),
      lastDate: now.add(const Duration(days: 365)),
      helpText: isStart ? 'Tanggal mulai' : 'Tanggal selesai',
    );

    if (picked == null) {
      return;
    }

    setState(() {
      if (isStart) {
        _startDate = picked;

        // Tanggal selesai tidak boleh mendahului tanggal mulai.
        if (_endDate.isBefore(picked)) {
          _endDate = picked;
        }
      } else {
        _endDate = picked;
      }
    });
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) {
      return;
    }

    setState(() => _submitting = true);

    try {
      await AppScope.of(context).service.submitLeave(
            type: _type,
            startDate: DateFormat('yyyy-MM-dd').format(_startDate),
            endDate: DateFormat('yyyy-MM-dd').format(_endDate),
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
            error.errorFor('start_date') ??
            error.errorFor('end_date') ??
            error.errorFor('type') ??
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
              'Ajukan Ijin',
              style: theme.textTheme.titleLarge?.copyWith(
                fontWeight: FontWeight.w700,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              'Pengajuan akan direview admin. Hari yang disetujui tercatat '
              'sebagai ijin, bukan alpha.',
              style: theme.textTheme.bodySmall?.copyWith(
                color: theme.colorScheme.onSurfaceVariant,
              ),
            ),
            const SizedBox(height: 18),
            SegmentedButton<String>(
              segments: _types.entries
                  .map(
                    (entry) => ButtonSegment(
                      value: entry.key,
                      label: Text(entry.value),
                    ),
                  )
                  .toList(),
              selected: {_type},
              onSelectionChanged: _submitting
                  ? null
                  : (selection) => setState(() => _type = selection.first),
            ),
            const SizedBox(height: 16),
            Row(
              children: [
                Expanded(
                  child: InkWell(
                    onTap: _submitting
                        ? null
                        : () => _pickDate(isStart: true),
                    borderRadius: BorderRadius.circular(12),
                    child: InputDecorator(
                      decoration: const InputDecoration(
                        labelText: 'Mulai',
                        prefixIcon: Icon(Icons.event_outlined),
                      ),
                      child: Text(
                        DateFormat('d MMM yyyy', 'id_ID').format(_startDate),
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: InkWell(
                    onTap: _submitting
                        ? null
                        : () => _pickDate(isStart: false),
                    borderRadius: BorderRadius.circular(12),
                    child: InputDecorator(
                      decoration: const InputDecoration(
                        labelText: 'Selesai',
                        prefixIcon: Icon(Icons.event_available_outlined),
                      ),
                      child: Text(
                        DateFormat('d MMM yyyy', 'id_ID').format(_endDate),
                      ),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Text(
              'Isi tanggal selesai sama dengan tanggal mulai bila hanya satu hari.',
              style: theme.textTheme.labelSmall?.copyWith(
                color: theme.colorScheme.onSurfaceVariant,
              ),
            ),
            const SizedBox(height: 14),
            TextFormField(
              controller: _reasonController,
              maxLines: 4,
              maxLength: 1000,
              textCapitalization: TextCapitalization.sentences,
              decoration: const InputDecoration(
                labelText: 'Keterangan',
                alignLabelWithHint: true,
                helperText: 'Minimal 10 karakter.',
              ),
              validator: (value) {
                final text = value?.trim() ?? '';

                if (text.isEmpty) {
                  return 'Keterangan wajib diisi.';
                }

                if (text.length < 10) {
                  return 'Keterangan minimal 10 karakter.';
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

