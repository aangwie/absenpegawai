/// Profil pegawai yang sedang masuk.
///
/// Catatan: data gaji (skema, gaji pokok, tarif lembur) **tidak** dikirim ke
/// aplikasi Android agar pegawai tidak dapat melihatnya.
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
  });

  factory User.fromJson(Map<String, dynamic> json) {
    return User(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: '${json['name'] ?? ''}',
      email: '${json['email'] ?? ''}',
      role: '${json['role'] ?? ''}',
      employeeCode: json['employee_code'] as String?,
      phone: json['phone'] as String?,
      position: json['position'] as String?,
      joinedAt: json['joined_at'] as String?,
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

  Map<String, dynamic> toJson() => {
        'id': id,
        'name': name,
        'email': email,
        'role': role,
        'employee_code': employeeCode,
        'phone': phone,
        'position': position,
        'joined_at': joinedAt,
      };
}
