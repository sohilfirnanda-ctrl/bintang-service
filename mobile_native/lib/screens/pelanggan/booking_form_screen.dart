import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/format.dart';
import '../../core/theme.dart';
import '../../models/models.dart';
import '../../providers/data_providers.dart';
import '../../widgets/common.dart';
import '../booking_detail_screen.dart';

class BookingFormScreen extends StatefulWidget {
  const BookingFormScreen({super.key});

  @override
  State<BookingFormScreen> createState() => _BookingFormScreenState();
}

class _BookingFormScreenState extends State<BookingFormScreen> {
  int? _motorId;
  final Set<int> _layananIds = {};
  DateTime _tanggal = DateTime.now();
  String? _jam;
  List<SlotJam> _slots = [];
  bool _muatSlot = false;
  bool _kirim = false;
  final _km = TextEditingController();
  final _keluhan = TextEditingController();

  @override
  void initState() {
    super.initState();
    final motors = context.read<MotorProvider>().motors;
    if (motors.isNotEmpty) _motorId = motors.first.id;
    if (context.read<LayananProvider>().layanans.isEmpty) {
      WidgetsBinding.instance.addPostFrameCallback((_) => context.read<LayananProvider>().load());
    }
    WidgetsBinding.instance.addPostFrameCallback((_) => _ambilSlot());
  }

  @override
  void dispose() {
    _km.dispose();
    _keluhan.dispose();
    super.dispose();
  }

  Future<void> _ambilSlot() async {
    setState(() {
      _muatSlot = true;
      _jam = null;
    });
    try {
      final s = await context.read<BookingProvider>().slot(_tanggal);
      if (!mounted) return;
      setState(() => _slots = s);
    } catch (e) {
      if (mounted) snack(context, e.toString(), error: true);
    } finally {
      if (mounted) setState(() => _muatSlot = false);
    }
  }

  bool _slotLewat(String jam) {
    final now = DateTime.now();
    final hariIni = _tanggal.year == now.year && _tanggal.month == now.month && _tanggal.day == now.day;
    if (!hariIni) return false;
    final h = int.tryParse(jam.split(':').first) ?? 0;
    return h <= now.hour;
  }

  Future<void> _pilihTanggal() async {
    final now = DateTime.now();
    final t = await showDatePicker(
      context: context,
      initialDate: _tanggal,
      firstDate: DateTime(now.year, now.month, now.day),
      lastDate: now.add(const Duration(days: 30)),
      helpText: 'Pilih tanggal servis',
    );
    if (t != null) {
      setState(() => _tanggal = t);
      _ambilSlot();
    }
  }

