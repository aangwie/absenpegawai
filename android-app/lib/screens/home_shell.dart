import 'dart:async';

import 'package:material_ui/material_ui.dart';

import '../app.dart';
import '../widgets/medianet_logo.dart';
import 'dashboard_screen.dart';
import 'history_screen.dart';
import 'leave_screen.dart';
import 'overtime_screen.dart';
import 'profile_screen.dart';

/// Kerangka utama dengan navigasi bawah untuk pegawai yang sudah masuk.
class HomeShell extends StatefulWidget {
  const HomeShell({super.key});

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> with WidgetsBindingObserver {
  int _index = 0;

  static const _titles = ['Beranda', 'Riwayat', 'Lembur', 'Ijin', 'Profil'];

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    // Setiap aplikasi kembali aktif, segarkan pengingat absensi, pastikan token
    // push masih terdaftar, & cek apakah ada pengajuan yang sudah diproses admin.
    if (state == AppLifecycleState.resumed) {
      final appState = AppScope.of(context);

      unawaited(appState.registerDeviceToken());
      unawaited(appState.syncNotifications());
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final user = AppScope.of(context).user;

    final pages = [
      const DashboardScreen(),
      const HistoryScreen(),
      const OvertimeScreen(),
      const LeaveScreen(),
      const ProfileScreen(),
    ];

    return Scaffold(
      appBar: AppBar(
        toolbarHeight: 64,
        title: Row(
          children: [
            MedianetBrand(
              logoSize: 34,
              title: _titles[_index],
              subtitle: _index == 0 ? user?.name : 'Medianet',
            ),
          ],
        ),
        actions: [
          if (_index == 0)
            Padding(
              padding: const EdgeInsets.only(right: 12),
              child: CircleAvatar(
                radius: 18,
                backgroundColor: theme.colorScheme.primaryContainer,
                child: Text(
                  _initials(user?.name),
                  style: theme.textTheme.labelLarge?.copyWith(
                    fontWeight: FontWeight.w800,
                    color: theme.colorScheme.onPrimaryContainer,
                  ),
                ),
              ),
            ),
        ],
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1),
          child: Divider(height: 1, color: theme.colorScheme.outlineVariant),
        ),
      ),
      body: IndexedStack(index: _index, children: pages),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: (value) => setState(() => _index = value),
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.dashboard_outlined),
            selectedIcon: Icon(Icons.dashboard_rounded),
            label: 'Beranda',
          ),
          NavigationDestination(
            icon: Icon(Icons.history_outlined),
            selectedIcon: Icon(Icons.history_rounded),
            label: 'Riwayat',
          ),
          NavigationDestination(
            icon: Icon(Icons.more_time_outlined),
            selectedIcon: Icon(Icons.more_time_rounded),
            label: 'Lembur',
          ),
          NavigationDestination(
            icon: Icon(Icons.event_note_outlined),
            selectedIcon: Icon(Icons.event_note_rounded),
            label: 'Ijin',
          ),
          NavigationDestination(
            icon: Icon(Icons.person_outline_rounded),
            selectedIcon: Icon(Icons.person_rounded),
            label: 'Profil',
          ),
        ],
      ),
    );
  }

  String _initials(String? name) {
    if (name == null || name.trim().isEmpty) {
      return 'P';
    }

    return name
        .trim()
        .split(RegExp(r'\s+'))
        .take(2)
        .map((part) => part[0].toUpperCase())
        .join();
  }
}
