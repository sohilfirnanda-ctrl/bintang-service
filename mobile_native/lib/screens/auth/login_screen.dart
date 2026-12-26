import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/theme.dart';
import '../../providers/auth_provider.dart';
import '../../repositories/repositories.dart';
import '../../services/storage_service.dart';
import '../../widgets/common.dart';
import 'register_screen.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _form = GlobalKey<FormState>();
  final _email = TextEditingController();
  final _password = TextEditingController();
  bool _sembunyi = true;

  @override
  void dispose() {
    _email.dispose();
    _password.dispose();
    super.dispose();
  }

  Future<void> _login() async {
    if (!_form.currentState!.validate()) return;
    final err = await context.read<AuthProvider>().login(_email.text, _password.text);
    if (!mounted) return;
    if (err != null) snack(context, err, error: true);
  }

  void _isiDemo(String email) {
    _email.text = email;
    _password.text = 'password';
  }

  @override
  Widget build(BuildContext context) {
    final loading = context.watch<AuthProvider>().loading;

    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: Form(
                key: _form,
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  const Icon(Icons.star_rounded, color: AppColors.accent, size: 72),
                  const Text('Bintang Service',
                      textAlign: TextAlign.center,
                      style: TextStyle(fontSize: 28, fontWeight: FontWeight.bold, color: AppColors.primary)),
                  const SizedBox(height: 4),
                  const Text('Booking & pantau servis motor tanpa antre',
                      textAlign: TextAlign.center, style: TextStyle(color: Colors.black54)),
                  const SizedBox(height: 32),
                  TextFormField(
                    controller: _email,
                    keyboardType: TextInputType.emailAddress,
                    decoration: inputDeco('Email', icon: Icons.email_outlined),
                    validator: (v) => (v == null || !v.contains('@')) ? 'Email tidak valid' : null,
                  ),
                  const SizedBox(height: 14),
                  TextFormField(
                    controller: _password,
                    obscureText: _sembunyi,
                    decoration: inputDeco('Password',
                        icon: Icons.lock_outline,
                        suffix: IconButton(
                          icon: Icon(_sembunyi ? Icons.visibility : Icons.visibility_off),
                          onPressed: () => setState(() => _sembunyi = !_sembunyi),
                        )),
                    validator: (v) => (v == null || v.isEmpty) ? 'Password wajib diisi' : null,
                    onFieldSubmitted: (_) => _login(),
                  ),
                  const SizedBox(height: 20),
                  SizedBox(
                    height: 50,
                    child: FilledButton(
                      onPressed: loading ? null : _login,
                      child: loading
                          ? const SizedBox(
                              width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                          : const Text('Masuk', style: TextStyle(fontSize: 16)),
                    ),
                  ),
                  const SizedBox(height: 8),
                  TextButton(
                    onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const RegisterScreen())),
                    child: const Text('Belum punya akun? Daftar di sini'),
                  ),
                  const SizedBox(height: 16),
                  Card(
                    color: Colors.white,
                    elevation: 0,
                    child: Padding(
                      padding: const EdgeInsets.all(12),
                      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                        const Text('Akun demo (ketuk untuk isi otomatis):',
                            style: TextStyle(fontWeight: FontWeight.w600)),
                        const SizedBox(height: 6),
                        Wrap(spacing: 8, children: [
                          ActionChip(
                            avatar: const Icon(Icons.person, size: 18),
                            label: const Text('Pelanggan'),
                            onPressed: () => _isiDemo('budi@gmail.com'),
                          ),
                          ActionChip(
                            avatar: const Icon(Icons.admin_panel_settings, size: 18),
                            label: const Text('Admin Bengkel'),
                            onPressed: () => _isiDemo('admin@bintang.com'),
                          ),
                        ]),
                      ]),
                    ),
                  ),
                  const SizedBox(height: 8),
                  TextButton.icon(
                    onPressed: () => pengaturanServer(context),
                    icon: const Icon(Icons.settings_ethernet, size: 18),
                    label: const Text('Pengaturan Server'),
                  ),
                ]),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

/// Dialog untuk mengganti alamat backend (berguna saat pakai HP asli).
Future<void> pengaturanServer(BuildContext context) async {
  final storage = context.read<StorageService>();
  final authRepo = context.read<AuthRepository>();
  final ctrl = TextEditingController(text: await storage.getBaseUrl());
  if (!context.mounted) return;

  await showDialog(
    context: context,
    builder: (c) {
      String? info;
      bool tes = false;
      return StatefulBuilder(builder: (c, setD) {
        return AlertDialog(
          title: const Text('Alamat Server API'),
          content: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.start, children: [
            TextField(controller: ctrl, decoration: inputDeco('URL API', hint: 'http://192.168.1.5:8000/api')),
            const SizedBox(height: 8),
            const Text(
              '• Chrome: http://localhost:8000/api\n'
              '• Emulator: http://10.0.2.2:8000/api\n'
              '• HP asli: http://IP-LAPTOP:8000/api',
              style: TextStyle(fontSize: 12, color: Colors.black54),
            ),
            if (info != null) ...[
              const SizedBox(height: 8),
              Text(info!, style: const TextStyle(fontWeight: FontWeight.w600)),
            ],
          ]),
          actions: [
            TextButton(
              onPressed: tes
                  ? null
                  : () async {
                      setD(() => tes = true);
                      await storage.saveBaseUrl(ctrl.text);
                      try {
                        final m = await authRepo.ping();
                        info = '✅ $m';
                      } catch (e) {
                        info = '❌ $e';
                      }
                      setD(() => tes = false);
                    },
              child: const Text('Tes Koneksi'),
            ),
            FilledButton(
              onPressed: () async {
                await storage.saveBaseUrl(ctrl.text);
                if (c.mounted) Navigator.pop(c);
              },
              child: const Text('Simpan'),
            ),
          ],
        );
      });
    },
  );
}
