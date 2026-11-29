import 'package:shared_preferences/shared_preferences.dart';

import 'notification_service.dart';

/// Satu pengajuan yang dipantau statusnya.
class ApprovalItem {
  const ApprovalItem({
    required this.id,
    required this.status,
    required this.title,
    required this.label,
    this.adminNote,
  });

  final int id;
  final String status;

  /// Judul pengajuan, mis. "Lembur 30 November 2026".
  final String title;

  /// Label tanggal/periode untuk isi notifikasi.
  final String label;

  final String? adminNote;
}

/// Memantau perubahan status pengajuan lembur/ijin.
///
/// Status terakhir disimpan di perangkat. Ketika aplikasi menyegarkan data dan
/// menemukan status berubah menjadi **disetujui** atau **ditolak**, notifikasi
/// lokal ditampilkan satu kali.
class ApprovalWatcher {
  ApprovalWatcher({required this.notifications});

  final NotificationService notifications;

  static const String _prefix = 'approval_seen';

  /// Sinkronkan status pengajuan untuk [kind] (`overtime` / `leave`).
  ///
  /// Mengembalikan jumlah notifikasi yang ditampilkan.
  Future<int> sync(String kind, List<ApprovalItem> items) async {
    if (items.isEmpty) {
      return 0;
    }

    final prefs = await SharedPreferences.getInstance();
    var notified = 0;

    for (final item in items) {
      final key = '$_prefix.$kind.${item.id}';
      final previous = prefs.getString(key);

      // Simpan status terbaru (juga saat pertama kali melihat pengajuan agar
      // data lama tidak memicu notifikasi).
      if (previous != item.status) {
        await prefs.setString(key, item.status);
      }

      if (previous == null || previous == item.status) {
        continue;
      }

      final body = _buildBody(kind, item);

      if (body == null) {
        continue;
      }

      await notifications.showApprovalNotification(
        id: kind == 'overtime' ? item.id : item.id + 50000,
        title: _buildTitle(kind, item),
        body: body,
      );

      notified++;
    }

    return notified;
  }

  String _buildTitle(String kind, ApprovalItem item) {
    final label = kind == 'overtime' ? 'Lembur' : 'Ijin';
    final status = item.status == 'approved' ? 'disetujui' : 'ditolak';

    return 'Pengajuan $label $status';
  }

  String? _buildBody(String kind, ApprovalItem item) {
    if (item.status != 'approved' && item.status != 'rejected') {
      return null;
    }

    final label = kind == 'overtime' ? 'lembur' : 'ijin';
    final status = item.status == 'approved' ? 'disetujui' : 'ditolak';

    final buffer = StringBuffer()
      ..write('Pengajuan $label ${item.label} telah $status admin.');

    if (item.adminNote != null && item.adminNote!.trim().isNotEmpty) {
      buffer.write(' Catatan: ${item.adminNote!.trim()}');
    }

    return buffer.toString();
  }

  /// Bersihkan seluruh status tersimpan (dipakai saat logout).
  Future<void> clear() async {
    final prefs = await SharedPreferences.getInstance();
    final keys = prefs.getKeys().where((key) => key.startsWith(_prefix)).toList();

    for (final key in keys) {
      await prefs.remove(key);
    }
  }
}
