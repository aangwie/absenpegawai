import 'package:material_ui/material_ui.dart';

import '../app.dart';
import '../core/api_exception.dart';
import '../core/app_theme.dart';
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
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
        children: [
          _GreetingCard(
            user: AppScope.of(context).user,
            todayLabel: _today?.todayLabel,
            isSunday: _today?.isSunday ?? false,
          ),
          const SizedBox(height: 16),
          _AttendanceCard(
            today: _today,
            busy: _busy,
            onCheckIn: _checkIn,
            onCheckOut: _checkOut,
          ),
          if (data.todayOvertimeRequest != null) ...[
            const SizedBox(height: 12),
            _OvertimeTodayCard(request: data.todayOvertimeRequest!),
          ],
          const SizedBox(height: 22),
          _SectionTitle(
            title: 'Rekap ${data.monthRecap.monthLabel}',
            icon: Icons.insights_rounded,
          ),
          const SizedBox(height: 10),
          _MonthSummarySection(recap: data.monthRecap),
          const SizedBox(height: 22),
          _SectionTitle(
            title: 'Enam hari terakhir',
            icon: Icons.timeline_rounded,
            trailing: data.sixDayWorkedLabel,
          ),
          const SizedBox(height: 10),
          _SixDaySection(data: data),
        ],
      ),
    );
  }
}

/// Judul bagian dengan ikon.
class _SectionTitle extends StatelessWidget {
  const _SectionTitle({required this.title, required this.icon, this.trailing});

  final String title;
  final IconData icon;
  final String? trailing;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Row(
      children: [
        Icon(icon, size: 17, color: theme.colorScheme.primary),
        const SizedBox(width: 7),
        Expanded(
          child: Text(
            title,
            style: theme.textTheme.titleSmall?.copyWith(
              fontWeight: FontWeight.w800,
              letterSpacing: -0.2,
            ),
          ),
        ),
        if (trailing != null)
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
            decoration: BoxDecoration(
              color: theme.colorScheme.primary.withValues(alpha: 0.10),
              borderRadius: BorderRadius.circular(20),
            ),
            child: Text(
              trailing!,
              style: theme.textTheme.labelSmall?.copyWith(
                color: theme.colorScheme.primary,
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
      ],
    );
  }
}

class _GreetingCard extends StatelessWidget {
  const _GreetingCard({
    required this.user,
    required this.todayLabel,
    required this.isSunday,
  });

