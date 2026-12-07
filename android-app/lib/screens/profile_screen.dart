import 'package:material_ui/material_ui.dart';
import 'package:intl/intl.dart';

import '../app.dart';
import '../core/app_config.dart';
import '../core/app_state.dart';
import '../core/app_theme.dart';
import '../models/user.dart';
import '../widgets/common.dart';

class ProfileScreen extends StatefulWidget {
  const ProfileScreen({super.key});

  @override
  State<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends State<ProfileScreen> {
  bool _busy = false;

  Future<void> _enableNotifications() async {
    setState(() => _busy = true);

    try {
      final state = AppScope.of(context);
      final granted = await state.notifications.requestPermission();

      // Jadwalkan ulang pengingat agar langsung aktif setelah izin diberikan.
      await state.syncNotifications();

      if (!mounted) {
        return;
      }

      showMessage(
        context,
        granted
            ? 'Notifikasi aktif. Pengingat absen & status pengajuan akan dikirim.'
            : 'Izin notifikasi belum diberikan. Aktifkan lewat Pengaturan → Aplikasi → Absen Pegawai → Notifikasi.',
        error: !granted,
      );
    } catch (_) {
      if (mounted) {
        showMessage(context, 'Gagal mengaktifkan notifikasi.', error: true);
      }
    } finally {
      if (mounted) {
        setState(() => _busy = false);
      }
    }
  }

  Future<void> _retryPushRegistration() async {
    setState(() => _busy = true);

    final state = AppScope.of(context);
    final ok = await state.registerDeviceToken();

    if (!mounted) {
      return;
    }

    setState(() => _busy = false);

    showMessage(
      context,
      ok
          ? 'Perangkat berhasil didaftarkan untuk notifikasi push.'
          : (state.pushError ?? 'Gagal mendaftarkan perangkat.'),
      error: !ok,
    );
  }

  /// Buka halaman web "lupa password" di browser.
  ///
  /// Halaman web tersebut mengirim tautan pembuatan password baru ke nomor
  /// WhatsApp pegawai, jadi proses reset tidak memakai email.
  Future<void> _openForgotPassword() async {
    final state = AppScope.of(context);
    final url = AppConfig.forgotPasswordUrl(state.baseUrl);
    final phone = state.user?.phone?.trim() ?? '';

    final proceed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Reset Password'),
        content: Text(
          phone.isEmpty
              ? 'Nomor WhatsApp Anda belum diisi admin, sehingga tautan reset '
                  'password belum bisa dikirim. Hubungi admin untuk melengkapi '
                  'nomor Anda.\n\nTetap buka halaman reset password?'
              : 'Tautan untuk membuat password baru akan dikirim ke nomor '
                  'WhatsApp $phone. Lanjutkan?',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(context).pop(false),
            child: const Text('Batal'),
          ),
          FilledButton.icon(
            onPressed: () => Navigator.of(context).pop(true),
            icon: const Icon(Icons.open_in_new_rounded, size: 18),
            label: const Text('Buka Halaman'),
          ),
        ],
      ),
    );

    if (proceed != true || !mounted) {
      return;
    }

    final opened = await openExternalUrl(url);

    if (!opened && mounted) {
      showMessage(
        context,
        'Tidak dapat membuka browser. Buka manual: $url',
        error: true,
      );
    }
  }

  Future<void> _logout() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Keluar Aplikasi?'),
        content: const Text(
          'Anda perlu masuk kembali untuk melakukan absensi.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(context).pop(false),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () => Navigator.of(context).pop(true),
            child: const Text('Keluar'),
          ),
        ],
      ),
    );

    if (confirmed != true || !mounted) {
      return;
    }

    setState(() => _busy = true);
    await AppScope.of(context).logout();
  }

  String _initials(String? name) {
    if (name == null || name.trim().isEmpty) {
      return 'P';
    }

    return name
        .trim()
        .split(RegExp(r'\s+'))
        .take(2)
        .map((part) => part[0].toUpperCase())
        .join();
  }

  String _joinedLabel(User? user) {
    final joined = user?.joinedAt;

    if (joined == null || joined.isEmpty) {
      return '-';
    }

    final parsed = DateTime.tryParse(joined);

    return parsed == null
        ? joined
        : DateFormat('d MMMM yyyy', 'id_ID').format(parsed);
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final state = AppScope.of(context);
    final user = state.user;

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 32),
      children: [
        Container(
          padding: const EdgeInsets.all(18),
          decoration: BoxDecoration(
            gradient: AppTheme.emeraldGradient,
            borderRadius: BorderRadius.circular(22),
            boxShadow: [
              BoxShadow(
                color: AppTheme.emerald.withValues(alpha: 0.28),
                blurRadius: 20,
                offset: const Offset(0, 9),
              ),
            ],
          ),
          child: Row(
            children: [
              Container(
                width: 58,
                height: 58,
                decoration: BoxDecoration(
                  color: Colors.white.withValues(alpha: 0.22),
                  borderRadius: BorderRadius.circular(18),
                  border: Border.all(color: Colors.white.withValues(alpha: 0.35)),
                ),
                alignment: Alignment.center,
                child: Text(
                  _initials(user?.name),
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 21,
                    fontWeight: FontWeight.w900,
                  ),
                ),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      user?.name ?? 'Pegawai',
                      style: theme.textTheme.titleMedium?.copyWith(
                        color: Colors.white,
                        fontWeight: FontWeight.w800,
                        letterSpacing: -0.3,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      user?.email ?? '-',
                      style: theme.textTheme.bodySmall?.copyWith(
                        color: Colors.white.withValues(alpha: 0.85),
                      ),
                    ),
                    if (user?.employeeCode != null) ...[
                      const SizedBox(height: 8),
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 9,
                          vertical: 3,
                        ),
                        decoration: BoxDecoration(
                          color: Colors.white.withValues(alpha: 0.20),
                          borderRadius: BorderRadius.circular(20),
                        ),
                        child: Text(
                          user!.employeeCode!,
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 10.5,
                            fontWeight: FontWeight.w700,
                            letterSpacing: 0.4,
                          ),
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 18),
        _InfoSection(
          title: 'Data Kepegawaian',
          rows: [
            ('NIP / Kode', user?.employeeCode ?? '-'),
            ('Jabatan', user?.position ?? '-'),
            ('Telepon', user?.phone ?? '-'),
            ('Bergabung', _joinedLabel(user)),
          ],
        ),
        const SizedBox(height: 16),
        Card(
          elevation: 0,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(16),
            side: BorderSide(color: theme.colorScheme.outlineVariant),
          ),
          child: Column(
            children: [
              ListTile(
                leading: const Icon(Icons.notifications_active_outlined),
                title: const Text('Notifikasi'),
                subtitle: const Text(
                  'Pengingat absen masuk/pulang & status pengajuan lembur/ijin',
                ),
                trailing: const Icon(Icons.chevron_right_rounded, size: 18),
                onTap: _busy ? null : _enableNotifications,
              ),
              const Divider(height: 1),
              _PushStatusTile(
                status: state.pushStatus,
                error: state.pushError,
                token: state.pushToken,
                busy: _busy,
                onRetry: _retryPushRegistration,
              ),
              const Divider(height: 1),
              ListTile(
                leading: const Icon(Icons.lock_reset_outlined),
                title: const Text('Lupa Password'),
                subtitle: Text(
                  (user?.phone ?? '').trim().isEmpty
                      ? 'Nomor WhatsApp belum diisi admin — tautan reset belum bisa dikirim'
                      : 'Tautan reset password dikirim ke WhatsApp ${user!.phone}',
                ),
                trailing: const Icon(Icons.open_in_new_rounded, size: 18),
                onTap: _busy ? null : _openForgotPassword,
              ),
              const Divider(height: 1),
              const ListTile(
                leading: Icon(Icons.info_outline),
                title: Text('Versi Aplikasi'),
                subtitle: Text('${AppConfig.appVersion} — ${AppConfig.appName}'),
              ),
            ],
          ),
        ),
        const SizedBox(height: 20),
        OutlinedButton.icon(
          onPressed: _busy ? null : _logout,
          icon: _busy
              ? const SizedBox(
                  width: 16,
                  height: 16,
                  child: CircularProgressIndicator(strokeWidth: 2),
                )
              : const Icon(Icons.logout_rounded, size: 18),
          label: const Text('Keluar'),
          style: OutlinedButton.styleFrom(
            padding: const EdgeInsets.symmetric(vertical: 14),
            foregroundColor: theme.colorScheme.error,
            side: BorderSide(
              color: theme.colorScheme.error.withValues(alpha: 0.5),
            ),
          ),
        ),
      ],
    );
  }
}

