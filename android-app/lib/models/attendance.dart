import 'geo_point.dart';

/// Satu catatan absensi harian.
class Attendance {
  const Attendance({
    required this.id,
    required this.workDate,
    required this.workDateLabel,
    this.checkInAt,
    this.checkInTime,
    this.checkInPhotoUrl,
    this.checkInLocation,
    this.checkOutAt,
    this.checkOutTime,
    this.checkOutPhotoUrl,
    this.checkOutLocation,
    this.workedMinutes = 0,
    this.workedLabel = '0 mnt',
    this.note,
    this.isComplete = false,
    this.isSunday = false,
  });

  factory Attendance.fromJson(Map<String, dynamic> json) {
    final checkIn = json['check_in_location'];
    final checkOut = json['check_out_location'];

    return Attendance(
      id: (json['id'] as num?)?.toInt() ?? 0,
      workDate: '${json['work_date'] ?? ''}',
      workDateLabel: '${json['work_date_label'] ?? ''}',
      checkInAt: json['check_in_at'] as String?,
      checkInTime: json['check_in_time'] as String?,
      checkInPhotoUrl: json['check_in_photo_url'] as String?,
      checkInLocation: checkIn is Map<String, dynamic>
          ? GeoPoint.fromJson(checkIn)
          : null,
      checkOutAt: json['check_out_at'] as String?,
      checkOutTime: json['check_out_time'] as String?,
      checkOutPhotoUrl: json['check_out_photo_url'] as String?,
      checkOutLocation: checkOut is Map<String, dynamic>
          ? GeoPoint.fromJson(checkOut)
          : null,
      workedMinutes: (json['worked_minutes'] as num?)?.toInt() ?? 0,
      workedLabel: '${json['worked_label'] ?? '0 mnt'}',
      note: json['note'] as String?,
      isComplete: json['is_complete'] == true,
      isSunday: json['is_sunday'] == true,
    );
  }

  final int id;
  final String workDate;
  final String workDateLabel;
  final String? checkInAt;
  final String? checkInTime;
  final String? checkInPhotoUrl;
  final GeoPoint? checkInLocation;
  final String? checkOutAt;
  final String? checkOutTime;
  final String? checkOutPhotoUrl;
  final GeoPoint? checkOutLocation;
  final int workedMinutes;
  final String workedLabel;
  final String? note;
  final bool isComplete;
  final bool isSunday;
}

/// Status absensi hari ini dari endpoint `/attendance/today`.
class TodayAttendanceStatus {
  const TodayAttendanceStatus({
    required this.today,
    required this.todayLabel,
    required this.isSunday,
    required this.hasApprovedOvertime,
    required this.canCheckIn,
    required this.canCheckOut,
    this.attendance,
    this.serverTime,
    this.checkInWindow = '- - -',
    this.checkOutWindow = '- - -',
    this.checkOutAvailableAt,
    this.checkOutRemainingMinutes = 0,
    this.checkOutRemainingLabel,
  });

  factory TodayAttendanceStatus.fromJson(Map<String, dynamic> json) {
    final attendance = json['attendance'];
    final schedule = (json['schedule'] as Map<String, dynamic>?) ?? const {};

    return TodayAttendanceStatus(
      today: '${json['today'] ?? ''}',
      todayLabel: '${json['today_label'] ?? ''}',
      serverTime: json['server_time'] as String?,
      isSunday: json['is_sunday'] == true,
      hasApprovedOvertime: json['has_approved_overtime'] == true,
      attendance: attendance is Map<String, dynamic>
          ? Attendance.fromJson(attendance)
          : null,
      checkInWindow: '${schedule['check_in_window'] ?? '- - -'}',
      checkOutWindow: '${schedule['check_out_window'] ?? '- - -'}',
      canCheckIn: json['can_check_in'] == true,
      canCheckOut: json['can_check_out'] == true,
      checkOutAvailableAt: json['check_out_available_at'] as String?,
      checkOutRemainingMinutes:
          (json['check_out_remaining_minutes'] as num?)?.toInt() ?? 0,
      checkOutRemainingLabel: json['check_out_remaining_label'] as String?,
    );
  }

  final String today;
  final String todayLabel;
  final String? serverTime;
  final bool isSunday;
  final bool hasApprovedOvertime;
  final Attendance? attendance;
  final String checkInWindow;
  final String checkOutWindow;
  final bool canCheckIn;
  final bool canCheckOut;
  final String? checkOutAvailableAt;
  final int checkOutRemainingMinutes;
  final String? checkOutRemainingLabel;

  bool get hasCheckedIn => attendance?.checkInAt != null;
  bool get hasCheckedOut => attendance?.checkOutAt != null;
}
