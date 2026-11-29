/// Kegagalan pemanggilan API dengan pesan siap tampil ke pengguna.
class ApiException implements Exception {
  ApiException(this.message, {this.statusCode, this.errors = const {}});

  factory ApiException.fromPayload(
    Map<String, dynamic> payload,
    int statusCode,
  ) {
    final errors = <String, List<String>>{};

    final rawErrors = payload['errors'];
    if (rawErrors is Map) {
      rawErrors.forEach((key, value) {
        if (value is List) {
          errors['$key'] = value.map((item) => '$item').toList();
        } else if (value != null) {
          errors['$key'] = ['$value'];
        }
      });
    }

    final message = payload['message'];
    final fallback = errors.values.expand((list) => list).firstOrNull;

    return ApiException(
      message is String && message.trim().isNotEmpty
          ? message
          : (fallback ?? 'Terjadi kesalahan (HTTP $statusCode).'),
      statusCode: statusCode,
      errors: errors,
    );
  }

  final String message;
  final int? statusCode;
  final Map<String, List<String>> errors;

  /// Pesan validasi pertama dari sebuah field.
  String? errorFor(String field) => errors[field]?.firstOrNull;

  @override
  String toString() => message;
}
