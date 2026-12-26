import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/format.dart';
import '../../core/theme.dart';
import '../../providers/auth_provider.dart';
import '../../providers/data_providers.dart';
import '../../widgets/common.dart';
import '../booking_detail_screen.dart';
import 'booking_form_screen.dart';

/// Pengingat servis: setiap 60 hari.
const int intervalServisHari = 60;

class BerandaTab extends StatefulWidget {
  final VoidCallback keRiwayat;
  final VoidCallback keMotor;
  const BerandaTab({super.key, required this.keRiwayat, required this.keMotor});

  @override
  State<BerandaTab> createState() => _BerandaTabState();
}

class _BerandaTabState extends State<BerandaTab> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _muat());
  }

  Future<void> _muat() async {
    await Future.wait([
      context.read<BookingProvider>().load(),
      context.read<MotorProvider>().load(),
      context.read<LayananProvider>().load(),
    ]);
  }

  Future<void> _booking() async {
    final motor = context.read<MotorProvider>();
    if (motor.motors.isEmpty) {
      snack(context, 'Tambahkan data motor terlebih dahulu.', error: true);
      widget.keMotor();
      return;
    }
    await Navigator.push(context, MaterialPageRoute(builder: (_) => const BookingFormScreen()));
  }

  @override
  Widget build(BuildContext context) {
    final user = context.watch<AuthProvider>().user;
    final bp = context.watch<BookingProvider>();
    final mp = context.watch<MotorProvider>();
    final lp = context.watch<LayananProvider>();

    return Scaffold(
      body: RefreshIndicator(
        onRefresh: _muat,
        child: ListView(padding: EdgeInsets.zero, children: [
          // Header
          Container(
            padding: EdgeInsets.fromLTRB(20, MediaQuery.of(context).padding.top + 20, 20, 28),
            decoration: const BoxDecoration(
              color: AppColors.primary,
              borderRadius: BorderRadius.vertical(bottom: Radius.circular(24)),
            ),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Row(children: [
                const Icon(Icons.star_rounded, color: AppColors.accent),
                const SizedBox(width: 6),
                const Text('Bintang Service', style: TextStyle(color: Colors.white70)),
              ]),
              const SizedBox(height: 10),
              Text('Halo, ${user?.name.split(' ').first ?? ''} 👋',
                  style: const TextStyle(color: Colors.white, fontSize: 24, fontWeight: FontWeight.bold)),
              const SizedBox(height: 4),
              const Text('Motor sehat, perjalanan lancar.', style: TextStyle(color: Colors.white70)),
              const SizedBox(height: 18),
              SizedBox(
                width: double.infinity,
                height: 48,
                child: FilledButton.icon(
                  style: FilledButton.styleFrom(backgroundColor: AppColors.accent, foregroundColor: Colors.black87),
                  onPressed: _booking,
                  icon: const Icon(Icons.add_circle_outline),
                  label: const Text('Booking Servis Sekarang', style: TextStyle(fontWeight: FontWeight.bold)),
                ),
              ),
            ]),
          ),

          if (bp.error != null)
            Padding(
              padding: const EdgeInsets.all(16),
              child: ErrorView(pesan: bp.error!, onRetry: _muat),
            ),

          // Servis aktif
          _judul('Servis Aktif', aksi: bp.aktif.isEmpty ? null : 'Lihat semua', onAksi: widget.keRiwayat),
          if (bp.loading && bp.bookings.isEmpty)
            const Padding(padding: EdgeInsets.all(20), child: LoadingView())
          else if (bp.aktif.isEmpty)
            const Padding(
              padding: EdgeInsets.symmetric(horizontal: 16),
              child: Card(
                color: Colors.white,
                elevation: 0,
                child: ListTile(
                  leading: Icon(Icons.check_circle_outline, color: Colors.green),
                  title: Text('Tidak ada servis yang berjalan'),
                  subtitle: Text('Booking dulu supaya tidak perlu antre di bengkel.'),
                ),
              ),
            )
          else
            ...bp.aktif.map((b) => BookingCard(
                  booking: b,
                  onTap: () => Navigator.push(
                      context, MaterialPageRoute(builder: (_) => BookingDetailScreen(bookingId: b.id))),
                )),

          // Pengingat servis
          _judul('Pengingat Servis Berkala'),
          if (mp.motors.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16),
              child: Card(
                color: Colors.white,
                elevation: 0,
                child: ListTile(
                  leading: const Icon(Icons.two_wheeler),
                  title: const Text('Belum ada motor terdaftar'),
                  trailing: TextButton(onPressed: widget.keMotor, child: const Text('Tambah')),
                ),
              ),
            )
          else
            ...mp.motors.map((m) {
              final terakhir = bp.servisTerakhir(m.id);
              final hari = terakhir == null ? null : DateTime.now().difference(terakhir).inDays;
              final perlu = hari == null || hari >= intervalServisHari;
              return Padding(
                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
                child: Card(
                  color: Colors.white,
                  elevation: 0,
                  child: ListTile(
                    leading: CircleAvatar(
                      backgroundColor: perlu ? Colors.red.shade50 : Colors.green.shade50,
                      child: Icon(perlu ? Icons.warning_amber_rounded : Icons.verified,
                          color: perlu ? Colors.red : Colors.green),
                    ),
                    title: Text('${m.nama} • ${m.platNomor}'),
                    subtitle: Text(terakhir == null
                        ? 'Belum ada riwayat servis di Bintang Service'
                        : 'Servis terakhir ${tanggalPendek(terakhir)} ($hari hari lalu)'
                            '${perlu ? '\nSudah waktunya servis!' : '\nServis berikutnya ${intervalServisHari - hari} hari lagi'}'),
                    isThreeLine: terakhir != null,
                  ),
                ),
              );
            }),

          // Daftar harga
          _judul('Daftar Harga Jasa'),
          if (lp.loading && lp.layanans.isEmpty)
            const Padding(padding: EdgeInsets.all(20), child: LoadingView())
          else
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16),
              child: Card(
                color: Colors.white,
                elevation: 0,
                child: Column(
                  children: lp.layanans
                      .map((l) => ListTile(
                            dense: true,
                            leading: const Icon(Icons.build_circle_outlined, color: AppColors.primary),
                            title: Text(l.nama, style: const TextStyle(fontWeight: FontWeight.w600)),
                            subtitle: Text('± ${l.estimasiMenit} menit'),
                            trailing: Text(rupiah(l.harga), style: const TextStyle(fontWeight: FontWeight.bold)),
                          ))
                      .toList(),
                ),
              ),
            ),
          const SizedBox(height: 24),
        ]),
      ),
    );
  }

  Widget _judul(String t, {String? aksi, VoidCallback? onAksi}) => Padding(
        padding: const EdgeInsets.fromLTRB(20, 20, 12, 6),
        child: Row(children: [
          Expanded(child: Text(t, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.bold))),
          if (aksi != null) TextButton(onPressed: onAksi, child: Text(aksi)),
        ]),
      );
}
