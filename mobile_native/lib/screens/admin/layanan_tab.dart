import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/format.dart';
import '../../core/theme.dart';
import '../../models/models.dart';
import '../../providers/data_providers.dart';
import '../../widgets/common.dart';

class LayananTab extends StatefulWidget {
  const LayananTab({super.key});

  @override
  State<LayananTab> createState() => _LayananTabState();
}

class _LayananTabState extends State<LayananTab> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => context.read<LayananProvider>().load());
  }

  @override
  Widget build(BuildContext context) {
    final lp = context.watch<LayananProvider>();

    return Scaffold(
      appBar: AppBar(title: const Text('Kelola Layanan & Harga')),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => _form(context, null),
        icon: const Icon(Icons.add),
        label: const Text('Layanan'),
      ),
      body: RefreshIndicator(
        onRefresh: lp.load,
        child: lp.loading && lp.layanans.isEmpty
            ? const LoadingView()
            : ListView(
                padding: const EdgeInsets.fromLTRB(16, 12, 16, 90),
                children: lp.layanans
                    .map((l) => Card(
                          color: Colors.white,
                          elevation: 0,
                          margin: const EdgeInsets.only(bottom: 10),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                          child: ListTile(
                            onTap: () => _form(context, l),
                            leading: CircleAvatar(
                              backgroundColor: l.aktif ? const Color(0xFFE8EEFB) : Colors.grey.shade200,
                              child: Icon(Icons.build, color: l.aktif ? AppColors.primary : Colors.grey),
                            ),
                            title: Text(l.nama,
                                style: TextStyle(
                                  fontWeight: FontWeight.w600,
                                  color: l.aktif ? null : Colors.grey,
                                )),
                            subtitle: Text('${rupiah(l.harga)} • ± ${l.estimasiMenit} menit'
                                '${l.aktif ? '' : ' • nonaktif'}'),
                            trailing: IconButton(
                              icon: const Icon(Icons.delete_outline, color: Colors.red),
                              onPressed: () async {
                                final ok = await konfirmasi(context, 'Hapus layanan?', l.nama, ya: 'Hapus');
                                if (!ok || !context.mounted) return;
                                final err = await context.read<LayananProvider>().hapus(l);
                                if (context.mounted) snack(context, err ?? 'Layanan dihapus.', error: err != null);
                              },
                            ),
                          ),
                        ))
                    .toList(),
              ),
      ),
    );
  }

  Future<void> _form(BuildContext context, Layanan? l) async {
    final nama = TextEditingController(text: l?.nama);
    final desk = TextEditingController(text: l?.deskripsi);
    final harga = TextEditingController(text: l?.harga.toString());
    final menit = TextEditingController(text: (l?.estimasiMenit ?? 30).toString());
    bool aktif = l?.aktif ?? true;

    final ok = await showDialog<bool>(
      context: context,
      builder: (c) => StatefulBuilder(
        builder: (c, setD) => AlertDialog(
          title: Text(l == null ? 'Tambah Layanan' : 'Edit Layanan'),
          content: SingleChildScrollView(
            child: Column(mainAxisSize: MainAxisSize.min, children: [
              TextField(controller: nama, decoration: inputDeco('Nama layanan')),
              const SizedBox(height: 10),
              TextField(controller: desk, maxLines: 2, decoration: inputDeco('Deskripsi')),
              const SizedBox(height: 10),
              TextField(controller: harga, keyboardType: TextInputType.number, decoration: inputDeco('Harga (Rp)')),
              const SizedBox(height: 10),
              TextField(
                  controller: menit, keyboardType: TextInputType.number, decoration: inputDeco('Estimasi (menit)')),
              SwitchListTile(
                contentPadding: EdgeInsets.zero,
                title: const Text('Aktif (tampil ke pelanggan)'),
                value: aktif,
                onChanged: (v) => setD(() => aktif = v),
              ),
            ]),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(c, false), child: const Text('Batal')),
            FilledButton(onPressed: () => Navigator.pop(c, true), child: const Text('Simpan')),
          ],
        ),
      ),
    );
    if (ok != true || !context.mounted) return;

    final err = await context.read<LayananProvider>().simpan(l, {
      'nama': nama.text.trim(),
      'deskripsi': desk.text.trim(),
      'harga': int.tryParse(harga.text.trim()) ?? 0,
      'estimasi_menit': int.tryParse(menit.text.trim()) ?? 30,
      'aktif': aktif,
    });
    if (context.mounted) snack(context, err ?? 'Layanan disimpan.', error: err != null);
  }
}
