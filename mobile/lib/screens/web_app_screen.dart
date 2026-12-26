import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:webview_flutter/webview_flutter.dart';
import 'package:webview_flutter_android/webview_flutter_android.dart';

import '../tema.dart';
import 'pengaturan_server_screen.dart';

/// Menampilkan aplikasi Bintang Service dari server Laravel di dalam WebView.
/// Alur pelanggan dan admin sama dengan versi laptop. Cetak nota diganti kirim
/// nota lewat WhatsApp; cetak/unduh laporan hanya di browser laptop.
class WebAppScreen extends StatefulWidget {
  final String alamat;
  const WebAppScreen({super.key, required this.alamat});

  @override
  State<WebAppScreen> createState() => _WebAppScreenState();
}

class _WebAppScreenState extends State<WebAppScreen> {
  late final WebViewController _web;
  late final Uri _basis;
  bool _memuat = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _basis = Uri.parse(widget.alamat);
    _web = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..setBackgroundColor(warnaHitam)
      // Jembatan JavaScript -> Flutter: aplikasi web tahu sedang dibuka di Android
      // dan bisa meminta HP bergetar saat status servis berubah.
      ..addJavaScriptChannel('AplikasiAndroid', onMessageReceived: (JavaScriptMessage pesan) {
        if (pesan.message == 'getar') HapticFeedback.heavyImpact();
      })
      ..setNavigationDelegate(NavigationDelegate(
        onPageStarted: (_) {
          if (mounted) setState(() => _memuat = true);
        },
        onPageFinished: (_) {
          if (mounted) setState(() => _memuat = false);
        },
        onWebResourceError: (WebResourceError e) {
          if ((e.isForMainFrame ?? true) && mounted) {
            setState(() {
              _error = e.description;
              _memuat = false;
            });
          }
        },
        onNavigationRequest: (NavigationRequest r) {
          final uri = Uri.tryParse(r.url);
          if (uri == null) return NavigationDecision.prevent;
          final dalamAplikasi = uri.host == _basis.host && uri.port == _basis.port;
          if (dalamAplikasi || uri.scheme == 'about' || uri.scheme == 'data' || uri.scheme == 'blob') {
            return NavigationDecision.navigate;
          }
          // WhatsApp dan tautan luar dibuka di aplikasinya sendiri
          launchUrl(uri, mode: LaunchMode.externalApplication);
          return NavigationDecision.prevent;
        },
      ));
    // WebView tidak punya pemilih foto sendiri, jadi disediakan oleh aplikasi
    final platform = _web.platform;
    if (platform is AndroidWebViewController) {
      platform.setOnShowFileSelector(_pilihFoto);
    }
    _muat();
  }

  void _muat() {
    setState(() {
      _error = null;
      _memuat = true;
    });
    _web.loadRequest(Uri.parse('${widget.alamat}/app/index.html'));
  }

  /// Dipanggil saat pengguna menekan "Tambah" foto. Mengembalikan alamat file yang dipilih.
  Future<List<String>> _pilihFoto(FileSelectorParams params) async {
    final sumber = await _menuBawah<ImageSource>([
      (Icons.photo_camera_outlined, 'Ambil foto', ImageSource.camera),
      (Icons.photo_library_outlined, 'Pilih dari galeri', ImageSource.gallery),
    ]);
    if (sumber == null) return [];
    try {
      final picker = ImagePicker();
      final banyak = sumber == ImageSource.gallery && params.mode == FileSelectorMode.openMultiple;
      final foto = banyak
          ? await picker.pickMultiImage(maxWidth: 1600, maxHeight: 1600)
          : [await picker.pickImage(source: sumber, maxWidth: 1600, maxHeight: 1600)];
      return [for (final f in foto) if (f != null) Uri.file(f.path).toString()];
    } on PlatformException {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Kamera atau galeri tidak bisa dibuka')));
      }
      return [];
    }
  }

  Future<T?> _menuBawah<T>(List<(IconData, String, T)> pilihan) {
    return showModalBottomSheet<T>(
      context: context,
      backgroundColor: warnaKartu,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
      builder: (c) => SafeArea(
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          const SizedBox(height: 8),
          for (final (ikon, teks, nilai) in pilihan)
            ListTile(leading: Icon(ikon), title: Text(teks), onTap: () => Navigator.pop(c, nilai)),
          const SizedBox(height: 8),
        ]),
      ),
    );
  }

  void _bukaPengaturan() {
    Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => const PengaturanServerScreen()));
  }

  Future<void> _tombolKembali() async {
    if (await _web.canGoBack()) {
      await _web.goBack();
      return;
    }
    if (!mounted) return;
    final pilihan = await _menuBawah<String>([
      (Icons.dns_outlined, 'Ubah alamat server', 'server'),
      (Icons.refresh, 'Muat ulang', 'muat'),
      (Icons.logout, 'Tutup aplikasi', 'keluar'),
    ]);
    if (pilihan == 'keluar') {
      SystemNavigator.pop();
    } else if (pilihan == 'server') {
      _bukaPengaturan();
    } else if (pilihan == 'muat') {
      _muat();
    }
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, result) {
        if (!didPop) _tombolKembali();
      },
      child: Scaffold(
        backgroundColor: warnaHitam,
        body: SafeArea(
          child: Stack(children: [
            WebViewWidget(controller: _web),
            if (_memuat)
              const LinearProgressIndicator(minHeight: 2, color: warnaMerah, backgroundColor: Colors.transparent),
            if (_error != null) _halamanError(),
          ]),
        ),
      ),
    );
  }

  Widget _halamanError() {
    return Container(
      color: warnaHitam,
      padding: const EdgeInsets.all(28),
      child: Center(
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          ClipOval(child: Image.asset('assets/logo.png', width: 110, height: 110)),
          const SizedBox(height: 22),
          const Text('Tidak bisa terhubung ke server',
              textAlign: TextAlign.center, style: TextStyle(fontSize: 20, fontWeight: FontWeight.bold)),
          const SizedBox(height: 10),
          Text(
            'Alamat: ${widget.alamat}\n\nPastikan jendela 2-JALANKAN-APLIKASI di laptop masih terbuka '
            'dan HP memakai WiFi yang sama dengan laptop.',
            textAlign: TextAlign.center,
            style: const TextStyle(color: warnaPerak, height: 1.4),
          ),
          const SizedBox(height: 26),
          SizedBox(
            width: double.infinity,
            height: 50,
            child: FilledButton(
              onPressed: _muat,
              style: FilledButton.styleFrom(backgroundColor: warnaMerah, shape: const StadiumBorder()),
              child: const Text('Coba Lagi', style: TextStyle(fontSize: 17)),
            ),
          ),
          const SizedBox(height: 10),
          TextButton(onPressed: _bukaPengaturan, child: const Text('Ubah alamat server')),
        ]),
      ),
    );
  }
}
