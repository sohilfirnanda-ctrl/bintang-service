import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../providers/data_providers.dart';
import '../../widgets/common.dart';
import '../booking_detail_screen.dart';

class RiwayatTab extends StatefulWidget {
  const RiwayatTab({super.key});

  @override
  State<RiwayatTab> createState() => _RiwayatTabState();
}

class _RiwayatTabState extends State<RiwayatTab> {
  String _filter = 'semua';

  static const _filters = {
    'semua': 'Semua',
    'aktif': 'Aktif',
    'tuntas': 'Selesai',
    'dibatalkan': 'Dibatalkan',
  };

  @override
  Widget build(BuildContext context) {
    final bp = context.watch<BookingProvider>();
    final list = bp.bookings.where((b) {
      switch (_filter) {
        case 'aktif':
          return b.aktif;
        case 'tuntas':
          return b.status == 'diambil';
        case 'dibatalkan':
          return b.status == 'dibatalkan';
        default:
          return true;
      }
    }).toList();

    return Scaffold(
      appBar: AppBar(title: const Text('Riwayat Servis')),
      body: Column(children: [
        SizedBox(
          height: 56,
          child: ListView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
            children: _filters.entries
                .map((e) => Padding(
                      padding: const EdgeInsets.only(right: 8),
                      child: ChoiceChip(
                        label: Text(e.value),
                        selected: _filter == e.key,
                        onSelected: (_) => setState(() => _filter = e.key),
                      ),
                    ))
                .toList(),
          ),
        ),
        Expanded(
          child: RefreshIndicator(
            onRefresh: bp.load,
            child: bp.loading && bp.bookings.isEmpty
                ? const LoadingView()
                : bp.error != null && bp.bookings.isEmpty
                    ? ErrorView(pesan: bp.error!, onRetry: bp.load)
                    : list.isEmpty
                        ? ListView(children: const [
                            SizedBox(height: 80),
                            EmptyView(icon: Icons.receipt_long, teks: 'Belum ada riwayat servis.'),
                          ])
                        : ListView.builder(
                            padding: const EdgeInsets.only(bottom: 16),
                            itemCount: list.length,
                            itemBuilder: (_, i) => BookingCard(
                              booking: list[i],
                              onTap: () => Navigator.push(
                                context,
                                MaterialPageRoute(builder: (_) => BookingDetailScreen(bookingId: list[i].id)),
                              ),
                            ),
                          ),
          ),
        ),
      ]),
    );
  }
}
