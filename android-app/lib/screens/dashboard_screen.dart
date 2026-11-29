import 'package:material_ui/material_ui.dart';

import '../app.dart';
import '../core/api_exception.dart';
import '../core/camera_service.dart';
import '../core/format.dart';
import '../models/attendance.dart';
import '../models/dashboard_data.dart';
import '../models/overtime_request.dart';
import '../models/user.dart';
import '../widgets/common.dart';

class DashboardScreen extends StatefulWidget {
  const DashboardScreen({super.key});

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  final _camera = CameraService();

  DashboardData? _data;
  TodayAttendanceStatus? _today;
  String? _error;
  bool _loading = true;
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  Future<void> _load() async {
    final state = AppScope.of(context);

    if (mounted) {
      setState(() {
        _loading = _data == null;
        _error = null;
      });
    }

    try {
      final results = await Future.wait([
        state.service.dashboard(),
        state.service.todayStatus(),
      ]);

      if (!mounted) {
        return;
      }

      setState(() {
        _data = results[0] as DashboardData;
        _today = results[1] as TodayAttendanceStatus;
        _loading = false;
      });
    } on ApiException catch (error) {
      if (!mounted) {
        return;
      }

      if (error.statusCode == 401) {
        await state.logout();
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
        _error = 'Gagal memuat data. Periksa koneksi internet Anda.';
        _loading = false;
      });
    }
  }

  /// Ambil foto lewat kamera lalu kirim ke endpoint absen.
  Future<void> _capture({
    required String confirmation,
    required Future<String> Function(String photoPath) submit,
  }) async {
    final approved = await confirmCamera(context, message: confirmation);
    if (!approved || !mounted) {
      return;
    }

    setState(() => _busy = true);

    try {
      final path = await _camera.capture(title: confirmation);

      if (path != null) {
        final message = await submit(path);
        if (mounted) {
          showMessage(context, message);
        }
      }
    } on CameraException catch (error) {
      if (mounted) {
        showMessage(context, error.message, error: true);
      }
    } on ApiException catch (error) {
      if (mounted) {
        showMessage(context, error.message, error: true);
      }
    } catch (_) {
      if (mounted) {
        showMessage(context, 'Gagal mengirim foto. Coba lagi.', error: true);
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

  Future<void> _checkIn() async {
    final service = AppScope.of(context).service;

    await _capture(
      confirmation:
          'Foto wajah Anda diambil saat ini sebagai bukti absen masuk. '
          'Pastikan pencahayaan cukup.',
      submit: (path) async {
        await service.checkIn(path);
        return 'Absen masuk berhasil dicatat.';
      },
    );
  }

  Future<void> _checkOut() async {
    final noteController = TextEditingController();
    final approved = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Absen Pulang'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Text(
              'Ambil foto sebagai bukti absen pulang. Anda juga dapat '
              'menambahkan catatan pekerjaan hari ini.',
            ),
            const SizedBox(height: 16),
            TextField(
              controller: noteController,
              maxLength: 255,
              maxLines: 2,
              decoration: const InputDecoration(
                labelText: 'Catatan (opsional)',
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(context).pop(false),
            child: const Text('Batal'),
          ),
          FilledButton.icon(
            onPressed: () => Navigator.of(context).pop(true),
            icon: const Icon(Icons.photo_camera_outlined),
            label: const Text('Buka Kamera'),
          ),
        ],
      ),
    );

    final note = noteController.text;
    noteController.dispose();

    if (approved != true || !mounted) {
      return;
    }

    final service = AppScope.of(context).service;

    await _capture(
      confirmation:
          'Foto diambil sebagai bukti absen pulang dan durasi kerja Anda '
          'akan dihitung otomatis.',
      submit: (path) async {
        await service.checkOut(path, note: note);
        return 'Absen pulang berhasil dicatat.';
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) {
      return const Center(child: CircularProgressIndicator());
    }

    if (_error != null && _data == null) {
      return ErrorRetry(message: _error!, onRetry: _load);
    }

    final data = _data;

    if (data == null) {
      return ErrorRetry(
        message: 'Data tidak tersedia.',
        onRetry: _load,
      );
    }

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
        children: [
          _GreetingCard(user: AppScope.of(context).user),
          const SizedBox(height: 14),
          _AttendanceCard(
            today: _today,
            busy: _busy,
            onCheckIn: _checkIn,
            onCheckOut: _checkOut,
          ),
          const SizedBox(height: 14),
          _MonthSummarySection(recap: data.monthRecap),
          const SizedBox(height: 14),
          _SixDaySection(data: data),
          if (data.todayOvertimeRequest != null) ...[
            const SizedBox(height: 14),
            _OvertimeTodayCard(request: data.todayOvertimeRequest!),
          ],
        ],
      ),
    );
  }
}

