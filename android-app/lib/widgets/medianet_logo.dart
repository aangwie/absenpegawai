import 'package:material_ui/material_ui.dart';

import '../core/app_theme.dart';

/// Logo Medianet: huruf **M** putih pada kotak merah gelap bergradien.
///
/// Bentuknya meniru ikon launcher aplikasi (lihat
/// `scripts/generate-android-icons.php`) agar tampilan konsisten.
class MedianetLogo extends StatelessWidget {
  const MedianetLogo({
    super.key,
    this.size = 72,
    this.radius,
    this.showShadow = true,
    this.gradient = AppTheme.crimsonGradient,
    this.bare = false,
  });

  /// Huruf M putih tanpa kotak latar — dipakai di atas latar merah gelap.
  const MedianetLogo.letter({super.key, this.size = 96})
      : radius = null,
        showShadow = false,
        gradient = AppTheme.crimsonGradient,
        bare = true;

  final double size;

  /// Radius sudut; bawaan 26% dari [size].
  final double? radius;

  final bool showShadow;
  final Gradient gradient;

  /// Bila true, hanya huruf M yang digambar (tanpa kotak latar).
  final bool bare;

  @override
  Widget build(BuildContext context) {
    final letter = Text(
      'M',
      style: TextStyle(
        color: Colors.white,
        fontSize: size * 0.56,
        fontWeight: FontWeight.w900,
        height: 1,
        letterSpacing: -size * 0.02,
      ),
    );

    if (bare) {
      return SizedBox(
        width: size,
        height: size,
        child: Center(child: letter),
      );
    }

    final corner = radius ?? size * 0.26;

    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        gradient: gradient,
        borderRadius: BorderRadius.circular(corner),
        boxShadow: showShadow
            ? [
                BoxShadow(
                  color: AppTheme.crimson.withValues(alpha: 0.35),
                  blurRadius: size * 0.22,
                  offset: Offset(0, size * 0.08),
                ),
              ]
            : null,
      ),
      alignment: Alignment.center,
      child: letter,
    );
  }
}

/// Logo + nama aplikasi dalam satu baris.
class MedianetBrand extends StatelessWidget {
  const MedianetBrand({
    super.key,
    this.logoSize = 34,
    this.title = 'Absen Pegawai',
    this.subtitle,
    this.onDark = false,
  });

  final double logoSize;
  final String title;
  final String? subtitle;
  final bool onDark;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Row(
      children: [
        MedianetLogo(size: logoSize, showShadow: false, radius: logoSize * 0.28),
        const SizedBox(width: 10),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                title,
                style: theme.textTheme.titleSmall?.copyWith(
                  fontWeight: FontWeight.w800,
                  letterSpacing: -0.2,
                  color: onDark ? Colors.white : null,
                ),
              ),
              if (subtitle != null)
                Text(
                  subtitle!,
                  style: theme.textTheme.labelSmall?.copyWith(
                    color: onDark
                        ? Colors.white.withValues(alpha: 0.85)
                        : theme.colorScheme.onSurfaceVariant,
                  ),
                ),
            ],
          ),
        ),
      ],
    );
  }
}
