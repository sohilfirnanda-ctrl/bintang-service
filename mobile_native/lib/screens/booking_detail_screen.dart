import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/format.dart';
import '../core/theme.dart';
import '../models/models.dart';
import '../providers/auth_provider.dart';
import '../providers/data_providers.dart';
import '../widgets/common.dart';

/// Detail booking. Dipakai oleh pelanggan (bisa batal) dan admin (bisa ubah status).
class BookingDetailScreen extends StatefulWidget {
  final int bookingId;
  const BookingDetailScreen({super.key, required this.bookingId});

  @override
  State<BookingDetailScreen> createState() => _BookingDetailScreenState();
}

class _BookingDetailScreenState extends State<BookingDetailScreen> {
  Booking? _b;
  String? _error;
  bool _proses = false;

  static const _alur = ['menunggu', 'dikerjakan', 'selesai', 'diambil'];

  @override
  void initState() {
    super.initState();
    _muat();
  }

  Future<void> _muat() async {
    if (_error != null) setState(() => _error = null);
    try {
      final b = await context.read<BookingProvider>().detail(widget.bookingId);
      if (mounted) setState(() => _b = b);
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    }
  }

  Future<void> _batal() async {
    final ok = await konfirmasi(context, 'Batalkan booking?', 'Booking ${_b!.kode} akan dibatalkan.',
        ya: 'Batalkan');
    if (!ok || !mounted) return;
    setState(() => _proses = true);
    try {
      final b = await context.read<BookingProvider>().batal(_b!.id);
      if (!mounted) return;
      setState(() => _b = b);
      snack(context, 'Booking dibatalkan.');
    } catch (e) {
      if (mounted) snack(context, e.toString(), error: true);
    } finally {
      if (mounted) setState(() => _proses = false);
    }
  }

