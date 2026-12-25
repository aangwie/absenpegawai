import 'dart:async';

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';

import 'notification_service.dart';

/// Handler pesan FCM saat aplikasi **tertutup / di background**.
///
/// Harus berupa fungsi top-level dan tidak boleh memakai BuildContext.
@pragma('vm:entry-point')
Future<void> firebaseBackgroundHandler(RemoteMessage message) async {
  try {
    await Firebase.initializeApp();
  } catch (_) {
    // Firebase belum dikonfigurasi: abaikan.
  }

  final notification = message.notification;

  if (notification == null) {
    return;
  }

  // FCM sudah menampilkan notifikasi otomatis saat background; handler ini
  // menjadi cadangan agar isi pesan tetap muncul pada perangkat tertentu.
  final notifications = NotificationService();
  final id = message.messageId.hashCode.abs() % 1000;
  final title = notification.title ?? 'Absen Pegawai';
  final body = notification.body ?? '';

  if (message.data['type'] == 'attendance_reminder') {
    await notifications.showAttendanceNotification(
      id: id,
      title: title,
      body: body,
    );
  } else {
    await notifications.showApprovalNotification(
      id: id,
      title: title,
      body: body,
    );
  }
}

/// Layanan Firebase Cloud Messaging.
///
/// Mengaktifkan notifikasi **push** sehingga pegawai tetap menerima kabar
/// walau aplikasi ditutup. Bila `google-services.json` belum dipasang,
/// seluruh metode menjadi no-op dan aplikasi tetap berjalan normal.
class FcmService {
  FirebaseMessaging? _messaging;

  bool _initialized = false;

  String? _latestToken;

  String? _lastError;

  StreamSubscription<String>? _registeredSubscription;

  final StreamController<String> _tokenController =
      StreamController<String>.broadcast();

  bool get isAvailable => _initialized;

  /// Pesan kesalahan terakhir saat menyiapkan Firebase/token (untuk diagnosa).
  String? get lastError => _lastError;

  /// Token FCM yang sudah didapat (null bila belum).
  String? get currentToken => _latestToken;

  /// Inisialisasi Firebase & minta izin notifikasi.
  Future<bool> init() async {
    if (_initialized) {
      return true;
    }

    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) {
      _lastError = 'FCM hanya tersedia pada perangkat Android.';

      return false;
    }

    try {
      await Firebase.initializeApp();
    } catch (error) {
      // google-services.json belum ada / konfigurasi tidak valid.
      _lastError = 'Firebase gagal diinisialisasi: $error';

      return false;
    }

    try {
      _messaging ??= FirebaseMessaging.instance;

      await _messaging!.requestPermission(
        alert: true,
        badge: true,
        sound: true,
      );

      // FCM menampilkan notifikasi otomatis saat background; aktifkan agar
      // judul & isi dari server langsung tampil.
      await _messaging!.setForegroundNotificationPresentationOptions(
        alert: true,
        badge: true,
        sound: true,
      );

      // Satu langganan saja: token disimpan & diteruskan ke pendengar.
      _registeredSubscription ??=
          _messaging!.onRegistered.listen((token) {
        _latestToken = token;
        _lastError = null;
        _tokenController.add(token);
      });

      _initialized = true;
      _lastError = null;

      return true;
    } catch (error) {
      _lastError = 'Firebase Messaging gagal disiapkan: $error';

      return false;
    }
  }

  /// Ambil token FCM perangkat (null bila belum tersedia).
  ///
  /// Memakai API `register()` + `onRegistered` (menggantikan `getToken()`
  /// yang sudah deprecated pada firebase_messaging 17.x).
  Future<String?> token() async {
    if (!await init()) {
      return null;
    }

    if (_latestToken != null) {
      return _latestToken;
    }

    try {
      await _messaging!.register();

      // Tunggu token pertama dari stream (maks. 10 detik).
      return await _tokenController.stream
          .first
          .timeout(const Duration(seconds: 10));
    } on TimeoutException {
      _lastError = 'Token FCM tidak diterima dalam 10 detik. '
          'Pastikan Google Play Services aktif dan internet tersedia.';

      return _latestToken;
    } catch (error) {
      _lastError = 'Gagal mengambil token FCM: $error';

      return _latestToken;
    }
  }

  /// Dengarkan pembaruan token.
  Stream<String> get onTokenRefresh => _tokenController.stream;

  /// Pesan yang diterima saat aplikasi **aktif** (foreground).
  Stream<RemoteMessage> get onForegroundMessage =>
      FirebaseMessaging.onMessage;

  /// Dipanggil ketika pengguna mengetuk notifikasi dan aplikasi dibuka.
  Stream<RemoteMessage> get onMessageOpenedApp =>
      FirebaseMessaging.onMessageOpenedApp;

  /// Daftarkan handler background (panggil sekali setelah Firebase siap).
  Future<void> registerBackgroundHandler() async {
    if (!await init()) {
      return;
    }

    try {
      FirebaseMessaging.onBackgroundMessage(firebaseBackgroundHandler);
    } catch (_) {
      // Abaikan: handler sudah terdaftar atau platform tidak mendukung.
    }
  }
}
