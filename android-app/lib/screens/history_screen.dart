import 'package:material_ui/material_ui.dart';
import 'package:intl/intl.dart';
import 'package:url_launcher/url_launcher.dart';

import '../app.dart';
import '../core/api_exception.dart';
import '../core/format.dart';
import '../models/attendance.dart';
import '../models/geo_point.dart';
import '../models/recap.dart';
import '../widgets/common.dart';

class HistoryScreen extends StatefulWidget {
  const HistoryScreen({super.key});

  @override
  State<HistoryScreen> createState() => _HistoryScreenState();
}

class _HistoryScreenState extends State<HistoryScreen> {
  DateTime _month = DateTime(DateTime.now().year, DateTime.now().month);
  List<Attendance> _items = const [];
  Map<String, RecapRow> _recapByDate = const {};
  Recap? _recap;
  String? _error;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  String get _monthParam => DateFormat('yyyy-MM').format(_month);

  Future<void> _load() async {
    final service = AppScope.of(context).service;

    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final attendance = await service.attendances(_monthParam);
      final recap = await service.recap(_monthParam);

      if (!mounted) {
        return;
      }

      setState(() {
        _items = attendance.data;
        _recap = recap;
        // Jam lembur per hari diambil dari rekap payroll (hanya hari yang
        // pengajuan lemburnya disetujui admin).
        _recapByDate = {
          for (final row in recap.rows)
            if (row.attendance.workDate.isNotEmpty)
              row.attendance.workDate: row,
        };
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
        _error = 'Gagal memuat riwayat. Periksa koneksi internet Anda.';
        _loading = false;
      });
    }
  }

  Future<void> _pickMonth() async {
    final picked = await showDatePicker(
      context: context,
      initialDate: _month,
      firstDate: DateTime(2020),
      lastDate: DateTime(DateTime.now().year + 1, 12),
      helpText: 'Pilih bulan',
      initialEntryMode: DatePickerEntryMode.calendarOnly,
    );

    if (picked == null) {
      return;
    }

    setState(() => _month = DateTime(picked.year, picked.month));
    await _load();
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final recap = _recap;

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
          child: Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: _pickMonth,
                  icon: const Icon(Icons.calendar_month_outlined, size: 18),
                  label: Text(
                    DateFormat('MMMM yyyy', 'id_ID').format(_month),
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
        if (recap != null)
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: theme.colorScheme.primaryContainer,
                borderRadius: BorderRadius.circular(16),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Rekap ${recap.monthLabel}',
                    style: theme.textTheme.labelLarge?.copyWith(
                      color: theme.colorScheme.onPrimaryContainer,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  const SizedBox(height: 10),
                  Wrap(
                    spacing: 18,
                    runSpacing: 8,
                    children: [
                      _RecapPoint(
                        label: 'Hari masuk',
                        value: '${recap.totals.days} hari',
                      ),
                      _RecapPoint(
                        label: 'Jam kerja',
                        value: recap.totals.workedLabel,
                      ),
                      _RecapPoint(
                        label: 'Lembur',
                        value: recap.totals.overtimeLabel,
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
        Expanded(child: _buildList(theme)),
      ],
    );
  }

  Widget _buildList(ThemeData theme) {
    if (_loading) {
      return const Center(child: CircularProgressIndicator());
    }

    if (_error != null) {
      return ErrorRetry(message: _error!, onRetry: _load);
    }

    if (_items.isEmpty) {
      return const EmptyState(
        message: 'Belum ada data absensi pada bulan ini.',
        icon: Icons.event_busy_outlined,
      );
    }

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.separated(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
        itemCount: _items.length,
        separatorBuilder: (_, _) => const SizedBox(height: 8),
        itemBuilder: (context, index) {
          final item = _items[index];

          return _AttendanceTile(
            item: item,
            recap: _recapByDate[item.workDate],
          );
        },
      ),
    );
  }
}

class _RecapPoint extends StatelessWidget {
  const _RecapPoint({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: theme.textTheme.labelSmall?.copyWith(
            color: theme.colorScheme.onPrimaryContainer.withValues(alpha: 0.75),
          ),
        ),
        Text(
          value,
          style: theme.textTheme.titleSmall?.copyWith(
            color: theme.colorScheme.onPrimaryContainer,
            fontWeight: FontWeight.w700,
          ),
        ),
      ],
    );
  }
}