  Future<void> _ubahStatus(String status) async {
    final b = _b!;
    final catatan = TextEditingController(text: b.catatanMekanik);
    final biaya = TextEditingController(text: b.totalBiaya.toString());

    final ok = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        title: Text('Ubah ke "${AppColors.labelStatus(status)}"'),
        content: SingleChildScrollView(
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            TextField(
              controller: catatan,
              maxLines: 3,
              decoration: inputDeco('Catatan mekanik', hint: 'contoh: kampas rem tinggal 20%'),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: biaya,
              keyboardType: TextInputType.number,
              decoration: inputDeco('Total biaya (Rp)', hint: 'termasuk suku cadang'),
            ),
          ]),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(c, false), child: const Text('Batal')),
          FilledButton(onPressed: () => Navigator.pop(c, true), child: const Text('Simpan')),
        ],
      ),
    );
    if (ok != true || !mounted) return;

    setState(() => _proses = true);
    try {
      final baru = await context.read<AdminProvider>().ubahStatus(
            b.id,
            status,
            catatan: catatan.text.trim(),
            totalBiaya: int.tryParse(biaya.text.trim()),
          );
      if (!mounted) return;
      setState(() => _b = baru);
      snack(context, 'Status diperbarui: ${AppColors.labelStatus(status)}');
    } catch (e) {
      if (mounted) snack(context, e.toString(), error: true);
    } finally {
      if (mounted) setState(() => _proses = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isAdmin = context.watch<AuthProvider>().user?.isAdmin ?? false;
    final b = _b;

    return Scaffold(
      appBar: AppBar(title: Text(b?.kode ?? 'Detail Booking')),
      body: _error != null
          ? ErrorView(pesan: _error!, onRetry: _muat)
          : b == null
              ? const LoadingView()
              : RefreshIndicator(
                  onRefresh: _muat,
                  child: ListView(padding: const EdgeInsets.all(16), children: [
                    _kartu(Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                      Row(children: [
                        const Text('Status', style: TextStyle(color: Colors.black54)),
                        const Spacer(),
                        StatusChip(b.status),
                      ]),
                      const SizedBox(height: 16),
                      if (b.status != 'dibatalkan') _timeline(b.status),
                      if (b.status == 'selesai')
                        Container(
                          margin: const EdgeInsets.only(top: 12),
                          padding: const EdgeInsets.all(10),
                          decoration: BoxDecoration(
                              color: Colors.green.shade50, borderRadius: BorderRadius.circular(10)),
                          child: const Row(children: [
                            Icon(Icons.notifications_active, color: Colors.green),
                            SizedBox(width: 8),
                            Expanded(child: Text('Motor sudah selesai diservis dan siap diambil.')),
                          ]),
                        ),
                    ])),
                    if (isAdmin)
                      _kartu(Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                        _sub('Pelanggan'),
                        _info(Icons.person_outline, b.namaPelanggan),
                        _info(Icons.phone_outlined, b.hpPelanggan),
                      ])),
                    _kartu(Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                      _sub('Motor & Jadwal'),
                      _info(Icons.two_wheeler, '${b.motor?.nama ?? '-'} • ${b.motor?.platNomor ?? ''}'),
                      _info(Icons.event, '${tanggalPanjang(b.tanggal)}, jam ${b.jam}'),
                      if (b.kilometer != null) _info(Icons.speed, '${b.kilometer} km'),
                      if (b.keluhan.isNotEmpty) _info(Icons.report_problem_outlined, 'Keluhan: ${b.keluhan}'),
                    ])),
                    _kartu(Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                      _sub('Rincian Layanan'),
                      ...b.layanans.map((l) => Padding(
                            padding: const EdgeInsets.symmetric(vertical: 4),
                            child: Row(children: [
                              Expanded(child: Text(l.nama)),
                              Text(rupiah(l.harga)),
                            ]),
                          )),
                      const Divider(),
                      Row(children: [
                        const Expanded(child: Text('Total Biaya', style: TextStyle(fontWeight: FontWeight.bold))),
                        Text(rupiah(b.totalBiaya),
                            style: const TextStyle(
                                fontWeight: FontWeight.bold, fontSize: 18, color: AppColors.primary)),
                      ]),
                    ])),
                    if (b.catatanMekanik.isNotEmpty)
                      _kartu(Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                        _sub('Catatan Mekanik'),
                        Text(b.catatanMekanik),
                      ])),
                    const SizedBox(height: 8),
                    if (_proses) const LoadingView(),
                    if (!_proses && !isAdmin && b.status == 'menunggu')
                      OutlinedButton.icon(
                        style: OutlinedButton.styleFrom(foregroundColor: Colors.red),
                        onPressed: _batal,
                        icon: const Icon(Icons.cancel_outlined),
                        label: const Text('Batalkan Booking'),
                      ),
                    if (!_proses && isAdmin) ..._aksiAdmin(b),
                    const SizedBox(height: 24),
                  ]),
                ),
    );
  }

  List<Widget> _aksiAdmin(Booking b) {
    final berikut = <String, String>{
      'menunggu': 'dikerjakan',
      'dikerjakan': 'selesai',
      'selesai': 'diambil',
    }[b.status];
    return [
      if (berikut != null)
        SizedBox(
          height: 48,
          child: FilledButton.icon(
            onPressed: () => _ubahStatus(berikut),
            icon: const Icon(Icons.arrow_forward),
            label: Text('Tandai: ${AppColors.labelStatus(berikut)}'),
          ),
        ),
      const SizedBox(height: 8),
      if (b.status == 'menunggu')
        OutlinedButton.icon(
          style: OutlinedButton.styleFrom(foregroundColor: Colors.red),
          onPressed: () => _ubahStatus('dibatalkan'),
          icon: const Icon(Icons.cancel_outlined),
          label: const Text('Batalkan Booking'),
        ),
      if (b.status != 'menunggu' && b.status != 'dibatalkan')
        OutlinedButton.icon(
          onPressed: () => _ubahStatus(b.status),
          icon: const Icon(Icons.edit_note),
          label: const Text('Edit Catatan / Biaya'),
        ),
    ];
  }

  Widget _timeline(String status) {
    final idx = _alur.indexOf(status);
    const label = ['Menunggu', 'Dikerjakan', 'Selesai', 'Diambil'];
    return Row(
      children: List.generate(_alur.length * 2 - 1, (i) {
        if (i.isOdd) {
          final sudah = (i ~/ 2) < idx;
          return Expanded(
            child: Container(height: 3, color: sudah ? AppColors.primary : Colors.grey.shade300),
          );
        }
        final n = i ~/ 2;
        final sudah = n <= idx;
        return Column(mainAxisSize: MainAxisSize.min, children: [
          CircleAvatar(
            radius: 14,
            backgroundColor: sudah ? AppColors.primary : Colors.grey.shade300,
            child: Icon(sudah ? Icons.check : Icons.circle, size: 14, color: Colors.white),
          ),
          const SizedBox(height: 4),
          Text(label[n], style: TextStyle(fontSize: 11, color: sudah ? AppColors.primary : Colors.black45)),
        ]);
      }),
    );
  }

  Widget _kartu(Widget child) => Card(
        color: Colors.white,
        elevation: 0,
        margin: const EdgeInsets.only(bottom: 12),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
        child: Padding(padding: const EdgeInsets.all(16), child: child),
      );

  Widget _sub(String t) => Padding(
        padding: const EdgeInsets.only(bottom: 8),
        child: Text(t, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15)),
      );

  Widget _info(IconData i, String t) => Padding(
        padding: const EdgeInsets.only(bottom: 6),
        child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Icon(i, size: 18, color: Colors.black45),
          const SizedBox(width: 8),
          Expanded(child: Text(t)),
        ]),
      );
}