class _GreetingCard extends StatelessWidget {
  const _GreetingCard({required this.user});

  final User? user;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final subtitle = [
      if (user?.position != null && user!.position!.isNotEmpty)
        user!.position!,
      if (user?.employeeCode != null && user!.employeeCode!.isNotEmpty)
        user!.employeeCode!,
    ].join(' • ');

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Halo, ${user?.name ?? 'Pegawai'} 👋',
          style: theme.textTheme.titleLarge?.copyWith(
            fontWeight: FontWeight.w700,
          ),
        ),
        if (subtitle.isNotEmpty) ...[
          const SizedBox(height: 2),
          Text(
            subtitle,
            style: theme.textTheme.bodySmall?.copyWith(
              color: theme.colorScheme.onSurfaceVariant,
            ),
          ),
        ],
      ],
    );
  }
}

class _AttendanceCard extends StatelessWidget {
  const _AttendanceCard({
    required this.today,
    required this.busy,
    required this.onCheckIn,
    required this.onCheckOut,
  });

  final TodayAttendanceStatus? today;
  final bool busy;
  final Future<void> Function() onCheckIn;
  final Future<void> Function() onCheckOut;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final status = today;
    final attendance = status?.attendance;
    final hasOut = attendance?.checkOutAt != null;

    final Color accent;
    final String statusText;

    if (hasOut) {
      accent = Colors.green;
      statusText = 'Absensi hari ini selesai';
    } else if (status?.hasCheckedIn == true) {
      accent = Colors.orange;
      statusText = 'Sudah absen masuk, belum absen pulang';
    } else {
      accent = Colors.blueGrey;
      statusText = 'Belum absen masuk';
    }

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: theme.colorScheme.surface,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: accent.withValues(alpha: 0.35)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(Icons.event_available_rounded, size: 18, color: accent),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  status?.todayLabel ?? 'Hari ini',
                  style: theme.textTheme.labelLarge?.copyWith(color: accent),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Text(
            statusText,
            style: theme.textTheme.titleMedium?.copyWith(
              fontWeight: FontWeight.w700,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            attendance != null
                ? 'Masuk ${attendance.checkInTime ?? '--:--'} • '
                    'Pulang ${attendance.checkOutTime ?? '--:--'}'
                : 'Jendela absen masuk ${status?.checkInWindow ?? '- - -'}',
            style: theme.textTheme.bodySmall?.copyWith(
              color: theme.colorScheme.onSurfaceVariant,
            ),
          ),
          if (status != null &&
              status.hasCheckedIn &&
              !status.hasCheckedOut &&
              status.checkOutRemainingMinutes > 0) ...[
            const SizedBox(height: 8),
            Row(
              children: [
                Icon(Icons.timer_outlined, size: 14, color: accent),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(
                    'Absen pulang bisa dilakukan dalam '
                    '${status.checkOutRemainingLabel ?? durationLabel(status.checkOutRemainingMinutes)}'
                    ' (sejak ${timeLabel(status.checkOutAvailableAt)})',
                    style: theme.textTheme.bodySmall?.copyWith(color: accent),
                  ),
                ),
              ],
            ),
          ],
          if (status != null && status.isSunday && !status.hasCheckedIn) ...[
            const SizedBox(height: 8),
            Text(
              status.hasApprovedOvertime
                  ? 'Hari Minggu: absensi dibuka karena lembur Anda disetujui.'
                  : 'Hari Minggu adalah hari libur. Ajukan lembur untuk dapat absen.',
              style: theme.textTheme.bodySmall?.copyWith(
                color: theme.colorScheme.error,
              ),
            ),
          ],
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: FilledButton.icon(
                  onPressed: busy || status == null || !status.canCheckIn
                      ? null
                      : () => onCheckIn(),
                  icon: const Icon(Icons.login_rounded, size: 18),
                  label: const Text('Absen Masuk'),
                  style: FilledButton.styleFrom(
                    padding: const EdgeInsets.symmetric(vertical: 14),
                  ),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: FilledButton.tonalIcon(
                  onPressed: busy || status == null || !status.canCheckOut
                      ? null
                      : () => onCheckOut(),
                  icon: const Icon(Icons.logout_rounded, size: 18),
                  label: const Text('Absen Pulang'),
                  style: FilledButton.styleFrom(
                    padding: const EdgeInsets.symmetric(vertical: 14),
                  ),
                ),
              ),
            ],
          ),
          if (busy) ...[
            const SizedBox(height: 12),
            const LinearProgressIndicator(minHeight: 3),
          ],
        ],
      ),
    );
  }
}

