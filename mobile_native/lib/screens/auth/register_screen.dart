import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/theme.dart';
import '../../providers/auth_provider.dart';
import '../../widgets/common.dart';

class RegisterScreen extends StatefulWidget {
  const RegisterScreen({super.key});

  @override
  State<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends State<RegisterScreen> {
  final _form = GlobalKey<FormState>();
  final _nama = TextEditingController();
  final _email = TextEditingController();
  final _hp = TextEditingController();
  final _pw = TextEditingController();
  final _pw2 = TextEditingController();

  @override
  void dispose() {
    for (final c in [_nama, _email, _hp, _pw, _pw2]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _daftar() async {
    if (!_form.currentState!.validate()) return;
    final err = await context.read<AuthProvider>().register(_nama.text, _email.text, _hp.text, _pw.text);
    if (!mounted) return;
    if (err != null) {
      snack(context, err, error: true);
    } else {
      Navigator.pop(context); // gerbang otomatis membuka beranda
    }
  }

  @override
  Widget build(BuildContext context) {
    final loading = context.watch<AuthProvider>().loading;
    return Scaffold(
      appBar: AppBar(title: const Text('Daftar Akun')),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(20),
        child: Form(
          key: _form,
          child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            TextFormField(
              controller: _nama,
              decoration: inputDeco('Nama lengkap', icon: Icons.person_outline),
              validator: (v) => (v == null || v.trim().isEmpty) ? 'Nama wajib diisi' : null,
            ),
            const SizedBox(height: 14),
            TextFormField(
              controller: _email,
              keyboardType: TextInputType.emailAddress,
              decoration: inputDeco('Email', icon: Icons.email_outlined),
              validator: (v) => (v == null || !v.contains('@')) ? 'Email tidak valid' : null,
            ),
            const SizedBox(height: 14),
            TextFormField(
              controller: _hp,
              keyboardType: TextInputType.phone,
              decoration: inputDeco('No. HP / WhatsApp', icon: Icons.phone_outlined),
              validator: (v) => (v == null || v.trim().length < 9) ? 'No. HP tidak valid' : null,
            ),
            const SizedBox(height: 14),
            TextFormField(
              controller: _pw,
              obscureText: true,
              decoration: inputDeco('Password', icon: Icons.lock_outline),
              validator: (v) => (v == null || v.length < 6) ? 'Minimal 6 karakter' : null,
            ),
            const SizedBox(height: 14),
            TextFormField(
              controller: _pw2,
              obscureText: true,
              decoration: inputDeco('Ulangi password', icon: Icons.lock_outline),
              validator: (v) => v != _pw.text ? 'Password tidak sama' : null,
            ),
            const SizedBox(height: 24),
            SizedBox(
              height: 50,
              child: FilledButton(
                onPressed: loading ? null : _daftar,
                child: loading
                    ? const SizedBox(
                        width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                    : const Text('Daftar', style: TextStyle(fontSize: 16)),
              ),
            ),
          ]),
        ),
      ),
    );
  }
}