  Future<void> _simpan() async {
    String? cek;
    if (_motorId == null) {
      cek = 'Pilih motor terlebih dahulu.';
    } else if (_layananIds.isEmpty) {
      cek = 'Pilih minimal satu layanan.';
    } else if (_jam == null) {
      cek = 'Pilih jam kedatangan.';
    }
    if (cek != null) {
      snack(context, cek, error: true);
      return;
    }

    setState(() => _kirim = true);
    try {
      final b = await context.read<BookingProvider>().buat({
        'motor_id': _motorId,
        'tanggal': tanggalApi(_tanggal),
        'jam': _jam,
        'keluhan': _keluhan.text.trim(),
        if (_km.text.trim().isNotEmpty) 'kilometer': int.tryParse(_km.text.trim()),
        'layanan_ids': _layananIds.toList(),
      });
      if (!mounted) return;
      snack(context, 'Booking berhasil! Kode: ${b.kode}');
      Navigator.pushReplacement(context, MaterialPageRoute(builder: (_) => BookingDetailScreen(bookingId: b.id)));
    } catch (e) {
      if (mounted) snack(context, e.toString(), error: true);
    } finally {
      if (mounted) setState(() => _kirim = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final motors = context.watch<MotorProvider>().motors;
    final layanans = context.watch<LayananProvider>().layanans;
    final total = layanans.where((l) => _layananIds.contains(l.id)).fold<int>(0, (a, l) => a + l.harga);
    final estimasi =
        layanans.where((l) => _layananIds.contains(l.id)).fold<int>(0, (a, l) => a + l.estimasiMenit);

    return Scaffold(
      appBar: AppBar(title: const Text('Booking Servis')),
      body: ListView(padding: const EdgeInsets.all(16), children: [
        _judul('1. Pilih Motor'),
        ...motors.map((m) => _pilihan(
              terpilih: _motorId == m.id,
              onTap: () => setState(() => _motorId = m.id),
              icon: Icons.two_wheeler,
              judul: '${m.nama} (${m.tahun ?? '-'})',
              sub: '${m.platNomor} • ${m.kilometerTerakhir} km',
            )),

        _judul('2. Pilih Layanan'),
        ...layanans.map((l) {
          final pilih = _layananIds.contains(l.id);
          return _pilihan(
            terpilih: pilih,
            kotak: true,
            onTap: () => setState(() => pilih ? _layananIds.remove(l.id) : _layananIds.add(l.id)),
            icon: Icons.build_outlined,
            judul: l.nama,
            sub: l.deskripsi,
            trailing: rupiah(l.harga),
          );
        }),

        _judul('3. Jadwal Kedatangan'),
        Card(
          color: Colors.white,
          elevation: 0,
          child: ListTile(
            leading: const Icon(Icons.event, color: AppColors.primary),
            title: Text(tanggalPanjang(_tanggal)),
            subtitle: const Text('Ketuk untuk mengganti tanggal'),
            trailing: const Icon(Icons.edit_calendar),
            onTap: _pilihTanggal,
          ),
        ),
        const SizedBox(height: 8),
        if (_muatSlot)
          const Padding(padding: EdgeInsets.all(12), child: LoadingView())
        else
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: _slots.map((s) {
              final tersedia = s.sisa > 0 && !_slotLewat(s.jam);
              return ChoiceChip(
                label: Text(tersedia ? '${s.jam}  (sisa ${s.sisa})' : '${s.jam}  penuh'),
                selected: _jam == s.jam,
                onSelected: tersedia ? (_) => setState(() => _jam = s.jam) : null,
              );
            }).toList(),
          ),

        _judul('4. Info Tambahan (opsional)'),
        TextField(
          controller: _km,
          keyboardType: TextInputType.number,
          decoration: inputDeco('Kilometer saat ini', icon: Icons.speed, hint: 'contoh: 18500'),
        ),
        const SizedBox(height: 12),
        TextField(
          controller: _keluhan,
          maxLines: 3,
          decoration: inputDeco('Keluhan motor', icon: Icons.report_problem_outlined,
              hint: 'contoh: rem bunyi, tarikan berat, lampu mati'),
        ),
        const SizedBox(height: 100),
      ]),
      bottomSheet: Container(
        color: Colors.white,
        padding: const EdgeInsets.fromLTRB(16, 10, 16, 16),
        child: SafeArea(
          top: false,
          child: Row(children: [
            Expanded(
              child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text('Estimasi ${estimasi > 0 ? '± $estimasi menit' : '-'}',
                    style: const TextStyle(fontSize: 12, color: Colors.black54)),
                Text(rupiah(total),
                    style: const TextStyle(fontSize: 20, fontWeight: FontWeight.bold, color: AppColors.primary)),
              ]),
            ),
            SizedBox(
              height: 48,
              child: FilledButton(
                onPressed: _kirim ? null : _simpan,
                child: _kirim
                    ? const SizedBox(
                        width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                    : const Text('Buat Booking'),
              ),
            ),
          ]),
        ),
      ),
    );
  }

  Widget _judul(String t) => Padding(
        padding: const EdgeInsets.only(top: 16, bottom: 8),
        child: Text(t, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
      );

  Widget _pilihan({
    required bool terpilih,
    required VoidCallback onTap,
    required IconData icon,
    required String judul,
    required String sub,
    String? trailing,
    bool kotak = false,
  }) {
    final ikonPilih = kotak
        ? (terpilih ? Icons.check_box : Icons.check_box_outline_blank)
        : (terpilih ? Icons.radio_button_checked : Icons.radio_button_unchecked);
    return Card(
      color: terpilih ? const Color(0xFFE8EEFB) : Colors.white,
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: BorderSide(color: terpilih ? AppColors.primary : Colors.transparent),
      ),
      child: ListTile(
        onTap: onTap,
        leading: Icon(ikonPilih, color: terpilih ? AppColors.primary : Colors.black38),
        title: Text(judul, style: const TextStyle(fontWeight: FontWeight.w600)),
        subtitle: sub.isEmpty ? null : Text(sub, maxLines: 2, overflow: TextOverflow.ellipsis),
        trailing: trailing == null ? Icon(icon, color: Colors.black26) : Text(trailing),
      ),
    );
  }
}
