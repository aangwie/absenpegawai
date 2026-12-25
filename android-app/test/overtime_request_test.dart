import 'package:absen_client/core/format.dart';
import 'package:absen_client/models/overtime_request.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  OvertimeRequest request({
    String status = 'approved',
    String sessionState = OvertimeSession.running,
    double? approvedHours = 2,
    int sessionRemainingSeconds = 3600,
    int paidMinutes = 60,
    String? overtimeEndedAt,
  }) {
    return OvertimeRequest.fromJson({
      'id': 9,
      'requested_date': '2026-12-25',
      'requested_date_label': 'Jumat, 25 Desember 2026',
      'reason': 'Menyelesaikan laporan produksi',
      'status': status,
      'status_label': status == 'approved'
          ? 'Disetujui'
          : status == 'rejected'
              ? 'Ditolak'
              : 'Menunggu',
      'approved_hours': approvedHours,
      'approved_label': approvedHours == null ? '—' : '2 jam',
      'session_state': sessionState,
      'session_remaining_seconds': sessionRemainingSeconds,
      'paid_minutes': paidMinutes,
      'paid_label': durationLabel(paidMinutes),
      'overtime_ended_at': overtimeEndedAt,
      'progress_photos_count': 2,
    });
  }

  test('membaca field sesi lembur dari API', () {
    final item = request();

    expect(item.sessionState, OvertimeSession.running);
    expect(item.sessionRemainingSeconds, 3600);
    expect(item.paidMinutes, 60);
    expect(item.paidLabel, '1 jam');
    expect(item.approvedMinutes, 120);
    expect(item.hasApprovedHours, isTrue);
    expect(item.totalProgressPhotos, 2);
  });

  test('tombol akhiri dan foto proses hanya untuk sesi berjalan', () {
    expect(request().canFinish, isTrue);
    expect(request().canUploadProgressPhoto, isTrue);

    expect(request(sessionState: OvertimeSession.waiting).canFinish, isFalse);
    expect(
      request(sessionState: OvertimeSession.waiting).canUploadProgressPhoto,
      isFalse,
    );
    expect(request(sessionState: OvertimeSession.expired).canFinish, isFalse);
    expect(request(sessionState: OvertimeSession.ended).hasSessionFinished, isTrue);
    expect(
      request(
        status: 'pending',
        sessionState: OvertimeSession.inactive,
        approvedHours: null,
      ).hasApprovedHours,
      isFalse,
    );
  });

  test('countdownLabel memformat detik menjadi HH:MM:SS', () {
    expect(countdownLabel(0), '00:00:00');
    expect(countdownLabel(59), '00:00:59');
    expect(countdownLabel(3600), '01:00:00');
    expect(countdownLabel(3661), '01:01:01');
  });
}
