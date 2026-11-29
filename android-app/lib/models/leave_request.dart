/// Pengajuan ijin / sakit / cuti pegawai.
class LeaveRequest {
  const LeaveRequest({
    required this.id,
    required this.type,
    required this.typeLabel,
    required this.startDate,
    required this.endDate,
    required this.periodLabel,
    required this.reason,
    required this.status,
    required this.statusLabel,
    this.days = 1,
    this.adminNote,
    this.reviewerName,
    this.reviewedAt,
    this.createdLabel,
    this.canCancel = false,
  });

  factory LeaveRequest.fromJson(Map<String, dynamic> json) {
    return LeaveRequest(
      id: (json['id'] as num?)?.toInt() ?? 0,
      type: '${json['type'] ?? ''}',
      typeLabel: '${json['type_label'] ?? ''}',
      startDate: '${json['start_date'] ?? ''}',
      endDate: '${json['end_date'] ?? ''}',
      periodLabel: '${json['period_label'] ?? ''}',
      reason: '${json['reason'] ?? ''}',
      status: '${json['status'] ?? ''}',
      statusLabel: '${json['status_label'] ?? ''}',
      days: (json['days'] as num?)?.toInt() ?? 1,
      adminNote: json['admin_note'] as String?,
      reviewerName: json['reviewer_name'] as String?,
      reviewedAt: json['reviewed_at'] as String?,
      createdLabel: json['created_label'] as String?,
      canCancel: json['can_cancel'] == true,
    );
  }

  static const typeIzin = 'izin';
  static const typeSakit = 'sakit';
  static const typeCuti = 'cuti';

  final int id;
  final String type;
  final String typeLabel;
  final String startDate;
  final String endDate;
  final String periodLabel;
  final String reason;
  final String status;
  final String statusLabel;
  final int days;
  final String? adminNote;
  final String? reviewerName;
  final String? reviewedAt;
  final String? createdLabel;
  final bool canCancel;

  bool get isPending => status == 'pending';
  bool get isApproved => status == 'approved';
  bool get isRejected => status == 'rejected';
}

/// Data daftar ijin dari API (`GET /api/leaves`).
class LeaveOverview {
  const LeaveOverview({
    required this.items,
    required this.pendingCount,
    required this.approvedDays,
  });

  factory LeaveOverview.fromJson(Map<String, dynamic> json) {
    final raw = json['data'];

    return LeaveOverview(
      items: raw is List
          ? raw
              .whereType<Map<String, dynamic>>()
              .map(LeaveRequest.fromJson)
              .toList()
          : const [],
      pendingCount: (json['pending_count'] as num?)?.toInt() ?? 0,
      approvedDays: (json['approved_days'] as num?)?.toInt() ?? 0,
    );
  }

  final List<LeaveRequest> items;
  final int pendingCount;
  final int approvedDays;
}
