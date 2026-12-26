/// Foto bukti proses lembur.
class OvertimeProgressPhoto {
  const OvertimeProgressPhoto({
    required this.id,
    this.url,
    this.takenAt,
    this.takenTime,
  });

  factory OvertimeProgressPhoto.fromJson(Map<String, dynamic> json) {
    return OvertimeProgressPhoto(
      id: (json['id'] as num?)?.toInt() ?? 0,
      url: json['url'] as String?,
      takenAt: json['taken_at'] as String?,
      takenTime: json['taken_time'] as String?,
    );
  }

  final int id;
  final String? url;
  final String? takenAt;
  final String? takenTime;
}

/// Status sesi lembur pada model OvertimeRequest Laravel.
class OvertimeSession {
  static const inactive = 'inactive';
  static const waiting = 'waiting';
  static const running = 'running';
  static const ended = 'ended';
  static const expired = 'expired';
}

/// Pengajuan / sesi lembur pegawai.
class OvertimeRequest {
  const OvertimeRequest({
    required this.id,
    required this.requestedDate,
    required this.requestedDateLabel,
    required this.reason,
    required this.status,
    required this.statusLabel,
    required this.sessionState,
    this.adminNote,
    this.approvedHours,
    this.approvedLabel = '—',
    this.sessionRemainingSeconds = 0,
    this.paidMinutes = 0,
    this.paidLabel = '0 mnt',
    this.overtimeEndedAt,
    this.overtimeEndedTime,
    this.overtimePhotoUrl,
    this.progressPhotos = const [],
    this.progressPhotosCount,
  });

  factory OvertimeRequest.fromJson(Map<String, dynamic> json) {
    final photos = json['progress_photos'];

    return OvertimeRequest(
      id: (json['id'] as num?)?.toInt() ?? 0,
      requestedDate: '${json['requested_date'] ?? ''}',
      requestedDateLabel: '${json['requested_date_label'] ?? ''}',
      reason: '${json['reason'] ?? ''}',
      status: '${json['status'] ?? ''}',
      statusLabel: '${json['status_label'] ?? ''}',
      sessionState: '${json['session_state'] ?? OvertimeSession.inactive}',
      adminNote: json['admin_note'] as String?,
      approvedHours: (json['approved_hours'] as num?)?.toDouble(),
      approvedLabel: '${json['approved_label'] ?? '—'}',
      sessionRemainingSeconds:
          (json['session_remaining_seconds'] as num?)?.toInt() ?? 0,
      paidMinutes: (json['paid_minutes'] as num?)?.toInt() ?? 0,
      paidLabel: '${json['paid_label'] ?? '0 mnt'}',
      overtimeEndedAt: json['overtime_ended_at'] as String?,
      overtimeEndedTime: json['overtime_ended_time'] as String?,
      overtimePhotoUrl: json['overtime_photo_url'] as String?,
      progressPhotos: photos is List
          ? photos
              .whereType<Map<String, dynamic>>()
              .map(OvertimeProgressPhoto.fromJson)
              .toList()
          : const [],
      progressPhotosCount: (json['progress_photos_count'] as num?)?.toInt(),
    );
  }

  final int id;
  final String requestedDate;
  final String requestedDateLabel;
  final String reason;
  final String status;
  final String statusLabel;
  final String sessionState;
  final String? adminNote;
  final double? approvedHours;
  final String approvedLabel;
  final int sessionRemainingSeconds;
  final int paidMinutes;
  final String paidLabel;
  final String? overtimeEndedAt;
  final String? overtimeEndedTime;
  final String? overtimePhotoUrl;
  final List<OvertimeProgressPhoto> progressPhotos;
  final int? progressPhotosCount;

  bool get isPending => status == 'pending';
  bool get isApproved => status == 'approved';
  bool get isRejected => status == 'rejected';
  bool get isRunning => sessionState == OvertimeSession.running;
  bool get isWaiting => sessionState == OvertimeSession.waiting;
  bool get isEnded => sessionState == OvertimeSession.ended;
  bool get isExpired => sessionState == OvertimeSession.expired;
  bool get isSessionActive => isRunning || isWaiting;

  /// Batas lembur yang disetujui admin dalam menit.
  int get approvedMinutes =>
      ((approvedHours ?? 0) * 60).round().clamp(0, 1 << 31);

  bool get hasApprovedHours => approvedMinutes > 0;

  /// Sesi sudah berakhir (diakhiri pegawai, habis waktu, atau absen pulang).
  bool get hasSessionFinished => isEnded || isExpired;

  /// Menit lembur yang masuk rekap: jam yang disetujui admin.
  int get recapMinutes => isApproved && hasApprovedHours ? approvedMinutes : 0;

  /// Jumlah foto proses yang tersimpan (field hitungan dari server atau daftar).
  int get totalProgressPhotos =>
      progressPhotosCount ?? progressPhotos.length;

  /// Sesi berjalan dan belum diakhiri, sehingga boleh ambil foto proses.
  bool get canUploadProgressPhoto => isRunning && overtimeEndedAt == null;

  bool get canFinish =>
      isApproved && isRunning && hasApprovedHours && overtimeEndedAt == null;
}
