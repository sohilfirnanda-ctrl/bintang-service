import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/theme.dart';
import '../../models/models.dart';
import '../../providers/data_providers.dart';
import '../../widgets/common.dart';

class MotorTab extends StatelessWidget {
  const MotorTab({super.key});

  @override
  Widget build(BuildContext context) {
    final mp = context.watch<MotorProvider>();

    return Scaffold(
      appBar: AppBar(title: const Text('Motor Saya')),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => formMotor(context, null),
        icon: const Icon(Icons.add),
        label: const Text('Tambah Motor'),
      ),
      body: RefreshIndicator(
        onRefresh: mp.load,
        child: mp.loading && mp.motors.isEmpty
            ? const LoadingView()
            : mp.motors.isEmpty
                ? ListView(children: const [
                    SizedBox(height: 80),
                    EmptyView(icon: Icons.two_wheeler, teks: 'Belum ada motor.\nTambahkan motor untuk mulai booking.'),
                  ])
                : ListView(
                    padding: const EdgeInsets.fromLTRB(16, 12, 16, 90),
                    children: mp.motors
                        .map((m) => Card(
                              color: Colors.white,
                              elevation: 0,
                              margin: const EdgeInsets.only(bottom: 10),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                              child: ListTile(
                                contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
                                leading: const CircleAvatar(
                                  backgroundColor: Color(0xFFE8EEFB),
                                  child: Icon(Icons.two_wheeler, color: AppColors.primary),
                                ),
                                title: Text(m.platNomor, style: const TextStyle(fontWeight: FontWeight.bold)),
                                subtitle: Text('${m.nama}${m.tahun != null ? ' (${m.tahun})' : ''}\n'
                                    '${m.kilometerTerakhir} km'),
                                isThreeLine: true,
                                trailing: PopupMenuButton<String>(
                                  onSelected: (v) async {
                                    if (v == 'edit') {
                                      formMotor(context, m);
                                    } else {
                                      final ok = await konfirmasi(
                                          context, 'Hapus motor?', '${m.platNomor} akan dihapus.',
                                          ya: 'Hapus');
                                      if (!ok || !context.mounted) return;
                                      final err = await context.read<MotorProvider>().hapus(m);
                                      if (context.mounted) {
                                        snack(context, err ?? 'Motor dihapus.', error: err != null);
                                      }
                                    }
                                  },
                                  itemBuilder: (_) => const [
                                    PopupMenuItem(value: 'edit', child: Text('Edit')),
                                    PopupMenuItem(value: 'hapus', child: Text('Hapus')),
                                  ],
                                ),
                              ),
                            ))
                        .toList(),
                  ),
      ),
    );
  }
}

Future<void> formMotor(BuildContext context, Motor? m) async {
  final form = GlobalKey<FormState>();
  final plat = TextEditingController(text: m?.platNomor);
  final merek = TextEditingController(text: m?.merek);
  final tipe = TextEditingController(text: m?.tipe);
  final tahun = TextEditingController(text: m?.tahun?.toString());
  final km = TextEditingController(text: m?.kilometerTerakhir.toString());

  await showModalBottomSheet(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
    builder: (c) {
      bool simpan = false;
      return StatefulBuilder(builder: (c, setS) {
        return Padding(
          padding: EdgeInsets.fromLTRB(20, 20, 20, MediaQuery.of(c).viewInsets.bottom + 20),
          child: Form(
            key: form,
            child: SingleChildScrollView(
              child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                Text(m == null ? 'Tambah Motor' : 'Edit Motor',
                    style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
                const SizedBox(height: 16),
                TextFormField(
                  controller: plat,
                  textCapitalization: TextCapitalization.characters,
                  decoration: inputDeco('Plat nomor', icon: Icons.pin, hint: 'BL 1234 AB'),
                  validator: (v) => (v == null || v.trim().isEmpty) ? 'Wajib diisi' : null,
                ),
                const SizedBox(height: 12),
                Row(children: [
                  Expanded(
                    child: TextFormField(
                      controller: merek,
                      decoration: inputDeco('Merek', hint: 'Honda'),
                      validator: (v) => (v == null || v.trim().isEmpty) ? 'Wajib' : null,
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: TextFormField(
                      controller: tipe,
                      decoration: inputDeco('Tipe', hint: 'Beat'),
                      validator: (v) => (v == null || v.trim().isEmpty) ? 'Wajib' : null,
                    ),
                  ),
                ]),
                const SizedBox(height: 12),
                Row(children: [
                  Expanded(
                    child: TextFormField(
                      controller: tahun,
                      keyboardType: TextInputType.number,
                      decoration: inputDeco('Tahun', hint: '2021'),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: TextFormField(
                      controller: km,
                      keyboardType: TextInputType.number,
                      decoration: inputDeco('Kilometer', hint: '15000'),
                    ),
                  ),
                ]),
                const SizedBox(height: 20),
                SizedBox(
                  height: 48,
                  child: FilledButton(
                    onPressed: simpan
                        ? null
                        : () async {
                            if (!form.currentState!.validate()) return;
                            setS(() => simpan = true);
                            final err = await context.read<MotorProvider>().simpan(m, {
                              'plat_nomor': plat.text.trim(),
                              'merek': merek.text.trim(),
                              'tipe': tipe.text.trim(),
                              'tahun': int.tryParse(tahun.text.trim()),
                              'kilometer_terakhir': int.tryParse(km.text.trim()) ?? 0,
                            });
                            if (!c.mounted) return;
                            setS(() => simpan = false);
                            if (err != null) {
                              snack(context, err, error: true);
                            } else {
                              Navigator.pop(c);
                              snack(context, 'Data motor disimpan.');
                            }
                          },
                    child: Text(simpan ? 'Menyimpan...' : 'Simpan'),
                  ),
                ),
              ]),
            ),
          ),
        );
      });
    },
  );
}
