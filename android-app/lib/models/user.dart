/// Ringkasan pengaturan gaji pegawai dari API.
class SalarySetting {
  const SalarySetting({
    required this.payMode,
    required this.modeLabel,
    required this.baseRate,
    required this.baseRateLabel,
    required this.workHoursPerDay,
    required this.overtimeRate,
    required this.overtimeThresholdHours,
  });

  factory SalarySetting.fromJson(Map<String, dynamic> json) {
    return SalarySetting(
      payMode: '${json['pay_mode'] ?? ''}',
      modeLabel: '${json['mode_label'] ?? ''}',
      baseRate: (json['base_rate'] as num?)?.toDouble() ?? 0,
      baseRateLabel: '${json['base_rate_label'] ?? ''}',
      workHoursPerDay: (json['work_hours_per_day'] as num?)?.toInt() ?? 8,
      overtimeRate: (json['overtime_rate'] as num?)?.toDouble() ?? 0,
      overtimeThresholdHours:
          (json['overtime_threshold_hours'] as num?)?.toDouble() ?? 9,
    );
  }

  final String payMode;
  final String modeLabel;
  final double baseRate;
  final String baseRateLabel;
  final int workHoursPerDay;
  final double overtimeRate;
  final double overtimeThresholdHours;
}

/// Profil pegawai yang sedang masuk.
class User {
  const User({
    required this.id,
    required this.name,
    required this.email,
    required this.role,
    this.employeeCode,
    this.phone,
    this.position,
    this.joinedAt,
    this.salarySetting,
  });

  factory User.fromJson(Map<String, dynamic> json) {
    final setting = json['salary_setting'];

    return User(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: '${json['name'] ?? ''}',
      email: '${json['email'] ?? ''}',
      role: '${json['role'] ?? ''}',
      employeeCode: json['employee_code'] as String?,
      phone: json['phone'] as String?,
      position: json['position'] as String?,
      joinedAt: json['joined_at'] as String?,
      salarySetting: setting is Map<String, dynamic>
          ? SalarySetting.fromJson(setting)
          : null,
    );
  }

  final int id;
  final String name;
  final String email;
  final String role;
  final String? employeeCode;
  final String? phone;
  final String? position;
  final String? joinedAt;
  final SalarySetting? salarySetting;

  Map<String, dynamic> toJson() => {
        'id': id,
        'name': name,
        'email': email,
        'role': role,
        'employee_code': employeeCode,
        'phone': phone,
        'position': position,
        'joined_at': joinedAt,
        'salary_setting': salarySetting == null
            ? null
            : {
                'pay_mode': salarySetting!.payMode,
                'mode_label': salarySetting!.modeLabel,
                'base_rate': salarySetting!.baseRate,
                'base_rate_label': salarySetting!.baseRateLabel,
                'work_hours_per_day': salarySetting!.workHoursPerDay,
                'overtime_rate': salarySetting!.overtimeRate,
                'overtime_threshold_hours':
                    salarySetting!.overtimeThresholdHours,
              },
      };
}
