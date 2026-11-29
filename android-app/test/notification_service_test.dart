import 'package:absen_client/core/approval_watcher.dart';
import 'package:absen_client/core/notification_service.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Layanan notifikasi tiruan: mencatat notifikasi tanpa menyentuh platform.
class _FakeNotifications extends NotificationService {
  final List<({String title, String body})> shown = [];

  @override
  Future<void> showApprovalNotification({
    required int id,
    required String title,
    required String body,
  }) async {
    shown.add((title: title, body: body));
  }
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  group('NotificationService.parseWindowStart', () {
    test('membaca jam mulai dari jendela absen (en dash)', () {
      final time = NotificationService.parseWindowStart('06:00 – 09:00');

      expect(time, isNotNull);
      expect(time!.hour, 6);
      expect(time.minute, 0);
    });

    test('mendukung hyphen dan em dash', () {
      expect(NotificationService.parseWindowStart('16:00 - 23:59')?.hour, 16);
      expect(NotificationService.parseWindowStart('16:30 — 23:59')?.hour, 16);
      expect(NotificationService.parseWindowStart('16:30 — 23:59')?.minute, 30);
    });

    test('mengembalikan null untuk format tidak valid', () {
      expect(NotificationService.parseWindowStart(''), isNull);
      expect(NotificationService.parseWindowStart('- - -'), isNull);
      expect(NotificationService.parseWindowStart('25:00 – 26:00'), isNull);
      expect(NotificationService.parseWindowStart('06:99 – 09:00'), isNull);
    });
  });

  group('ApprovalWatcher', () {
    setUp(() {
      SharedPreferences.setMockInitialValues({});
    });

    ApprovalItem overtime(String status, {String? note}) => ApprovalItem(
          id: 7,
          status: status,
          title: 'Lembur 30 November 2026',
          label: '30 November 2026',
          adminNote: note,
        );

    test('tidak mengirim notifikasi saat pertama kali melihat pengajuan', () async {
      final notifications = _FakeNotifications();
      final watcher = ApprovalWatcher(notifications: notifications);

      final notified = await watcher.sync('overtime', [overtime('pending')]);

      expect(notified, 0);
      expect(notifications.shown, isEmpty);
    });

    test('mengirim notifikasi ketika pengajuan lembur disetujui', () async {
      final notifications = _FakeNotifications();
      final watcher = ApprovalWatcher(notifications: notifications);

      await watcher.sync('overtime', [overtime('pending')]);
      final notified = await watcher.sync(
        'overtime',
        [overtime('approved', note: 'Disetujui, jangan lupa foto bukti')],
      );

      expect(notified, 1);
      expect(notifications.shown, hasLength(1));
      expect(notifications.shown.first.title, 'Pengajuan Lembur disetujui');
      expect(notifications.shown.first.body, contains('telah disetujui admin'));
      expect(notifications.shown.first.body, contains('Disetujui, jangan lupa foto bukti'));
    });

    test('mengirim notifikasi ketika pengajuan ijin ditolak', () async {
      final notifications = _FakeNotifications();
      final watcher = ApprovalWatcher(notifications: notifications);

      await watcher.sync('leave', [
        const ApprovalItem(
          id: 3,
          status: 'pending',
          title: 'Ijin',
          label: 'Ijin 1 – 2 Desember 2026',
        ),
      ]);

      final notified = await watcher.sync('leave', [
        const ApprovalItem(
          id: 3,
          status: 'rejected',
          title: 'Ijin',
          label: 'Ijin 1 – 2 Desember 2026',
        ),
      ]);

      expect(notified, 1);
      expect(notifications.shown.first.title, 'Pengajuan Ijin ditolak');
    });

    test('tidak mengirim notifikasi berulang untuk status yang sama', () async {
      final notifications = _FakeNotifications();
      final watcher = ApprovalWatcher(notifications: notifications);

      await watcher.sync('overtime', [overtime('pending')]);
      await watcher.sync('overtime', [overtime('approved')]);
      final notified = await watcher.sync('overtime', [overtime('approved')]);

      expect(notified, 0);
      expect(notifications.shown, hasLength(1));
    });

    test('clear menghapus status tersimpan sehingga terdeteksi ulang', () async {
      final notifications = _FakeNotifications();
      final watcher = ApprovalWatcher(notifications: notifications);

      await watcher.sync('overtime', [overtime('pending')]);
      await watcher.clear();
      final notified = await watcher.sync('overtime', [overtime('approved')]);

      // Status tersimpan hilang, jadi dianggap pengajuan baru (tanpa notifikasi).
      expect(notified, 0);
      expect(notifications.shown, isEmpty);
    });
  });
}
