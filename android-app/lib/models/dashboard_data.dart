import 'attendance.dart';
import 'geofence.dart';
import 'overtime_request.dart';

/// Ringkasan jendela absensi dari server.
class AttendanceScheduleInfo {
  const AttendanceScheduleInfo({
    required this.checkInWindow,
    required this.checkOutWindow,
    required this.canCheckIn,
    required this.canCheckOutWindow,
    required this.workHoursPerDay,
  });

  factory AttendanceScheduleInfo.fromJson(Map<String, dynamic>? json) {
    json ??= const {};

    return AttendanceScheduleInfo(
      checkInWindow: '${json['check_in_window'] ?? '- - -'}',
      checkOutWindow: '${json['check_out_window'] ?? '- - -'}',
      canCheckIn: json['can_check_in'] == true,
      canCheckOutWindow: json['can_check_out_window'] == true,
      workHoursPerDay: (json['work_hours_per_day'] as num?)?.toInt() ?? 8,
    );
  }

  final String checkInWindow;
  final String checkOutWindow;
  final bool canCheckIn;
  final bool canCheckOutWindow;
  final int workHoursPerDay;
}

/// Ringkasan satu hari pada grafik enam hari terakhir.
class DaySummary {
  const DaySummary({
    required this.date,
    required this.dateLabel,
    this.checkInTime,
    this.checkOutTime,
    this.workedMinutes = 0,
    this.workedLabel = '0 mnt',
    this.overtimeMinutes = 0,
    this.isSunday = false,
    this.hasApprovedOvertime = false,
    this.leaveLabel,
  });

  factory DaySummary.fromJson(Map<String, dynamic> json) {
    return DaySummary(
      date: '${json['date'] ?? ''}',
      dateLabel: '${json['date_label'] ?? ''}',
      checkInTime: json['check_in_time'] as String?,
      checkOutTime: json['check_out_time'] as String?,
      workedMinutes: (json['worked_minutes'] as num?)?.toInt() ?? 0,
      workedLabel: '${json['worked_label'] ?? '0 mnt'}',
      overtimeMinutes: (json['overtime_minutes'] as num?)?.toInt() ?? 0,
      isSunday: json['is_sunday'] == true,
      hasApprovedOvertime: json['has_approved_overtime'] == true,
      leaveLabel: json['leave_label'] as String?,
    );
  }

  final String date;
  final String dateLabel;
  final String? checkInTime;
  final String? checkOutTime;
  final int workedMinutes;
  final String workedLabel;
  final int overtimeMinutes;
  final bool isSunday;
  final bool hasApprovedOvertime;

  /// Label ijin/sakit/cuti bila hari ini tercatat ijin disetujui.
  final String? leaveLabel;

  bool get hasAttendance => checkInTime != null;
}

/// Rekap kehadiran bulan berjalan (tanpa nominal upah).
class MonthRecapSummary {
  const MonthRecapSummary({
    required this.month,
    required this.monthLabel,
    this.days = 0,
    this.workedMinutes = 0,
    this.workedLabel = '0 mnt',
    this.overtimeMinutes = 0,
    this.overtimeLabel = '0 mnt',
    this.leaveDays = 0,
    this.leavePending = 0,
  });

  factory MonthRecapSummary.fromJson(Map<String, dynamic>? json) {
    json ??= const {};

    return MonthRecapSummary(
      month: '${json['month'] ?? ''}',
      monthLabel: '${json['month_label'] ?? ''}',
      days: (json['days'] as num?)?.toInt() ?? 0,
      workedMinutes: (json['worked_minutes'] as num?)?.toInt() ?? 0,
      workedLabel: '${json['worked_label'] ?? '0 mnt'}',
      overtimeMinutes: (json['overtime_minutes'] as num?)?.toInt() ?? 0,
      overtimeLabel: '${json['overtime_label'] ?? '0 mnt'}',
      leaveDays: (json['leave_days'] as num?)?.toInt() ?? 0,
      leavePending: (json['leave_pending'] as num?)?.toInt() ?? 0,
    );
  }

  final String month;
  final String monthLabel;
  final int days;
  final int workedMinutes;
  final String workedLabel;
  final int overtimeMinutes;
  final String overtimeLabel;

  /// Hari ijin/sakit/cuti yang sudah disetujui pada bulan berjalan.
  final int leaveDays;

  /// Pengajuan ijin yang masih menunggu persetujuan admin.
  final int leavePending;
}

/// Data beranda aplikasi Android.
class DashboardData {
  const DashboardData({
    required this.today,
    required this.todayLabel,
    required this.schedule,
    required this.lastSixDays,
    required this.monthRecap,
    this.geofence = GeoFence.disabled,
    this.serverTime,
    this.todayAttendance,
    this.todayOvertimeRequest,
    this.sixDayWorkedMinutes = 0,
    this.sixDayWorkedLabel = '0 mnt',
    this.sixDayOvertimeMinutes = 0,
    this.sixDayOvertimeLabel = '0 mnt',
    this.pendingRequests = 0,
  });

  factory DashboardData.fromJson(Map<String, dynamic> json) {
    final attendance = json['today_attendance'];
    final overtime = json['today_overtime_request'];
    final days = json['last_six_days'];

    return DashboardData(
      today: '${json['today'] ?? ''}',
      todayLabel: '${json['today_label'] ?? ''}',
      serverTime: json['server_time'] as String?,
      schedule: AttendanceScheduleInfo.fromJson(
        json['schedule'] as Map<String, dynamic>?,
      ),
      geofence: GeoFence.fromJson(json['geofence'] as Map<String, dynamic>?),
      todayAttendance: attendance is Map<String, dynamic>
          ? Attendance.fromJson(attendance)
          : null,
      todayOvertimeRequest: overtime is Map<String, dynamic>
          ? OvertimeRequest.fromJson(overtime)
          : null,
      lastSixDays: days is List
          ? days
              .whereType<Map<String, dynamic>>()
              .map(DaySummary.fromJson)
              .toList()
          : const [],
      sixDayWorkedMinutes:
          (json['six_day_worked_minutes'] as num?)?.toInt() ?? 0,
      sixDayWorkedLabel: '${json['six_day_worked_label'] ?? '0 mnt'}',
      sixDayOvertimeMinutes:
          (json['six_day_overtime_minutes'] as num?)?.toInt() ?? 0,
      sixDayOvertimeLabel: '${json['six_day_overtime_label'] ?? '0 mnt'}',
      pendingRequests: (json['pending_requests'] as num?)?.toInt() ?? 0,
      monthRecap: MonthRecapSummary.fromJson(
        json['month_recap'] as Map<String, dynamic>?,
      ),
    );
  }

  final String today;
  final String todayLabel;
  final String? serverTime;
  final AttendanceScheduleInfo schedule;
  final GeoFence geofence;
  final Attendance? todayAttendance;
  final OvertimeRequest? todayOvertimeRequest;
  final List<DaySummary> lastSixDays;
  final int sixDayWorkedMinutes;
  final String sixDayWorkedLabel;
  final int sixDayOvertimeMinutes;
  final String sixDayOvertimeLabel;
  final int pendingRequests;
  final MonthRecapSummary monthRecap;

  bool get hasCheckedIn => todayAttendance?.checkInAt != null;
  bool get hasCheckedOut => todayAttendance?.checkOutAt != null;
}
