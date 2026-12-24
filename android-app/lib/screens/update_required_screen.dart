import 'package:material_ui/material_ui.dart';

import '../app.dart';
import '../core/app_config.dart';
import '../core/app_theme.dart';
import '../widgets/common.dart';
import '../widgets/medianet_logo.dart';

/// Layar blokir ketika versi aplikasi sudah tidak didukung server.
///
/// Pengguna diarahkan mengunduh APK terbaru (hanya arm64-v8a dan
/// armeabi-v7a) sebelum dapat kembali memakai aplikasi.
class UpdateRequiredScreen extends StatelessWidget {
  const UpdateRequiredScreen({super.key});

  Future<void> _download(BuildContext context, String url) async {
    final opened = await openExternalUrl(url);

    if (!opened && context.mounted) {
      showMessage(
        context,
        'Tidak dapat membuka tautan unduhan. Salin alamat rilis: ${AppConfig.releaseUrl}',
        error: true,
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final release = state.releaseInfo;
    final theme = Theme.of(context);

    return Scaffold(
      body: DecoratedBox(
        decoration: const BoxDecoration(gradient: AppTheme.crimsonGradient),
        child: SafeArea(
          child: Center(
            child: SingleChildScrollView(
              padding: const EdgeInsets.all(24),
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 440),
                child: Container(
                  padding: const EdgeInsets.all(24),
                  decoration: BoxDecoration(
                    color: theme.colorScheme.surface,
                    borderRadius: BorderRadius.circular(28),
                    boxShadow: const [
                      BoxShadow(
                        color: Color(0x33000000),
                        blurRadius: 30,
                        offset: Offset(0, 12),
                      ),
                    ],
                  ),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      const Center(child: MedianetLogo.letter(size: 64)),
                      const SizedBox(height: 16),
                      Text(
                        'Perbarui aplikasi',
                        textAlign: TextAlign.center,
                        style: theme.textTheme.headlineSmall?.copyWith(
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                      const SizedBox(height: 8),
                      Text(
                        'Versi aplikasi yang terpasang (${AppConfig.appVersion}) '
                        'sudah tidak didukung. Unduh dan pasang versi terbaru '
                        '${release.latestVersionName} untuk melanjutkan.',
                        textAlign: TextAlign.center,
                        style: theme.textTheme.bodyMedium?.copyWith(
                          color: theme.colorScheme.onSurfaceVariant,
                          height: 1.45,
                        ),
                      ),
                      const SizedBox(height: 20),
                      ...release.apks.map((apk) {
                        return Padding(
                          padding: const EdgeInsets.only(bottom: 10),
                          child: apk.isRecommended
                              ? FilledButton.icon(
                                  key: ValueKey('download-${apk.abi}'),
                                  onPressed: () => _download(context, apk.url),
                                  icon: const Icon(Icons.download_rounded),
                                  label: Column(
                                    mainAxisSize: MainAxisSize.min,
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        'Unduh ${apk.abi}',
                                        style: const TextStyle(
                                          fontWeight: FontWeight.w700,
                                        ),
                                      ),
                                      Text(
                                        apk.label,
                                        style: const TextStyle(fontSize: 11),
                                      ),
                                    ],
                                  ),
                                )
                              : OutlinedButton.icon(
                                  key: ValueKey('download-${apk.abi}'),
                                  onPressed: () => _download(context, apk.url),
                                  icon: const Icon(Icons.download_rounded),
                                  label: Column(
                                    mainAxisSize: MainAxisSize.min,
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        'Unduh ${apk.abi}',
                                        style: const TextStyle(
                                          fontWeight: FontWeight.w700,
                                        ),
                                      ),
                                      Text(
                                        apk.label,
                                        style: const TextStyle(fontSize: 11),
                                      ),
                                    ],
                                  ),
                                ),
                        );
                      }),
                      const SizedBox(height: 4),
                      TextButton.icon(
                        onPressed: () => _download(context, release.releaseUrl),
                        icon: const Icon(Icons.open_in_new_rounded, size: 16),
                        label: const Text('Buka halaman rilis'),
                      ),
                      const SizedBox(height: 8),
                      Text(
                        'Setelah APK selesai dipasang, buka kembali aplikasi '
                        'Absen Pegawai.',
                        textAlign: TextAlign.center,
                        style: theme.textTheme.bodySmall?.copyWith(
                          color: theme.colorScheme.onSurfaceVariant,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
