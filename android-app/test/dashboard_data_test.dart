import 'package:absen_client/models/dashboard_data.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  group('MonthRecapSummary', () {
    test('membaca rekap bulan termasuk jumlah ijin', () {
      final recap = MonthRecapSummary.fromJson({
        'month': '2026-11',
        'month_label': 'November 2026',
        'days': 18,
        'worked_minutes': 8640,
        'worked_label': '144 j',
        'overtime_minutes': 120,
        'overtime_label': '2 j',
        'leave_days': 4,
        'leave_pending': 1,
      });

      expect(recap.days, 18);
      expect(recap.leaveDays, 4);
      expect(recap.leavePending, 1);
    });

    test('jumlah ijin default 0 bila server belum mengirim field', () {
      final recap = MonthRecapSummary.fromJson({'month': '2026-11'});

      expect(recap.leaveDays, 0);
      expect(recap.leavePending, 0);
    });

    test('DashboardData memakai rekap bulan dari respons API', () {
      final data = DashboardData.fromJson({
        'today': '2026-11-30',
        'today_label': 'Minggu, 30 November 2026',
        'schedule': {'check_in_window': '06:00 – 09:00'},
        'month_recap': {
          'month': '2026-11',
          'month_label': 'November 2026',
          'leave_days': 2,
          'leave_pending': 0,
        },
      });

      expect(data.monthRecap.leaveDays, 2);
      expect(data.monthRecap.leavePending, 0);
      expect(data.lastSixDays, isEmpty);
    });
  });
}
