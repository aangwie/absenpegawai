import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:flutter_timezone/flutter_timezone.dart';
import 'package:timezone/data/latest_all.dart' as tz_data;
import 'package:timezone/timezone.dart' as tz;

/// Notifikasi lokal aplikasi:
///
/// 1. **Pengingat absen masuk** — setiap hari pada jam mulai absen masuk.
/// 2. **Pengingat absen pulang** — sekali jalan setelah jam kerja normal hari
///    itu terpenuhi (dihitung dari waktu absen masuk + jam kerja per hari),
///    karena jendela pulang terbuka secara dinamis.
/// 3. **Status pengajuan** — saat pengajuan lembur/ijin disetujui atau ditolak
///    admin (terdeteksi ketika aplikasi menyegarkan data).
///
/// Catatan: notifikasi memakai mekanisme **lokal** (bukan push/FCM), sehingga
/// pengingat tetap muncul walau aplikasi ditutup, sedangkan notifikasi status
/// pengajuan muncul saat aplikasi dibuka/disegarkan.
class NotificationService {
  NotificationService({FlutterLocalNotificationsPlugin? plugin})
      : _plugin = plugin ?? FlutterLocalNotificationsPlugin();

  final FlutterLocalNotificationsPlugin _plugin;

  /// ID notifikasi terjadwal (stabil agar bisa dibatalkan/dijadwalkan ulang).
  static const int checkInReminderId = 1001;

  static const int checkOutReminderId = 1002;

  static const int checkOutTodayReminderId = 1003;

  /// ID untuk notifikasi status pengajuan (satu per pengajuan).
  static const int approvalIdBase = 2000;

  static const String _attendanceChannelId = 'attendance_reminder';
  static const String _attendanceChannelName = 'Pengingat Absensi';
  static const String _attendanceChannelDescription =
      'Pengingat waktu absen masuk dan absen pulang.';

  static const String _approvalChannelId = 'approval_status';
  static const String _approvalChannelName = 'Status Pengajuan';
  static const String _approvalChannelDescription =
      'Pemberitahuan ketika pengajuan lembur atau ijin diproses admin.';

  bool _initialized = false;

  bool get isInitialized => _initialized;

  /// Siapkan plugin, zona waktu, dan minta izin notifikasi.
  Future<void> init() async {
    if (_initialized) {
      return;
    }

    try {
      tz_data.initializeTimeZones();

      try {
        final info = await FlutterTimezone.getLocalTimezone();
        tz.setLocalLocation(tz.getLocation(info.identifier));
      } catch (_) {
        // Zona waktu perangkat tidak dikenali: pakai zona bawaan.
      }

      const settings = InitializationSettings(
        android: AndroidInitializationSettings('@mipmap/ic_launcher'),
      );

      await _plugin.initialize(settings: settings);

      _initialized = true;

      await _requestPermission();
    } catch (_) {
      // Notifikasi opsional: kegagalan inisialisasi tidak boleh menghalangi
      // aplikasi melakukan absensi.
      _initialized = false;
    }
  }

  /// Minta izin notifikasi (Android 13+). Mengembalikan status izin.
  Future<bool> _requestPermission() async {
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) {
      return true;
    }

