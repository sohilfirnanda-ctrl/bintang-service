import 'package:flutter/material.dart';

import '../server_store.dart';
import '../tema.dart';
import 'web_app_screen.dart';

/// Mengatur alamat laptop yang menjalankan server Bintang Service.
class PengaturanServerScreen extends StatefulWidget {
  final bool pertamaKali;
  const PengaturanServerScreen({super.key, this.pertamaKali = false});

  @override
  State<PengaturanServerScreen> createState() => _PengaturanServerScreenState();
}

class _PengaturanServerScreenState extends State<PengaturanServerScreen> {
  final _ctrl = TextEditingController(text: ServerStore.bawaan);
  String? _hasil;
  bool _berhasil = false;
  bool _proses = false;

  @override
  void initState() {
    super.initState();
    ServerStore.ambil().then((v) {
      if (v != null && v.isNotEmpty && mounted) setState(() => _ctrl.text = v);
    });
  }

  @override
  void dispose() {
    _ctrl.dispose();
    super.dispose();
  }

  Future<void> _tes() async {
    setState(() {
      _proses = true;
      _hasil = null;
    });
    final salah = await ServerStore.tesKoneksi(_ctrl.text);
    if (!mounted) return;
    setState(() {
      _proses = false;
      _berhasil = salah == null;
      _hasil = salah ?? 'Terhubung! Server Bintang Service aktif.';
    });
  }

  Future<void> _simpan() async {
    await ServerStore.simpan(_ctrl.text);
    final alamat = ServerStore.normalisasi(_ctrl.text);
    if (!mounted) return;
    Navigator.of(context).pushAndRemoveUntil(
      MaterialPageRoute<void>(builder: (_) => WebAppScreen(alamat: alamat)),
      (route) => false,
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        backgroundColor: warnaHitam,
        automaticallyImplyLeading: !widget.pertamaKali,
        title: const Text('Alamat Server'),
      ),
      body: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          Center(child: ClipOval(child: Image.asset('assets/logo.png', width: 96, height: 96))),
          const SizedBox(height: 20),
          const Text(
            'Aplikasi ini terhubung ke server Bintang Service yang berjalan di laptop.',
            style: TextStyle(fontSize: 16),
          ),
          const SizedBox(height: 18),
          TextField(
            controller: _ctrl,
            keyboardType: TextInputType.url,
            autocorrect: false,
            style: const TextStyle(fontSize: 18),
            decoration: InputDecoration(
              labelText: 'Alamat server',
              hintText: '192.168.1.5',
              filled: true,
              fillColor: warnaKartu,
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(14)),
            ),
          ),
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(color: warnaKartu, borderRadius: BorderRadius.circular(14)),
            child: const Text(
              '• HP asli: isi IP laptop yang tampil di jendela 2-JALANKAN-APLIKASI, '
              'contoh 192.168.1.5 (HP dan laptop harus satu WiFi)\n'
              '• Emulator Android: 10.0.2.2:8000',
              style: TextStyle(color: warnaPerak, height: 1.5),
            ),
          ),
          if (_hasil != null) ...[
            const SizedBox(height: 14),
            Row(children: [
              Icon(_berhasil ? Icons.check_circle : Icons.error, color: _berhasil ? Colors.greenAccent : warnaMerah),
              const SizedBox(width: 10),
              Expanded(child: Text(_hasil!)),
            ]),
          ],
          const SizedBox(height: 22),
          SizedBox(
            height: 52,
            child: OutlinedButton(
              onPressed: _proses ? null : _tes,
              style: OutlinedButton.styleFrom(shape: const StadiumBorder()),
              child: Text(_proses ? 'Mengetes…' : 'Tes Koneksi', style: const TextStyle(fontSize: 17)),
            ),
          ),
          const SizedBox(height: 12),
          SizedBox(
            height: 52,
            child: FilledButton(
              onPressed: _simpan,
              style: FilledButton.styleFrom(backgroundColor: warnaMerah, shape: const StadiumBorder()),
              child: const Text('Simpan & Buka Aplikasi', style: TextStyle(fontSize: 17)),
            ),
          ),
        ],
      ),
    );
  }
}
