import 'attendance.dart';

/// Baris rincian rekap harian.
class RecapRow {
  const RecapRow({
    required this.attendance,
    required this.isPaidDay,
    required this.normalMinutes,
    required this.normalLabel,
    required this.overtimeMinutes,
    required this.overtimeLabel,
    required this.basePay,
    required this.overtimePay,
    required this.totalPay,
    required this.totalPayLabel,
  });

  factory RecapRow.fromJson(Map<String, dynamic> json) {
    return RecapRow(
      attendance: Attendance.fromJson(
        (json['attendance'] as Map<String, dynamic>?) ?? const {},
      ),
      isPaidDay: json['is_paid_day'] == true,
      normalMinutes: (json['normal_minutes'] as num?)?.toInt() ?? 0,
      normalLabel: '${json['normal_label'] ?? '0 mnt'}',
      overtimeMinutes: (json['overtime_minutes'] as num?)?.toInt() ?? 0,
      overtimeLabel: '${json['overtime_label'] ?? '0 mnt'}',
      basePay: (json['base_pay'] as num?)?.toDouble() ?? 0,
      overtimePay: (json['overtime_pay'] as num?)?.toDouble() ?? 0,
      totalPay: (json['total_pay'] as num?)?.toDouble() ?? 0,
      totalPayLabel: '${json['total_pay_label'] ?? 'Rp 0'}',
    );
  }

  final Attendance attendance;
  final bool isPaidDay;
  final int normalMinutes;
  final String normalLabel;
  final int overtimeMinutes;
  final String overtimeLabel;
  final double basePay;
  final double overtimePay;
  final double totalPay;
  final String totalPayLabel;
}

/// Rekap kerja + upah satu bulan.
class Recap {
  const Recap({
    required this.month,
    required this.monthLabel,
    required this.settingModeLabel,
    required this.settingCalculationLabel,
    required this.totals,
    required this.rows,
  });

  factory Recap.fromJson(Map<String, dynamic> json) {
    final setting = (json['setting'] as Map<String, dynamic>?) ?? const {};
    final rows = json['rows'];

    return Recap(
      month: '${json['month'] ?? ''}',
      monthLabel: '${json['month_label'] ?? ''}',
      settingModeLabel: '${setting['mode_label'] ?? ''}',
      settingCalculationLabel: '${setting['calculation_label'] ?? ''}',
      totals: RecapTotals.fromJson(
        (json['totals'] as Map<String, dynamic>?) ?? const {},
      ),
      rows: rows is List
          ? rows
              .whereType<Map<String, dynamic>>()
              .map(RecapRow.fromJson)
              .toList()
          : const [],
    );
  }

  final String month;
  final String monthLabel;
  final String settingModeLabel;
  final String settingCalculationLabel;
  final RecapTotals totals;
  final List<RecapRow> rows;
}

/// Total keseluruhan pada rekap bulanan.
class RecapTotals {
  const RecapTotals({
    this.days = 0,
    this.attendanceRecords = 0,
    this.workedMinutes = 0,
    this.workedLabel = '0 mnt',
    this.normalMinutes = 0,
    this.normalLabel = '0 mnt',
    this.overtimeMinutes = 0,
    this.overtimeLabel = '0 mnt',
    this.basePay = 0,
    this.overtimePay = 0,
    this.totalPay = 0,
    this.basePayLabel = 'Rp 0',
    this.overtimePayLabel = 'Rp 0',
    this.totalPayLabel = 'Rp 0',
  });

  factory RecapTotals.fromJson(Map<String, dynamic> json) {
    return RecapTotals(
      days: (json['days'] as num?)?.toInt() ?? 0,
      attendanceRecords: (json['attendance_records'] as num?)?.toInt() ?? 0,
      workedMinutes: (json['worked_minutes'] as num?)?.toInt() ?? 0,
      workedLabel: '${json['worked_label'] ?? '0 mnt'}',
      normalMinutes: (json['normal_minutes'] as num?)?.toInt() ?? 0,
      normalLabel: '${json['normal_label'] ?? '0 mnt'}',
      overtimeMinutes: (json['overtime_minutes'] as num?)?.toInt() ?? 0,
      overtimeLabel: '${json['overtime_label'] ?? '0 mnt'}',
      basePay: (json['base_pay'] as num?)?.toDouble() ?? 0,
      overtimePay: (json['overtime_pay'] as num?)?.toDouble() ?? 0,
      totalPay: (json['total_pay'] as num?)?.toDouble() ?? 0,
      basePayLabel: '${json['base_pay_label'] ?? 'Rp 0'}',
      overtimePayLabel: '${json['overtime_pay_label'] ?? 'Rp 0'}',
      totalPayLabel: '${json['total_pay_label'] ?? 'Rp 0'}',
    );
  }

  final int days;
  final int attendanceRecords;
  final int workedMinutes;
  final String workedLabel;
  final int normalMinutes;
  final String normalLabel;
  final int overtimeMinutes;
  final String overtimeLabel;
  final double basePay;
  final double overtimePay;
  final double totalPay;
  final String basePayLabel;
  final String overtimePayLabel;
  final String totalPayLabel;
}
