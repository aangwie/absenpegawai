import 'package:intl/intl.dart';

/// Format angka menjadi Rupiah, mis. 200000 -> "Rp 200.000".
String rupiah(num? amount, {bool withDecimals = false}) {
  final value = amount?.toDouble() ?? 0;
  final format = NumberFormat.currency(
    locale: 'id_ID',
    symbol: 'Rp ',
    decimalDigits: withDecimals ? 2 : 0,
  );

  return format.format(value);
}

/// Ubah menit menjadi label durasi, mis. 510 -> "8 jam 30 mnt".
String durationLabel(num? minutes) {
  final total = (minutes ?? 0).round().clamp(0, 1 << 31);

  if (total == 0) {
    return '0 mnt';
  }

  final hours = total ~/ 60;
  final rest = total % 60;

  if (hours == 0) {
    return '$rest mnt';
  }

  return rest == 0 ? '$hours jam' : '$hours jam $rest mnt';
}

/// Label hitung mundur dari detik, mis. 3661 -> "01:01:01".
String countdownLabel(num? seconds) {
  final total = (seconds ?? 0).round().clamp(0, 1 << 31);
  final hours = total ~/ 3600;
  final minutes = (total % 3600) ~/ 60;
  final rest = total % 60;

  return '${hours.toString().padLeft(2, '0')}:'
      '${minutes.toString().padLeft(2, '0')}:'
      '${rest.toString().padLeft(2, '0')}';
}

/// Label waktu dari ISO-8601, mis. "2026-11-29T08:05:00+07:00" -> "08:05".
String timeLabel(String? iso) {
  if (iso == null || iso.isEmpty) {
    return '--:--';
  }

  final parsed = DateTime.tryParse(iso);
  if (parsed == null) {
    return '--:--';
  }

  return DateFormat('HH:mm').format(parsed.toLocal());
}
