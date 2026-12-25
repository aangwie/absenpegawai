import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:flutter_timezone/flutter_timezone.dart';
import 'package:timezone/data/latest_all.dart' as tz_data;
import 'package:timezone/timezone.dart' as tz;

/// Notifikasi lokal aplikasi:
///
/// 1. **Pengingat absen masuk** — setiap hari pada jam mulai absen masuk.
/// 2. **Pengingat absen pulang** — dua tahap setelah absen masuk:
///    - 30 menit sebelum jam kerja normal selesai (default 7,5 jam), dan
///    - saat jam kerja normal selesai (default 8 jam).
/// 3. **Status pengajuan** — saat pengajuan lembur/ijin disetujui atau ditolak
///    admin (terdeteksi ketika aplikasi menyegarkan data).
///
/// Catatan: selain notifikasi lokal ini, server juga mengirim push FCM dan
/// WhatsApp untuk pengingat absen pulang (lihat `AttendanceReminderService`).
/// Notifikasi lokal tetap berfungsi sebagai cadangan saat aplikasi ditutup.
class NotificationService {
  NotificationService({FlutterLocalNotificationsPlugin? plugin})
      : _plugin = plugin ?? FlutterLocalNotificationsPlugin();

  final FlutterLocalNotificationsPlugin _plugin;

  /// ID notifikasi terjadwal (stabil agar bisa dibatalkan/dijadwalkan ulang).
  static const int checkInReminderId = 1001;

  static const int checkOutReminderId = 1002;

  static const int checkOutTodayReminderId = 1003;

  /// Pengingat 30 menit sebelum jendela absen pulang terbuka.
  static const int checkOutWarningReminderId = 1004;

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

      await _createChannels();
      await _requestPermission();
    } catch (_) {
      // Notifikasi opsional: kegagalan inisialisasi tidak boleh menghalangi
      // aplikasi melakukan absensi.
      _initialized = false;
    }
  }

  /// Buat channel notifikasi lebih awal agar push FCM dari server (termasuk
  /// pengingat absen pulang) langsung tampil pada channel yang benar.
  Future<void> _createChannels() async {
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) {
      return;
    }

    try {
      final android = _plugin.resolvePlatformSpecificImplementation<
          AndroidFlutterLocalNotificationsPlugin>();

      await android?.createNotificationChannel(
        const AndroidNotificationChannel(
          _attendanceChannelId,
          _attendanceChannelName,
          description: _attendanceChannelDescription,
          importance: Importance.high,
        ),
      );
      await android?.createNotificationChannel(
        const AndroidNotificationChannel(
          _approvalChannelId,
          _approvalChannelName,
          description: _approvalChannelDescription,
          importance: Importance.high,
        ),
      );
    } catch (_) {
      // Channel gagal dibuat: plugin tetap membuatnya saat notifikasi tampil.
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

    // Pengingat sekali jalan: 30 menit sebelum & saat jam kerja selesai.
    await _plugin.cancel(id: checkOutTodayReminderId);
    await _plugin.cancel(id: checkOutWarningReminderId);

    if (checkedInAt != null) {
      final plans = checkoutReminderPlans(
        checkedInAt: checkedInAt,
        workHoursPerDay: workHoursPerDay,
        checkOutWindow: checkOutWindow,
      );

      for (final plan in plans) {
        await _scheduleOnce(
          id: plan.id,
          at: plan.at,
          title: plan.title,
          body: plan.body,
        );
      }
    }
  }

  /// Rencana pengingat absen pulang (7,5 jam & 8 jam setelah absen masuk).
  ///
  /// Dipisah sebagai fungsi murni agar mudah diuji tanpa platform plugin.
  static List<({int id, DateTime at, String title, String body})>
      checkoutReminderPlans({
    required DateTime checkedInAt,
    required int workHoursPerDay,
    required String checkOutWindow,
    DateTime? now,
  }) {
    final current = now ?? DateTime.now();
    final hours = workHoursPerDay.clamp(1, 24);
    final availableAt = checkedInAt.add(Duration(hours: hours));
    final warningAt = availableAt.subtract(const Duration(minutes: 30));
    final timeLabel = formatClock(availableAt);
    final plans = <({int id, DateTime at, String title, String body})>[];

    if (warningAt.isAfter(current)) {
      plans.add((
        id: checkOutWarningReminderId,
        at: warningAt,
        title: '30 menit lagi waktunya absen pulang',
        body: 'Jam kerja Anda berakhir pukul $timeLabel. '
            'Bersiaplah untuk absen pulang.',
      ));
    }

    if (availableAt.isAfter(current)) {
      plans.add((
        id: checkOutTodayReminderId,
        at: availableAt,
        title: 'Waktunya absen pulang',
        body: 'Jam kerja Anda sudah selesai pukul $timeLabel. '
            'Jangan lupa absen pulang (${checkOutWindow.trim()}).',
      ));
    }

    return plans;
  }

  /// Format jam perangkat menjadi `HH:mm`.
  static String formatClock(DateTime value) {
    final hour = value.hour.toString().padLeft(2, '0');
    final minute = value.minute.toString().padLeft(2, '0');

    return '$hour:$minute';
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
      checkOutWarningReminderId,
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

  /// Tampilkan notifikasi pengingat absensi (mis. push FCM saat aplikasi
  /// sedang aktif).
  Future<void> showAttendanceNotification({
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
        id: 3000 + (id.abs() % 1000),
        title: title,
        body: body,
        notificationDetails: _attendanceDetails,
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