class _AttendanceTile extends StatelessWidget {
  const _AttendanceTile({required this.item, this.recap});

  final Attendance item;

  /// Baris rekap bulanan (berisi jam lembur yang dihitung payroll).
  final RecapRow? recap;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final overtimeMinutes = recap?.overtimeMinutes ?? 0;

    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: theme.colorScheme.surface,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: item.isComplete
              ? theme.colorScheme.outlineVariant
              : theme.colorScheme.error.withValues(alpha: 0.4),
        ),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              color: item.isComplete
                  ? theme.colorScheme.primaryContainer
                  : theme.colorScheme.errorContainer,
              borderRadius: BorderRadius.circular(12),
            ),
            child: Icon(
              item.isComplete
                  ? Icons.check_rounded
                  : Icons.pending_actions_outlined,
              color: item.isComplete
                  ? theme.colorScheme.onPrimaryContainer
                  : theme.colorScheme.onErrorContainer,
              size: 22,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  item.workDateLabel,
                  style: theme.textTheme.bodyMedium?.copyWith(
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  'Masuk ${item.checkInTime ?? '--:--'} • '
                  'Pulang ${item.checkOutTime ?? '--:--'}',
                  style: theme.textTheme.bodySmall?.copyWith(
                    color: theme.colorScheme.onSurfaceVariant,
                  ),
                ),
                if (item.note != null && item.note!.isNotEmpty) ...[
                  const SizedBox(height: 4),
                  Text(
                    item.note!,
                    style: theme.textTheme.bodySmall?.copyWith(
                      fontStyle: FontStyle.italic,
                    ),
                  ),
                ],
                if (item.checkInLocation != null ||
                    item.checkOutLocation != null) ...[
                  const SizedBox(height: 6),
                  _LocationLine(
                    label: 'Masuk',
                    point: item.checkInLocation,
                  ),
                  if (item.checkOutLocation != null)
                    _LocationLine(
                      label: 'Pulang',
                      point: item.checkOutLocation,
                    ),
                ],
              ],
            ),
          ),
          const SizedBox(width: 8),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                item.workedLabel,
                style: theme.textTheme.labelMedium?.copyWith(
                  fontWeight: FontWeight.w700,
                ),
              ),
              if (overtimeMinutes > 0)
                Padding(
                  padding: const EdgeInsets.only(top: 2),
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 6,
                      vertical: 2,
                    ),
                    decoration: BoxDecoration(
                      color: const Color(0xFFD97706).withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Text(
                      '+${durationLabel(overtimeMinutes)} lembur',
                      style: theme.textTheme.labelSmall?.copyWith(
                        fontSize: 9.5,
                        fontWeight: FontWeight.w700,
                        color: const Color(0xFFB45309),
                      ),
                    ),
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }
}

/// Baris lokasi (geotag) pada riwayat absensi; bisa diketuk untuk buka peta.
class _LocationLine extends StatelessWidget {
  const _LocationLine({required this.label, required this.point});

  final String label;
  final GeoPoint? point;

  @override
  Widget build(BuildContext context) {
    final geo = point;

    if (geo == null) {
      return const SizedBox.shrink();
    }

    final theme = Theme.of(context);
    final url = geo.mapsUrl;

    final content = Row(
      children: [
        Icon(
          Icons.location_on_outlined,
          size: 12,
          color: theme.colorScheme.primary,
        ),
        const SizedBox(width: 4),
        Expanded(
          child: Text(
            '$label: ${geo.label}',
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: theme.textTheme.labelSmall?.copyWith(
              color: theme.colorScheme.onSurfaceVariant,
            ),
          ),
        ),
        if (geo.accuracyLabel != null)
          Text(
            geo.accuracyLabel!,
            style: theme.textTheme.labelSmall?.copyWith(
              fontSize: 9.5,
              color: theme.colorScheme.outline,
            ),
          ),
      ],
    );

    if (url == null || url.isEmpty) {
      return content;
    }

    return InkWell(
      onTap: () async {
        final uri = Uri.tryParse(url);
        if (uri != null) {
          await launchUrl(uri, mode: LaunchMode.externalApplication);
        }
      },
      child: content,
    );
  }
}

