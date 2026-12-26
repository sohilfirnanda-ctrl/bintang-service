import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/theme.dart';
import '../main.dart' show keluarAkun;
import '../providers/auth_provider.dart';
import '../widgets/common.dart';
import 'auth/login_screen.dart' show pengaturanServer;

class ProfilTab extends StatelessWidget {
  const ProfilTab({super.key});

  @override
  Widget build(BuildContext context) {
    final user = context.watch<AuthProvider>().user;
    if (user == null) return const SizedBox();

    return Scaffold(
      appBar: AppBar(title: const Text('Profil')),
      body: ListView(padding: const EdgeInsets.all(16), children: [
        Card(
          color: Colors.white,
          elevation: 0,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          child: Padding(
            padding: const EdgeInsets.all(20),
            child: Column(children: [
              CircleAvatar(
                radius: 36,
                backgroundColor: AppColors.primary,
                child: Text(user.name.isEmpty ? '?' : user.name[0].toUpperCase(),
                    style: const TextStyle(fontSize: 30, color: Colors.white)),
              ),
              const SizedBox(height: 12),
              Text(user.name, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.bold)),
              const SizedBox(height: 4),
              Chip(
                label: Text(user.isAdmin ? 'Admin Bengkel' : 'Pelanggan'),
                avatar: Icon(user.isAdmin ? Icons.admin_panel_settings : Icons.person, size: 18),
              ),
            ]),
          ),
        ),
        const SizedBox(height: 12),
        Card(
          color: Colors.white,
          elevation: 0,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          child: Column(children: [
            ListTile(leading: const Icon(Icons.email_outlined), title: const Text('Email'), subtitle: Text(user.email)),
            ListTile(leading: const Icon(Icons.phone_outlined), title: const Text('No. HP'), subtitle: Text(user.noHp)),
            const Divider(height: 1),
            ListTile(
              leading: const Icon(Icons.edit_outlined),
              title: const Text('Edit Profil'),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => _editProfil(context),
            ),
            ListTile(
              leading: const Icon(Icons.settings_ethernet),
              title: const Text('Pengaturan Server'),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => pengaturanServer(context),
            ),
            ListTile(
              leading: const Icon(Icons.logout, color: Colors.red),
              title: const Text('Keluar', style: TextStyle(color: Colors.red)),
              onTap: () async {
                final ok = await konfirmasi(context, 'Keluar?', 'Anda akan keluar dari akun ini.', ya: 'Keluar');
                if (ok && context.mounted) await keluarAkun(context);
              },
            ),
          ]),
        ),
        const SizedBox(height: 24),
        const Center(
          child: Text('Bintang Service v1.0.0', style: TextStyle(color: Colors.black38, fontSize: 12)),
        ),
      ]),
    );
  }

  Future<void> _editProfil(BuildContext context) async {
    final user = context.read<AuthProvider>().user!;
    final nama = TextEditingController(text: user.name);
    final hp = TextEditingController(text: user.noHp);
    final pw = TextEditingController();

    final ok = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        title: const Text('Edit Profil'),
        content: SingleChildScrollView(
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            TextField(controller: nama, decoration: inputDeco('Nama', icon: Icons.person_outline)),
            const SizedBox(height: 12),
            TextField(controller: hp, keyboardType: TextInputType.phone, decoration: inputDeco('No. HP', icon: Icons.phone)),
            const SizedBox(height: 12),
            TextField(
              controller: pw,
              obscureText: true,
              decoration: inputDeco('Password baru (opsional)', icon: Icons.lock_outline),
            ),
          ]),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(c, false), child: const Text('Batal')),
          FilledButton(onPressed: () => Navigator.pop(c, true), child: const Text('Simpan')),
        ],
      ),
    );
    if (ok != true || !context.mounted) return;
    final err = await context.read<AuthProvider>().updateProfil(nama.text, hp.text, pw.text);
    if (context.mounted) snack(context, err ?? 'Profil diperbarui.', error: err != null);
  }
}
