import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/format.dart';
import '../../core/theme.dart';
import '../../providers/data_providers.dart';
import '../../widgets/common.dart';
import '../booking_detail_screen.dart';

class DashboardTab extends StatefulWidget {
  final VoidCallback keAntrean;
  const DashboardTab({super.key, required this.keAntrean});

  @override
  State<DashboardTab> createState() => _DashboardTabState();
}

class _DashboardTabState extends State<DashboardTab> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => context.read<AdminProvider>().loadDashboard());
  }

  @override
  Widget build(BuildContext context) {
    final ap = context.watch<AdminProvider>();
    final d = ap.dashboard;

    return Scaffold(
      appBar: AppBar(
        title: const Row(children: [
          Icon(Icons.star_rounded, color: AppColors.accent),
          SizedBox(width: 6),
          Text('Dashboard Bengkel'),
        ]),
        actions: [IconButton(onPressed: ap.loadDashboard, icon: const Icon(Icons.refresh))],
      ),
      body: d == null
          ? (ap.error != null ? ErrorView(pesan: ap.error!, onRetry: ap.loadDashboard) : const LoadingView())
          : RefreshIndicator(
              onRefresh: ap.loadDashboard,
              child: ListView(padding: const EdgeInsets.all(16), children: [
                Text(tanggalPanjang(DateTime.now()), style: const TextStyle(color: Colors.black54)),
                const SizedBox(height: 12),
                Row(children: [
                  _stat('Booking hari ini', '${d.bookingHariIni}', Icons.event_note, AppColors.primary),
                  const SizedBox(width: 12),
                  _stat('Menunggu', '${d.menunggu}', Icons.hourglass_top, AppColors.status('menunggu')),
                ]),
                const SizedBox(height: 12),
                Row(children: [
                  _stat('Dikerjakan', '${d.dikerjakan}', Icons.build, AppColors.status('dikerjakan')),
                  const SizedBox(width: 12),
                  _stat('Selesai', '${d.selesai}', Icons.check_circle, AppColors.status('selesai')),
                ]),
                const SizedBox(height: 12),
                Card(
                  color: AppColors.primary,
                  elevation: 0,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
                  child: Padding(
                    padding: const EdgeInsets.all(18),
                    child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                      const Text('Pendapatan hari ini', style: TextStyle(color: Colors.white70)),
                      Text(rupiah(d.pendapatanHariIni),
                          style: const TextStyle(color: Colors.white, fontSize: 26, fontWeight: FontWeight.bold)),
                      const SizedBox(height: 10),
                      Text('Bulan ini: ${rupiah(d.pendapatanBulanIni)}  •  ${d.totalPelanggan} pelanggan',
                          style: const TextStyle(color: Colors.white70)),
                    ]),
                  ),
                ),
                const SizedBox(height: 20),
                Row(children: [
                  const Expanded(
                    child: Text('Antrean Hari Ini', style: TextStyle(fontSize: 17, fontWeight: FontWeight.bold)),
                  ),
                  TextButton(onPressed: widget.keAntrean, child: const Text('Semua antrean')),
                ]),
                if (ap.antreanHariIni.isEmpty)
                  const Padding(
                    padding: EdgeInsets.all(24),
                    child: EmptyView(icon: Icons.event_available, teks: 'Belum ada booking untuk hari ini.'),
                  )
                else
                  ...ap.antreanHariIni.map((b) => BookingCard(
                        booking: b,
                        tampilkanPelanggan: true,
                        onTap: () async {
                          await Navigator.push(
                              context, MaterialPageRoute(builder: (_) => BookingDetailScreen(bookingId: b.id)));
                          if (context.mounted) context.read<AdminProvider>().loadDashboard();
                        },
                      )),
              ]),
            ),
    );
  }

  Widget _stat(String label, String nilai, IconData icon, Color warna) => Expanded(
        child: Card(
          color: Colors.white,
          elevation: 0,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Row(children: [
              CircleAvatar(backgroundColor: warna.withAlpha(30), child: Icon(icon, color: warna)),
              const SizedBox(width: 10),
              Expanded(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text(nilai, style: const TextStyle(fontSize: 22, fontWeight: FontWeight.bold)),
                  Text(label, style: const TextStyle(fontSize: 12, color: Colors.black54)),
                ]),
              ),
            ]),
          ),
        ),
      );
}