class _InfoSection extends StatelessWidget {
  const _InfoSection({required this.title, required this.rows});

  final String title;
  final List<(String, String)> rows;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Card(
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(color: theme.colorScheme.outlineVariant),
      ),
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              title,
              style: theme.textTheme.labelLarge?.copyWith(
                fontWeight: FontWeight.w700,
              ),
            ),
            const SizedBox(height: 10),
            for (final row in rows)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 3),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    SizedBox(
                      width: 130,
                      child: Text(
                        row.$1,
                        style: theme.textTheme.bodySmall?.copyWith(
                          color: theme.colorScheme.onSurfaceVariant,
                        ),
                      ),
                    ),
                    Expanded(
                      child: Text(
                        row.$2,
                        style: theme.textTheme.bodyMedium?.copyWith(
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
          ],
        ),
      ),
    );
  }
}

/// Status pendaftaran notifikasi push (FCM) + tombol daftar ulang.
class _PushStatusTile extends StatelessWidget {
  const _PushStatusTile({
    required this.status,
    required this.error,
    required this.token,
    required this.busy,
    required this.onRetry,
  });

  final PushStatus status;
  final String? error;
  final String? token;
  final bool busy;
  final Future<void> Function() onRetry;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    final (IconData icon, Color color, String label) = switch (status) {
      PushStatus.registered => (
          Icons.cloud_done_outlined,
          const Color(0xFF059669),
          'Aktif',
        ),
      PushStatus.registering => (
          Icons.cloud_sync_outlined,
          const Color(0xFF0284C7),
          'Mendaftarkan…',
        ),
      PushStatus.failed => (
          Icons.cloud_off_outlined,
          const Color(0xFFDC2626),
          'Gagal terdaftar',
        ),
      PushStatus.unavailable => (
          Icons.cloud_off_outlined,
          const Color(0xFFD97706),
          'Tidak tersedia',
        ),
      PushStatus.unknown => (
          Icons.cloud_queue_outlined,
          theme.colorScheme.outline,
          'Belum dicek',
        ),
    };

    final shortToken = token == null
        ? null
        : '${token!.substring(0, token!.length.clamp(0, 16))}…';

    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 12, 8, 12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, size: 22, color: color),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Notifikasi Push',
                      style: theme.textTheme.bodyLarge,
                    ),
                    Text(
                      label,
                      style: theme.textTheme.bodySmall?.copyWith(color: color),
                    ),
                  ],
                ),
              ),
              TextButton(
                onPressed: busy ? null : () => onRetry(),
                child: Text(busy ? 'Proses…' : 'Daftar Ulang'),
              ),
            ],
          ),
          if (shortToken != null) ...[
            const SizedBox(height: 4),
            Text(
              'Token: $shortToken',
              style: theme.textTheme.labelSmall?.copyWith(
                color: theme.colorScheme.onSurfaceVariant,
                fontFamily: 'monospace',
              ),
            ),
          ],
          if (error != null && error!.isNotEmpty) ...[
            const SizedBox(height: 6),
            Text(
              error!,
              style: theme.textTheme.labelSmall?.copyWith(
                color: theme.colorScheme.error,
              ),
            ),
          ],
        ],
      ),
    );
  }
}

