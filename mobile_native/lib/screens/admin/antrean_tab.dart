import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/format.dart';
import '../../providers/data_providers.dart';
import '../../widgets/common.dart';
import '../booking_detail_screen.dart';

class AntreanTab extends StatefulWidget {
  const AntreanTab({super.key});

  @override
  State<AntreanTab> createState() => _AntreanTabState();
}

class _AntreanTabState extends State<AntreanTab> {
  String? _status = 'menunggu';
  bool _hariIni = false;

  static const _filters = <String?, String>{
    'menunggu': 'Menunggu',
    'dikerjakan': 'Dikerjakan',
    'selesai': 'Siap Diambil',
    'diambil': 'Diambil',
    'dibatalkan': 'Dibatalkan',
    null: 'Semua',
  };

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _muat());
  }

  Future<void> _muat() => context.read<AdminProvider>().loadBookings(
        status: _status,
        tanggal: _hariIni ? tanggalApi(DateTime.now()) : null,
      );

  @override
  Widget build(BuildContext context) {
    final ap = context.watch<AdminProvider>();
    final list = ap.bookings;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Antrean Servis'),
        actions: [
          Row(mainAxisSize: MainAxisSize.min, children: [
            const Text('Hari ini', style: TextStyle(color: Colors.white)),
            Switch(
              value: _hariIni,
              onChanged: (v) {
                setState(() => _hariIni = v);
                _muat();
              },
            ),
          ]),
        ],
      ),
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
                        selected: _status == e.key,
                        onSelected: (_) {
                          setState(() => _status = e.key);
                          _muat();
                        },
                      ),
                    ))
                .toList(),
          ),
        ),
        Expanded(
          child: RefreshIndicator(
            onRefresh: _muat,
            child: ap.loading && list.isEmpty
                ? const LoadingView()
                : ap.error != null
                    ? ErrorView(pesan: ap.error!, onRetry: _muat)
                    : list.isEmpty
                        ? ListView(children: const [
                            SizedBox(height: 80),
                            EmptyView(icon: Icons.inbox_outlined, teks: 'Tidak ada booking pada filter ini.'),
                          ])
                        : ListView.builder(
                            padding: const EdgeInsets.only(bottom: 16),
                            itemCount: list.length,
                            itemBuilder: (_, i) => BookingCard(
                              booking: list[i],
                              tampilkanPelanggan: true,
                              onTap: () async {
                                await Navigator.push(
                                  context,
                                  MaterialPageRoute(builder: (_) => BookingDetailScreen(bookingId: list[i].id)),
                                );
                                if (mounted) _muat();
                              },
                            ),
                          ),
          ),
        ),
      ]),
    );
  }
}
