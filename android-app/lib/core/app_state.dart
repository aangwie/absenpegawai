import 'dart:async';

import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';

import '../models/user.dart';
import 'absen_service.dart';
import 'api_client.dart';
import 'app_config.dart';
import 'approval_watcher.dart';
import 'fcm_service.dart';
import 'notification_service.dart';
import 'session_store.dart';

/// Status sesi aplikasi: memuat, belum masuk, atau sudah masuk.
enum AuthStatus { loading, unauthenticated, authenticated }

/// State global aplikasi (auth + service API + notifikasi).
class AppState extends ChangeNotifier {
  AppState({
    ApiClient? apiClient,
    SessionStore? sessionStore,
    NotificationService? notificationService,
  })  : _store = sessionStore ?? SessionStore(),
        _api = apiClient ?? ApiClient(baseUrl: AppConfig.defaultBaseUrl),
        notifications = notificationService ?? NotificationService() {
    watcher = ApprovalWatcher(notifications: notifications);
  }

  final SessionStore _store;
  ApiClient _api;

  late AbsenService _service = AbsenService(_api);

  /// Layanan notifikasi lokal (pengingat absen & status pengajuan).
  final NotificationService notifications;

  /// Layanan Firebase Cloud Messaging (notifikasi push).
  final FcmService fcm = FcmService();

  late final ApprovalWatcher watcher;

  StreamSubscription<String>? _tokenRefreshSubscription;
  StreamSubscription<RemoteMessage>? _foregroundSubscription;

  AuthStatus _status = AuthStatus.loading;
  AuthStatus get status => _status;

  User? _user;
  User? get user => _user;

  String _baseUrl = AppConfig.defaultBaseUrl;
  String get baseUrl => _baseUrl;

  AbsenService get service => _service;

  /// Muat sesi tersimpan saat aplikasi dibuka.
  Future<void> bootstrap() async {
    final savedBaseUrl = await _store.readBaseUrl();
    if (savedBaseUrl != null && savedBaseUrl.isNotEmpty) {
      _baseUrl = savedBaseUrl;
      _api = ApiClient(baseUrl: _baseUrl);
      _service = AbsenService(_api);
    }

    final token = await _store.readToken();
    final user = await _store.readUser();

    if (token == null || token.isEmpty || user == null) {
      _status = AuthStatus.unauthenticated;
      notifyListeners();
      return;
    }

    _api.token = token;
    _user = user;
    _status = AuthStatus.authenticated;
    notifyListeners();

    // Siapkan notifikasi lalu sinkronkan pengingat & status pengajuan.
    await notifications.init();
    await _initPushNotifications();
    unawaited(syncNotifications());

    // Segarkan profil di latar belakang; token kedaluwarsa -> keluar.
    try {
      final payload = await _service.me();
      final fresh = payload['user'];
      if (fresh is Map<String, dynamic>) {
        _user = User.fromJson(fresh);
        await _store.saveUser(_user!);
        notifyListeners();
      }
    } catch (_) {
      // Gagal jaringan tidak mengeluarkan pengguna; kesalahan 401 ditangani
      // saat pemanggilan layar berikutnya.
    }
  }

  Future<void> login({
    required String email,
    required String password,
  }) async {
    final result = await _service.login(
      email: email,
      password: password,
      deviceName: 'Android - ${defaultTargetPlatform.name}',
    );

    final rawUser = result.user;
    if (result.token.isEmpty || rawUser is! Map<String, dynamic>) {
      throw Exception('Respons login tidak lengkap.');
    }

    final user = User.fromJson(rawUser);

    _api.token = result.token;
    _user = user;
    _status = AuthStatus.authenticated;

    await _store.save(token: result.token, user: user);
    notifyListeners();

    await notifications.init();
    await _initPushNotifications();
    unawaited(syncNotifications());
  }

  /// Aktifkan FCM: daftarkan token perangkat & dengarkan pesan masuk.
  Future<void> _initPushNotifications() async {
    if (_status != AuthStatus.authenticated) {
      return;
    }

    await fcm.registerBackgroundHandler();

    final token = await fcm.token();

    if (token != null) {
      await _registerToken(token);
    }

    _tokenRefreshSubscription ??= fcm.onTokenRefresh.listen(_registerToken);

    _foregroundSubscription ??= fcm.onForegroundMessage.listen((message) {
      final notification = message.notification;

      if (notification == null) {
        return;
      }

      // Saat aplikasi aktif, Android tidak menampilkan notifikasi otomatis,
      // jadi tampilkan lewat notifikasi lokal.
      unawaited(
        notifications.showApprovalNotification(
          id: (message.messageId ?? '').hashCode.abs() % 1000,
          title: notification.title ?? 'Absen Pegawai',
          body: notification.body ?? '',
        ),
      );
    });
  }