  final User? user;
  final String? todayLabel;
  final bool isSunday;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final subtitle = [
      if (user?.position != null && user!.position!.isNotEmpty)
        user!.position!,
      if (user?.employeeCode != null && user!.employeeCode!.isNotEmpty)
        user!.employeeCode!,
    ].join(' • ');

    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        gradient: AppTheme.emeraldGradient,
        borderRadius: BorderRadius.circular(22),
        boxShadow: [
          BoxShadow(
            color: AppTheme.emerald.withValues(alpha: 0.30),
            blurRadius: 22,
            offset: const Offset(0, 10),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                decoration: BoxDecoration(
                  color: Colors.white.withValues(alpha: 0.20),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(Icons.today_rounded, size: 12, color: Colors.white),
                    const SizedBox(width: 5),
                    Text(
                      todayLabel ?? 'Hari ini',
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ],
                ),
              ),
              const Spacer(),
              if (isSunday)
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.20),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: const Text(
                    'Minggu',
                    style: TextStyle(
                      color: Colors.white,
                      fontSize: 10.5,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
            ],
          ),
          const SizedBox(height: 16),
          Text(
            'Halo, ${user?.name ?? 'Pegawai'} 👋',
            style: theme.textTheme.titleLarge?.copyWith(
              color: Colors.white,
              fontWeight: FontWeight.w800,
              letterSpacing: -0.4,
            ),
          ),
          if (subtitle.isNotEmpty) ...[
            const SizedBox(height: 3),
            Text(
              subtitle,
              style: theme.textTheme.bodySmall?.copyWith(
                color: Colors.white.withValues(alpha: 0.85),
              ),
            ),
          ],
        ],
      ),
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
    final IconData statusIcon;

    if (hasOut) {
      accent = const Color(0xFF059669);
      statusText = 'Absensi hari ini selesai';
      statusIcon = Icons.verified_rounded;
    } else if (status?.hasCheckedIn == true) {
      accent = const Color(0xFFD97706);
      statusText = 'Sudah masuk, belum absen pulang';
      statusIcon = Icons.timelapse_rounded;
    } else {
      accent = theme.colorScheme.onSurfaceVariant;
      statusText = 'Belum absen masuk';
      statusIcon = Icons.pending_outlined;
    }

    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: theme.colorScheme.surface,
        borderRadius: BorderRadius.circular(22),
        border: Border.all(color: theme.colorScheme.outlineVariant),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 16,
            offset: const Offset(0, 6),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: accent.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(11),
                ),
                child: Icon(statusIcon, size: 19, color: accent),
              ),
              const SizedBox(width: 11),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Absensi Hari Ini',
                      style: theme.textTheme.labelSmall?.copyWith(
                        color: theme.colorScheme.onSurfaceVariant,
                        letterSpacing: 0.3,
                      ),
                    ),
                    Text(
                      statusText,
                      style: theme.textTheme.titleSmall?.copyWith(
                        fontWeight: FontWeight.w800,
                        color: accent,
                        letterSpacing: -0.2,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: _TimeTile(
                  label: 'Masuk',
                  time: attendance?.checkInTime,
                  icon: Icons.login_rounded,
                  window: status?.checkInWindow,
                  accent: const Color(0xFF059669),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: _TimeTile(
                  label: 'Pulang',
                  time: attendance?.checkOutTime,
                  icon: Icons.logout_rounded,
                  window: status?.checkOutWindow,
                  accent: const Color(0xFF0369A1),
                ),
              ),
            ],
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
                  icon: const Icon(Icons.login_rounded, size: 19),
                  label: const Text('Absen Masuk'),
                  style: FilledButton.styleFrom(
                    padding: const EdgeInsets.symmetric(vertical: 16),
                    backgroundColor: AppTheme.emerald,
                  ),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: busy || status == null || !status.canCheckOut
                      ? null
                      : () => onCheckOut(),
                  icon: const Icon(Icons.logout_rounded, size: 19),
                  label: const Text('Absen Pulang'),
                  style: OutlinedButton.styleFrom(
                    padding: const EdgeInsets.symmetric(vertical: 16),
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

/// Kotak waktu absen (masuk/pulang).
class _TimeTile extends StatelessWidget {
  const _TimeTile({
    required this.label,
    required this.time,
    required this.icon,
    required this.accent,
    this.window,
  });

  final String label;
  final String? time;
  final IconData icon;
  final Color accent;
  final String? window;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final filled = time != null;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
      decoration: BoxDecoration(
        color: filled
            ? accent.withValues(alpha: 0.08)
            : theme.colorScheme.surfaceContainerHighest.withValues(alpha: 0.5),
        borderRadius: BorderRadius.circular(15),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, size: 13, color: filled ? accent : theme.colorScheme.outline),
              const SizedBox(width: 5),
              Text(
                label,
                style: theme.textTheme.labelSmall?.copyWith(
                  color: filled ? accent : theme.colorScheme.onSurfaceVariant,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            filled ? time! : '--:--',
            style: theme.textTheme.titleLarge?.copyWith(
              fontWeight: FontWeight.w800,
              letterSpacing: -0.6,
              color: filled ? accent : theme.colorScheme.outline,
            ),
          ),
          Text(
            window != null && window!.isNotEmpty ? window! : 'jam absen',
            style: theme.textTheme.labelSmall?.copyWith(
              fontSize: 10,
              color: theme.colorScheme.onSurfaceVariant,
            ),
          ),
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
    return GridView.count(
      crossAxisCount: 2,
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      mainAxisSpacing: 10,
      crossAxisSpacing: 10,
      childAspectRatio: 1.62,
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
          accent: const Color(0xFFD97706),
        ),
        StatCard(
          label: 'Estimasi upah',
          value: recap.totalPayLabel,
          icon: Icons.payments_outlined,
          accent: AppTheme.emeraldDark,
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

    return Container(
      decoration: BoxDecoration(
        color: theme.colorScheme.surface,
        borderRadius: BorderRadius.circular(20),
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
