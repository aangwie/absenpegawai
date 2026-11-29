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
  await NotificationService().showApprovalNotification(
    id: message.messageId.hashCode.abs() % 1000,
    title: notification.title ?? 'Absen Pegawai',
    body: notification.body ?? '',
  );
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

  StreamSubscription<String>? _registeredSubscription;

  final StreamController<String> _tokenController =
      StreamController<String>.broadcast();

  bool get isAvailable => _initialized;

  /// Inisialisasi Firebase & minta izin notifikasi.
  Future<bool> init() async {
    if (_initialized) {
      return true;
    }

    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) {
      return false;
    }

    try {
      await Firebase.initializeApp();
    } catch (_) {
      // google-services.json belum ada / konfigurasi tidak valid.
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
        _tokenController.add(token);
      });

      _initialized = true;

      return true;
    } catch (_) {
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
      return _latestToken;
    } catch (_) {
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
