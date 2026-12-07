import 'package:material_ui/material_ui.dart';

import '../app.dart';
import '../core/api_exception.dart';
import '../core/app_config.dart';
import '../core/app_theme.dart';
import '../widgets/common.dart';
import '../widgets/medianet_logo.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _formKey = GlobalKey<FormState>();
  final _emailController = TextEditingController();
  final _passwordController = TextEditingController();

  bool _obscure = true;
  bool _submitting = false;

  @override
  void dispose() {
    _emailController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) {
      return;
    }

    setState(() => _submitting = true);

    final state = AppScope.of(context);

    try {
      await state.login(
        email: _emailController.text.trim(),
        password: _passwordController.text,
      );

      if (!mounted) {
        return;
      }

      showMessage(context, 'Selamat datang, ${state.user?.name ?? 'Pegawai'}!');
    } on ApiException catch (error) {
      if (!mounted) {
        return;
      }

      showMessage(
        context,
        error.errorFor('email') ?? error.errorFor('password') ?? error.message,
        error: true,
      );
    } catch (_) {
      if (!mounted) {
        return;
      }

      showMessage(
        context,
        'Tidak dapat terhubung ke server. Periksa alamat API dan koneksi internet.',
        error: true,
      );
    } finally {
      if (mounted) {
        setState(() => _submitting = false);
      }
    }
  }

  /// Dialog tersembunyi untuk mengubah alamat server API.
  ///
  /// Hanya terbuka lewat long-press pada logo, sehingga pegawai biasa tidak
  /// melihat/mengubah alamat server. Berguna saat menguji ke server lokal.
  Future<void> _openServerDialog() async {
    final state = AppScope.of(context);
    final controller = TextEditingController(text: state.baseUrl);

    final saved = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Alamat Server API'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            TextField(
              controller: controller,
              keyboardType: TextInputType.url,
              decoration: const InputDecoration(
                labelText: 'Base URL',
                prefixIcon: Icon(Icons.dns_outlined),
              ),
            ),
            const SizedBox(height: 10),
            Text(
              'Bawaan: https://absensipegawai.medianetkom.net/api\n'
              'Emulator lokal: http://10.0.2.2:8000/api',
              style: Theme.of(context).textTheme.bodySmall?.copyWith(
                    color: Theme.of(context).colorScheme.onSurfaceVariant,
                  ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(context).pop(false),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () => Navigator.of(context).pop(true),
            child: const Text('Simpan'),
          ),
        ],
      ),
    );

    final value = controller.text.trim();
    controller.dispose();

    if (saved != true || !mounted) {
      return;
    }

    await state.updateBaseUrl(value);

    if (mounted) {
      showMessage(context, 'Alamat server diperbarui.');
    }
  }

  /// Buka halaman "lupa password" di browser.
  ///
  /// Halaman tersebut mengirim tautan pembuatan password baru ke **nomor
  /// WhatsApp** pegawai, sehingga tidak bisa dilakukan sepenuhnya di dalam
  /// aplikasi (butuh browser untuk membuka tautan dari WhatsApp).
  Future<void> _openForgotPassword() async {
    final state = AppScope.of(context);
    final url = AppConfig.forgotPasswordUrl(state.baseUrl);

    final proceed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Lupa Password?'),
        content: const Text(
          'Masukkan email akun Anda pada halaman berikut, lalu tautan untuk '
          'membuat password baru dikirim ke nomor WhatsApp yang terdaftar.\n\n'
          'Bila nomor WhatsApp Anda belum diisi, hubungi admin terlebih dahulu.',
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

    var opened = false;

    try {
      opened = await openExternalUrl(url);
    } catch (_) {
      opened = false;
    }

    if (!opened && mounted) {
      showMessage(
        context,
        'Tidak dapat membuka browser. Buka manual: $url',
        error: true,
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final bottomInset = MediaQuery.of(context).viewInsets.bottom;

    return Scaffold(
      body: DecoratedBox(
        decoration: BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.topCenter,
            end: Alignment.bottomCenter,
            colors: [
              AppTheme.emerald,
              AppTheme.emeraldDark,
              theme.scaffoldBackgroundColor,
            ],
            stops: const [0.0, 0.34, 0.34],
          ),
        ),
        child: SafeArea(
          child: Center(
            child: SingleChildScrollView(
              padding: EdgeInsets.fromLTRB(20, 20, 20, bottomInset + 24),
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 460),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Row(
                      children: [
                        // Long-press logo = akses tersembunyi pengembang untuk
                        // mengubah alamat server (tidak ditampilkan ke pegawai).
                        GestureDetector(
                          onLongPress: _openServerDialog,
                          child: const MedianetLogo(size: 52, radius: 15),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text(
                                'MEDIANET',
                                style: TextStyle(
                                  color: Colors.white,
                                  fontSize: 17,
                                  fontWeight: FontWeight.w900,
                                  letterSpacing: 2.4,
                                ),
                              ),
                              Text(
                                'Absensi Pegawai',
                                style: TextStyle(
                                  color: Colors.white.withValues(alpha: 0.88),
                                  fontSize: 12.5,
                                  fontWeight: FontWeight.w500,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 26),
                    Text(
                      'Selamat datang 👋',
                      style: theme.textTheme.headlineSmall?.copyWith(
                        color: Colors.white,
                        fontWeight: FontWeight.w800,
                        letterSpacing: -0.5,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      'Masuk untuk mencatat kehadiran harian Anda.',
                      style: theme.textTheme.bodySmall?.copyWith(
                        color: Colors.white.withValues(alpha: 0.85),
                      ),
                    ),
                    const SizedBox(height: 28),
                    Container(
                      padding: const EdgeInsets.fromLTRB(20, 22, 20, 22),
                      decoration: BoxDecoration(
                        color: theme.colorScheme.surface,
                        borderRadius: BorderRadius.circular(24),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withValues(alpha: 0.10),
                            blurRadius: 28,
                            offset: const Offset(0, 12),
                          ),
                        ],
                      ),
                      child: Form(
                        key: _formKey,
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            Text(
                              'Masuk Akun',
                              style: theme.textTheme.titleMedium?.copyWith(
                                fontWeight: FontWeight.w800,
                              ),
                            ),
                            const SizedBox(height: 18),
                            TextFormField(
                              controller: _emailController,
                              keyboardType: TextInputType.emailAddress,
                              autofillHints: const [AutofillHints.email],
                              textInputAction: TextInputAction.next,
                              decoration: const InputDecoration(
                                labelText: 'Email',
                                prefixIcon: Icon(Icons.mail_outline),
                              ),
                              validator: (value) {
                                final email = value?.trim() ?? '';
                                if (email.isEmpty) {
                                  return 'Email wajib diisi.';
                                }
                                if (!email.contains('@')) {
                                  return 'Format email tidak valid.';
                                }
                                return null;
                              },
                            ),
                            const SizedBox(height: 14),
                            TextFormField(
                              controller: _passwordController,
                              obscureText: _obscure,
                              autofillHints: const [AutofillHints.password],
                              textInputAction: TextInputAction.done,
                              onFieldSubmitted: (_) => _submit(),
                              decoration: InputDecoration(
                                labelText: 'Password',
                                prefixIcon: const Icon(Icons.lock_outline),
                                suffixIcon: IconButton(
                                  onPressed: () =>
                                      setState(() => _obscure = !_obscure),
                                  icon: Icon(
                                    _obscure
                                        ? Icons.visibility_outlined
                                        : Icons.visibility_off_outlined,
                                  ),
                                ),
                              ),
                              validator: (value) {
                                if (value == null || value.isEmpty) {
                                  return 'Password wajib diisi.';
                                }
                                return null;
                              },
                            ),
                            const SizedBox(height: 18),
                            FilledButton(
                              onPressed: _submitting ? null : _submit,
                              child: _submitting
                                  ? const SizedBox(
                                      width: 20,
                                      height: 20,
                                      child: CircularProgressIndicator(
                                        strokeWidth: 2,
                                        valueColor:
                                            AlwaysStoppedAnimation(Colors.white),
                                      ),
                                    )
                                  : const Row(
                                      mainAxisAlignment: MainAxisAlignment.center,
                                      children: [
                                        Icon(Icons.login_rounded, size: 19),
                                        SizedBox(width: 8),
                                        Text('Masuk'),
                                      ],
                                    ),
                            ),
                            const SizedBox(height: 6),
                            TextButton.icon(
                              onPressed:
                                  _submitting ? null : _openForgotPassword,
                              icon: const Icon(
                                Icons.chat_outlined,
                                size: 17,
                              ),
                              label: const Text('Lupa password?'),
                            ),
                            Text(
                              'Tautan pembuatan password baru dikirim ke nomor '
                              'WhatsApp Anda.',
                              textAlign: TextAlign.center,
                              style: theme.textTheme.labelSmall?.copyWith(
                                color: theme.colorScheme.onSurfaceVariant,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(height: 20),
                    Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(
                          Icons.shield_outlined,
                          size: 13,
                          color: Colors.white.withValues(alpha: 0.7),
                        ),
                        const SizedBox(width: 6),
                        Flexible(
                          child: Text(
                            'Khusus akun pegawai. Admin masuk lewat website.',
                            textAlign: TextAlign.center,
                            style: TextStyle(
                              fontSize: 11.5,
                              color: Colors.white.withValues(alpha: 0.7),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
