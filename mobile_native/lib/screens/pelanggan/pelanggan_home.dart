import 'package:flutter/material.dart';

import '../profil_tab.dart';
import 'beranda_tab.dart';
import 'motor_tab.dart';
import 'riwayat_tab.dart';

class PelangganHome extends StatefulWidget {
  const PelangganHome({super.key});

  @override
  State<PelangganHome> createState() => _PelangganHomeState();
}

class _PelangganHomeState extends State<PelangganHome> {
  int _tab = 0;

  @override
  Widget build(BuildContext context) {
    final tabs = [
      BerandaTab(keRiwayat: () => setState(() => _tab = 1), keMotor: () => setState(() => _tab = 2)),
      const RiwayatTab(),
      const MotorTab(),
      const ProfilTab(),
    ];

    return Scaffold(
      body: IndexedStack(index: _tab, children: tabs),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tab,
        onDestinationSelected: (i) => setState(() => _tab = i),
        destinations: const [
          NavigationDestination(icon: Icon(Icons.home_outlined), selectedIcon: Icon(Icons.home), label: 'Beranda'),
          NavigationDestination(icon: Icon(Icons.receipt_long_outlined), selectedIcon: Icon(Icons.receipt_long), label: 'Riwayat'),
          NavigationDestination(icon: Icon(Icons.two_wheeler_outlined), selectedIcon: Icon(Icons.two_wheeler), label: 'Motor'),
          NavigationDestination(icon: Icon(Icons.person_outline), selectedIcon: Icon(Icons.person), label: 'Profil'),
        ],
      ),
    );
  }
}
