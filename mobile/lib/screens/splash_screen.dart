import 'package:flutter/material.dart';

import '../server_store.dart';
import '../tema.dart';
import 'pengaturan_server_screen.dart';
import 'web_app_screen.dart';

/// Layar pembuka dengan logo, lalu masuk ke aplikasi
/// (atau ke pengaturan server jika belum pernah diatur).
class SplashScreen extends StatefulWidget {
  const SplashScreen({super.key});

  @override
  State<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends State<SplashScreen> {
  @override
  void initState() {
    super.initState();
    _mulai();
  }

  Future<void> _mulai() async {
    await Future<void>.delayed(const Duration(milliseconds: 900));
    final alamat = await ServerStore.ambil();
    if (!mounted) return;
    Navigator.of(context).pushReplacement(MaterialPageRoute<void>(
      builder: (_) => alamat == null || alamat.isEmpty
          ? const PengaturanServerScreen(pertamaKali: true)
          : WebAppScreen(alamat: alamat),
    ));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Container(
        decoration: const BoxDecoration(
          gradient: RadialGradient(
            center: Alignment.topCenter,
            radius: 1.2,
            colors: [Color(0xFF3A0D10), warnaHitam],
          ),
        ),
        child: Center(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              ClipOval(child: Image.asset('assets/logo.png', width: 180, height: 180)),
              const SizedBox(height: 28),
              const SizedBox(
                width: 26,
                height: 26,
                child: CircularProgressIndicator(color: warnaMerah, strokeWidth: 2.5),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