class _MonthSummarySection extends StatelessWidget {
  const _MonthSummarySection({required this.recap});

  final MonthRecapSummary recap;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Rekap ${recap.monthLabel}',
          style: theme.textTheme.titleSmall?.copyWith(
            fontWeight: FontWeight.w700,
          ),
        ),
        const SizedBox(height: 8),
        GridView.count(
          crossAxisCount: 2,
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          mainAxisSpacing: 10,
          crossAxisSpacing: 10,
          childAspectRatio: 1.75,
          children: [
            StatCard(
              label: 'Hari masuk',
              value: '${recap.days} hari',
              icon: Icons.calendar_month_outlined,
            ),
            StatCard(
              label: 'Jam kerja',
              value: recap.workedLabel,
              icon: Icons.schedule_outlined,
            ),
            StatCard(
              label: 'Lembur',
              value: recap.overtimeLabel,
              icon: Icons.more_time_outlined,
            ),
            StatCard(
              label: 'Estimasi upah',
              value: recap.totalPayLabel,
              icon: Icons.payments_outlined,
              accent: Colors.teal,
            ),
          ],
        ),
      ],
    );
  }
}

class _SixDaySection extends StatelessWidget {
  const _SixDaySection({required this.data});

  final DashboardData data;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Enam hari terakhir',
          style: theme.textTheme.titleSmall?.copyWith(
            fontWeight: FontWeight.w700,
          ),
        ),
        const SizedBox(height: 8),
        Container(
          decoration: BoxDecoration(
            color: theme.colorScheme.surface,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: theme.colorScheme.outlineVariant),
          ),
          child: Column(
            children: [
              for (var i = 0; i < data.lastSixDays.length; i++) ...[
                if (i > 0) const Divider(height: 1),
                _DayRow(day: data.lastSixDays[i]),
              ],
            ],
          ),
        ),
      ],
    );
  }
}

class _DayRow extends StatelessWidget {
  const _DayRow({required this.day});

  final DaySummary day;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return ListTile(
      dense: true,
      leading: Icon(
        day.isSunday
            ? Icons.beach_access_outlined
            : (day.hasAttendance
                ? Icons.check_circle_outline
                : Icons.remove_circle_outline),
        color: day.hasAttendance
            ? Colors.teal
            : theme.colorScheme.outline,
        size: 20,
      ),
      title: Text(
        day.dateLabel,
        style: theme.textTheme.bodyMedium?.copyWith(
          fontWeight: FontWeight.w600,
        ),
      ),
      subtitle: Text(
        day.isSunday
            ? (day.hasApprovedOvertime
                ? 'Lembur disetujui'
                : 'Hari libur (Minggu)')
            : (day.hasAttendance
                ? 'Masuk ${day.checkInTime ?? '--:--'} • '
                    'Pulang ${day.checkOutTime ?? '--:--'}'
                : 'Tidak ada absensi'),
        style: theme.textTheme.bodySmall?.copyWith(
          color: theme.colorScheme.onSurfaceVariant,
        ),
      ),
      trailing: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        crossAxisAlignment: CrossAxisAlignment.end,
        children: [
          Text(
            day.workedLabel,
            style: theme.textTheme.labelMedium?.copyWith(
              fontWeight: FontWeight.w700,
            ),
          ),
          if (day.overtimeMinutes > 0)
            Text(
              '+${durationLabel(day.overtimeMinutes)} lembur',
              style: theme.textTheme.labelSmall?.copyWith(
                color: Colors.deepOrange,
              ),
            ),
        ],
      ),
    );
  }
}

class _OvertimeTodayCard extends StatelessWidget {
  const _OvertimeTodayCard({required this.request});

  final OvertimeRequest request;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: theme.colorScheme.secondaryContainer,
        borderRadius: BorderRadius.circular(16),
      ),
      child: Row(
        children: [
          Icon(
            Icons.more_time_rounded,
            color: theme.colorScheme.onSecondaryContainer,
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Lembur hari ini',
                  style: theme.textTheme.labelLarge?.copyWith(
                    color: theme.colorScheme.onSecondaryContainer,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                Text(
                  '${request.statusLabel} • ${request.approvedLabel}',
                  style: theme.textTheme.bodySmall?.copyWith(
                    color: theme.colorScheme.onSecondaryContainer,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
