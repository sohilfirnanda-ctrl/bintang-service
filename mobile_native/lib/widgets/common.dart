import 'package:flutter/material.dart';

import '../core/format.dart';
import '../core/theme.dart';
import '../models/models.dart';

void snack(BuildContext context, String pesan, {bool error = false}) {
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(
      content: Text(pesan),
      backgroundColor: error ? Colors.red.shade700 : Colors.green.shade700,
      behavior: SnackBarBehavior.floating,
    ));
}

Future<bool> konfirmasi(BuildContext context, String judul, String isi, {String ya = 'Ya'}) async {
  final hasil = await showDialog<bool>(
    context: context,
    builder: (c) => AlertDialog(
      title: Text(judul),
      content: Text(isi),
      actions: [
        TextButton(onPressed: () => Navigator.pop(c, false), child: const Text('Batal')),
        FilledButton(onPressed: () => Navigator.pop(c, true), child: Text(ya)),
      ],
    ),
  );
  return hasil ?? false;
}

class LoadingView extends StatelessWidget {
  const LoadingView({super.key});

  @override
  Widget build(BuildContext context) => const Center(child: CircularProgressIndicator());
}

class ErrorView extends StatelessWidget {
  final String pesan;
  final VoidCallback onRetry;
  const ErrorView({super.key, required this.pesan, required this.onRetry});

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          Icon(Icons.wifi_off_rounded, size: 56, color: Colors.grey.shade500),
          const SizedBox(height: 12),
          Text(pesan, textAlign: TextAlign.center),
          const SizedBox(height: 12),
          OutlinedButton.icon(onPressed: onRetry, icon: const Icon(Icons.refresh), label: const Text('Coba lagi')),
        ]),
      ),
    );
  }
}

class EmptyView extends StatelessWidget {
  final IconData icon;
  final String teks;
  const EmptyView({super.key, required this.icon, required this.teks});

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          Icon(icon, size: 56, color: Colors.grey.shade400),
          const SizedBox(height: 12),
          Text(teks, textAlign: TextAlign.center, style: TextStyle(color: Colors.grey.shade600)),
        ]),
      ),
    );
  }
}

class StatusChip extends StatelessWidget {
  final String status;
  const StatusChip(this.status, {super.key});

  @override
  Widget build(BuildContext context) {
    final c = AppColors.status(status);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(color: c.withAlpha(30), borderRadius: BorderRadius.circular(20)),
      child: Text(
        AppColors.labelStatus(status),
        style: TextStyle(color: c, fontWeight: FontWeight.w600, fontSize: 12),
      ),
    );
  }
}

class BookingCard extends StatelessWidget {
  final Booking booking;
  final VoidCallback onTap;
  final bool tampilkanPelanggan;
  const BookingCard({super.key, required this.booking, required this.onTap, this.tampilkanPelanggan = false});

  @override
  Widget build(BuildContext context) {
    final b = booking;
    return Card(
      margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
      color: Colors.white,
      elevation: 0.5,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
      child: InkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Row(children: [
              Expanded(
                child: Text(b.kode, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15)),
              ),
              StatusChip(b.status),
            ]),
            const SizedBox(height: 8),
            if (tampilkanPelanggan && b.namaPelanggan.isNotEmpty)
              _baris(Icons.person_outline, b.namaPelanggan),
            _baris(Icons.two_wheeler, '${b.motor?.nama ?? '-'} • ${b.motor?.platNomor ?? ''}'),
            _baris(Icons.event, '${tanggalPanjang(b.tanggal)} • ${b.jam}'),
            _baris(Icons.build_outlined, b.layanans.map((l) => l.nama).join(', ')),
            const Divider(height: 18),
            Row(children: [
              const Text('Total', style: TextStyle(color: Colors.black54)),
              const Spacer(),
              Text(rupiah(b.totalBiaya),
                  style: const TextStyle(fontWeight: FontWeight.bold, color: AppColors.primary)),
            ]),
          ]),
        ),
      ),
    );
  }

  Widget _baris(IconData i, String t) => Padding(
        padding: const EdgeInsets.only(bottom: 4),
        child: Row(children: [
          Icon(i, size: 16, color: Colors.black45),
          const SizedBox(width: 8),
          Expanded(child: Text(t, maxLines: 2, overflow: TextOverflow.ellipsis)),
        ]),
      );
}