    try {
      final android = _plugin.resolvePlatformSpecificImplementation<
          AndroidFlutterLocalNotificationsPlugin>();

      final granted = await android?.requestNotificationsPermission();

      return granted ?? true;
    } catch (_) {
      return false;
    }
  }

  /// Minta izin notifikasi secara eksplisit (dipakai dari layar Profil).
  Future<bool> requestPermission() async {
    await init();

    return _requestPermission();
  }

  /// Jadwalkan pengingat absen masuk & pulang.
  ///
  /// [checkInWindow] dan [checkOutWindow] berbentuk `"06:00 – 09:00"` seperti
  /// yang dikirim API. [checkedInAt] diisi bila pegawai sudah absen masuk dan
  /// belum absen pulang, sehingga pengingat "sudah bisa absen pulang" dapat
  /// dijadwalkan tepat waktu.
  Future<void> scheduleAttendanceReminders({
    required String checkInWindow,
    required String checkOutWindow,
    int workHoursPerDay = 8,
    DateTime? checkedInAt,
  }) async {
    await init();

    if (!_initialized) {
      return;
    }

    final checkInStart = parseWindowStart(checkInWindow);

    if (checkInStart != null) {
      await _scheduleDaily(
        id: checkInReminderId,
        time: checkInStart,
        title: 'Waktunya absen masuk',
        body: 'Jangan lupa absen masuk hari ini. '
            'Jam absen masuk ${checkInWindow.trim()}.',
      );
    }

    // Jendela absen pulang bersifat dinamis (absen masuk + jam kerja normal),
    // jadi tidak dijadwalkan harian pada jam tetap. Jangan mem-parse jam dari
    // [checkOutWindow] karena labelnya berbentuk
    // "setelah 8 jam kerja – 23:59"; angka pertama bukan jam mulai.
    await _plugin.cancel(id: checkOutReminderId);

    // Pengingat sekali jalan setelah jam kerja terpenuhi.
    await _plugin.cancel(id: checkOutTodayReminderId);

    if (checkedInAt != null) {
      final availableAt = checkedInAt.add(
        Duration(hours: workHoursPerDay.clamp(1, 24)),
      );

      if (availableAt.isAfter(DateTime.now())) {
        await _scheduleOnce(
          id: checkOutTodayReminderId,
          at: availableAt,
          title: 'Sudah bisa absen pulang',
          body: 'Jam kerja Anda sudah terpenuhi. Jangan lupa absen pulang '
              '(${checkOutWindow.trim()}).',
        );
      }
    }
  }

  /// Batalkan seluruh pengingat absensi (dipakai saat logout).
  Future<void> cancelAttendanceReminders() async {
    await init();

    if (!_initialized) {
      return;
    }

    for (final id in [
      checkInReminderId,
      checkOutReminderId,
      checkOutTodayReminderId,
    ]) {
      await _plugin.cancel(id: id);
    }
  }

  /// Tampilkan notifikasi status pengajuan (lembur/ijin).
  Future<void> showApprovalNotification({
    required int id,
    required String title,
    required String body,
  }) async {
    await init();

    if (!_initialized) {
      return;
    }

    try {
      await _plugin.show(
        id: approvalIdBase + id,
        title: title,
        body: body,
        notificationDetails: const NotificationDetails(
          android: AndroidNotificationDetails(
            _approvalChannelId,
            _approvalChannelName,
            channelDescription: _approvalChannelDescription,
            importance: Importance.high,
            priority: Priority.high,
          ),
        ),
      );
    } catch (_) {
      // Abaikan kegagalan menampilkan notifikasi.
    }
  }

  Future<void> _scheduleDaily({
    required int id,
    required ({int hour, int minute}) time,
    required String title,
    required String body,
  }) async {
    try {
      await _plugin.zonedSchedule(
        id: id,
        title: title,
        body: body,
        scheduledDate: _nextInstanceOf(time),
        notificationDetails: _attendanceDetails,
        androidScheduleMode: AndroidScheduleMode.inexactAllowWhileIdle,
        matchDateTimeComponents: DateTimeComponents.time,
        payload: 'attendance',
      );
    } catch (_) {
      // Abaikan: perangkat mungkin memblokir penjadwalan.
    }
  }

  Future<void> _scheduleOnce({
    required int id,
    required DateTime at,
    required String title,
    required String body,
  }) async {
    try {
      await _plugin.zonedSchedule(
        id: id,
        title: title,
        body: body,
        scheduledDate: tz.TZDateTime.from(at, tz.local),
        notificationDetails: _attendanceDetails,
        androidScheduleMode: AndroidScheduleMode.inexactAllowWhileIdle,
        payload: 'attendance',
      );
    } catch (_) {
      // Abaikan.
    }
  }

  NotificationDetails get _attendanceDetails => const NotificationDetails(
        android: AndroidNotificationDetails(
          _attendanceChannelId,
          _attendanceChannelName,
          channelDescription: _attendanceChannelDescription,
          importance: Importance.high,
          priority: Priority.high,
        ),
      );

  /// Waktu berikutnya untuk jam tertentu (hari ini bila belum lewat).
  tz.TZDateTime _nextInstanceOf(({int hour, int minute}) time) {
    final now = tz.TZDateTime.now(tz.local);
    var scheduled = tz.TZDateTime(
      tz.local,
      now.year,
      now.month,
      now.day,
      time.hour,
      time.minute,
    );

    if (!scheduled.isAfter(now)) {
      scheduled = scheduled.add(const Duration(days: 1));
    }

    return scheduled;
  }

  /// Ambil jam mulai dari label jendela absen, mis. `"06:00 – 09:00"` → 06:00.
  ///
  /// Mendukung tanda pisah en dash (–), em dash (—), dan hyphen (-).
  static ({int hour, int minute})? parseWindowStart(String window) {
    final match = RegExp(r'(\d{1,2}):(\d{2})').firstMatch(window);

    if (match == null) {
      return null;
    }

    final hour = int.tryParse(match.group(1) ?? '');
    final minute = int.tryParse(match.group(2) ?? '');

    if (hour == null || minute == null || hour > 23 || minute > 59) {
      return null;
    }

    return (hour: hour, minute: minute);
  }
}
