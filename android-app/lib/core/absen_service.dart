import '../models/attendance.dart';
import '../models/dashboard_data.dart';
import '../models/geofence.dart';
import '../models/leave_request.dart';
import '../models/overtime_request.dart';
import '../models/recap.dart';
import 'api_client.dart';
import 'location_service.dart';

/// Lapisan akses data ke API Laravel.
class AbsenService {
  AbsenService(this._api);

  final ApiClient _api;

  ApiClient get client => _api;

  Future<({String token, dynamic user})> login({
    required String email,
    required String password,
    required String deviceName,
  }) async {
    final payload = await _api.post('/login', body: {
      'email': email,
      'password': password,
      'device_name': deviceName,
    });

    return (
      token: '${payload['token'] ?? ''}',
      user: payload['user'],
    );
  }

  Future<Map<String, dynamic>> me() => _api.get('/me');

  /// Informasi versi aplikasi terbaru (endpoint publik tanpa cek versi).
  Future<Map<String, dynamic>> appVersion() => _api.get('/app-version');

  Future<void> logout() => _api.post('/logout');

  Future<DashboardData> dashboard() async {
    final payload = await _api.get('/dashboard');
    return DashboardData.fromJson(payload);
  }

  Future<TodayAttendanceStatus> todayStatus() async {
    final payload = await _api.get('/attendance/today');
    return TodayAttendanceStatus.fromJson(payload);
  }

  Future<({List<Attendance> data, Map<String, dynamic> summary})> attendances(
    String? month,
  ) async {
    final payload = await _api.get(
      '/attendance',
      query: month == null ? null : {'month': month},
    );

    final raw = payload['data'];
    final list = raw is List
        ? raw
            .whereType<Map<String, dynamic>>()
            .map(Attendance.fromJson)
            .toList()
        : <Attendance>[];

    final summary = (payload['summary'] as Map<String, dynamic>?) ?? const {};

    return (data: list, summary: summary);
  }

  Future<Attendance> checkIn(String photoPath, DeviceLocation location) async {
    final payload = await _api.upload(
      '/attendance/check-in',
      fileField: 'photo',
      filePath: photoPath,
      fields: location.toRequestFields(),
    );

    return Attendance.fromJson(
      (payload['attendance'] as Map<String, dynamic>?) ?? const {},
    );
  }

  Future<Attendance> checkOut(
    String photoPath,
    DeviceLocation location, {
    String? note,
  }) async {
    final payload = await _api.upload(
      '/attendance/check-out',
      fileField: 'photo',
      filePath: photoPath,
      fields: {
        ...location.toRequestFields(),
        if (note != null && note.trim().isNotEmpty) 'note': note.trim(),
      },
    );

    return Attendance.fromJson(
      (payload['attendance'] as Map<String, dynamic>?) ?? const {},
    );
  }

  Future<Recap> recap(String? month) async {
    final payload = await _api.get(
      '/recap',
      query: month == null ? null : {'month': month},
    );

    return Recap.fromJson(payload);
  }

  Future<({List<OvertimeRequest> data, OvertimeRequest? active, GeoFence geofence})>
      overtimeList() async {
    final payload = await _api.get('/overtime');

    final raw = payload['data'];
    final list = raw is List
        ? raw
            .whereType<Map<String, dynamic>>()
            .map(OvertimeRequest.fromJson)
            .toList()
        : <OvertimeRequest>[];

    final active = payload['active_request'];

    return (
      data: list,
      active: active is Map<String, dynamic>
          ? OvertimeRequest.fromJson(active)
          : null,
      geofence: GeoFence.fromJson(payload['geofence'] as Map<String, dynamic>?),
    );
  }

  Future<OvertimeRequest> submitOvertime({
    required String requestedDate,
    required String reason,
  }) async {
    final payload = await _api.post('/overtime', body: {
      'requested_date': requestedDate,
      'reason': reason,
    });

    return OvertimeRequest.fromJson(
      (payload['data'] as Map<String, dynamic>?) ?? const {},
    );
  }

  Future<void> cancelOvertime(int id) => _api.delete('/overtime/$id');

  Future<OvertimeRequest> finishOvertime(
    int id,
    String photoPath,
    DeviceLocation location,
  ) async {
    final payload = await _api.upload(
      '/overtime/$id/finish',
      fileField: 'photo',
      filePath: photoPath,
      fields: location.toRequestFields(),
    );

    return OvertimeRequest.fromJson(
      (payload['data'] as Map<String, dynamic>?) ?? const {},
    );
  }

  Future<String> uploadProgressPhoto(
    int id,
    String photoPath,
    DeviceLocation location,
  ) async {
    final payload = await _api.upload(
      '/overtime/$id/progress-photo',
      fileField: 'progress_photo',
      filePath: photoPath,
      fields: location.toRequestFields(),
    );

    return '${payload['message'] ?? 'Foto tersimpan.'}';
  }

  Future<LeaveOverview> leaves() async {
    final payload = await _api.get('/leaves');

    return LeaveOverview.fromJson(payload);
  }

  Future<LeaveRequest> submitLeave({
    required String type,
    required String startDate,
    required String endDate,
    required String reason,
  }) async {
    final payload = await _api.post('/leaves', body: {
      'type': type,
      'start_date': startDate,
      'end_date': endDate,
      'reason': reason,
    });

    return LeaveRequest.fromJson(
      (payload['data'] as Map<String, dynamic>?) ?? const {},
    );
  }

  Future<void> cancelLeave(int id) => _api.delete('/leaves/$id');

  /// Daftarkan token FCM perangkat agar menerima notifikasi push.
  Future<void> registerDeviceToken({
    required String token,
    String? deviceName,
  }) async {
    await _api.post('/device-token', body: {
      'token': token,
      'platform': 'android',
      if (deviceName != null && deviceName.isNotEmpty) 'device_name': deviceName,
    });
  }

  /// Hapus token FCM perangkat (saat logout).
  Future<void> unregisterDeviceToken(String token) async {
    await _api.deleteWithBody('/device-token', body: {'token': token});
  }
}
