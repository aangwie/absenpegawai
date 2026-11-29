import 'package:material_ui/material_ui.dart';
import 'package:intl/date_symbol_data_local.dart';

import 'app.dart';
import 'core/app_state.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  // Nama hari/bulan berbahasa Indonesia untuk intl (DateFormat).
  await initializeDateFormatting('id_ID');

  final appState = AppState();

  // Siapkan notifikasi lokal (izin + zona waktu) sebelum layar pertama.
  await appState.notifications.init();

  // Muat token tersimpan sebelum layar pertama dirender agar pengguna tidak
  // melihat layar login sekilas.
  await appState.bootstrap();

  runApp(AbsenPegawaiApp(appState: appState));
}