  Future<void> _registerToken(String token) async {
    try {
      await _service.registerDeviceToken(
        token: token,
        deviceName: defaultTargetPlatform.name,
      );
    } catch (_) {
      // Abaikan: pendaftaran diulang saat aplikasi dibuka berikutnya.
    }
  }

  /// Sinkronkan pengingat absensi dan notifikasi status pengajuan.
  ///
  /// Dipanggil saat aplikasi dibuka, setelah login, dan ketika aplikasi kembali
  /// aktif. Kegagalan jaringan diabaikan agar tidak mengganggu pemakaian.
  Future<void> syncNotifications() async {
    if (_status != AuthStatus.authenticated) {
      return;
    }

    try {
      final dashboard = await _service.dashboard();
      final attendance = dashboard.todayAttendance;

      await notifications.scheduleAttendanceReminders(
        checkInWindow: dashboard.schedule.checkInWindow,
        checkOutWindow: dashboard.schedule.checkOutWindow,
        workHoursPerDay: dashboard.schedule.workHoursPerDay,
        checkedInAt: attendance != null && !attendance.isComplete
            ? DateTime.tryParse(attendance.checkInAt ?? '')?.toLocal()
            : null,
      );
    } catch (_) {
      // Abaikan: notifikasi tidak boleh menghalangi pemakaian aplikasi.
    }

    try {
      final overtime = await _service.overtimeList();

      await watcher.sync(
        'overtime',
        overtime.data
            .map(
              (item) => ApprovalItem(
                id: item.id,
                status: item.status,
                title: item.requestedDateLabel,
                label: item.requestedDateLabel,
                adminNote: item.adminNote,
              ),
            )
            .toList(),
      );
    } catch (_) {
      // Abaikan.
    }

    try {
      final leaves = await _service.leaves();

      await watcher.sync(
        'leave',
        leaves.items
            .map(
              (item) => ApprovalItem(
                id: item.id,
                status: item.status,
                title: item.typeLabel,
                label: '${item.typeLabel} ${item.periodLabel}',
                adminNote: item.adminNote,
              ),
            )
            .toList(),
      );
    } catch (_) {
      // Abaikan.
    }
  }

  Future<void> logout() async {
    // Lepaskan token perangkat agar tidak lagi menerima notifikasi push.
    try {
      final token = await fcm.token();

      if (token != null) {
        await _service.unregisterDeviceToken(token);
      }
    } catch (_) {
      // Abaikan kegagalan jaringan.
    }

    await _tokenRefreshSubscription?.cancel();
    await _foregroundSubscription?.cancel();
    _tokenRefreshSubscription = null;
    _foregroundSubscription = null;

    try {
      await _service.logout();
    } catch (_) {
      // Abaikan kegagalan jaringan: token lokal tetap dihapus.
    }

    _api.token = null;
    _user = null;
    _status = AuthStatus.unauthenticated;

    await notifications.cancelAttendanceReminders();
    await watcher.clear();

    await _store.clear();
    notifyListeners();
  }

  Future<void> updateBaseUrl(String baseUrl) async {
    await _applyBaseUrl(baseUrl);
    notifyListeners();
  }

  Future<void> _applyBaseUrl(String baseUrl) async {
    final normalized = _normalizeBaseUrl(baseUrl);

    if (normalized == _baseUrl) {
      return;
    }

    _baseUrl = normalized;
    _api = ApiClient(baseUrl: normalized)..token = _api.token;
    _service = AbsenService(_api);

    await _store.saveBaseUrl(normalized);
  }

  /// Pastikan URL berakhir tanpa garis miring dan memiliki segmen `/api`.
  String _normalizeBaseUrl(String input) {
    var value = input.trim();

    if (value.isEmpty) {
      value = AppConfig.defaultBaseUrl;
    }

    while (value.endsWith('/')) {
      value = value.substring(0, value.length - 1);
    }

    if (!value.endsWith('/api') && !value.contains('/api/')) {
      value = '$value/api';
    }

    return value;
  }
}
