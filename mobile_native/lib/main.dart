import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import 'core/theme.dart';
import 'providers/auth_provider.dart';
import 'providers/data_providers.dart';
import 'repositories/repositories.dart';
import 'screens/admin/admin_home.dart';
import 'screens/auth/login_screen.dart';
import 'screens/pelanggan/pelanggan_home.dart';
import 'services/api_client.dart';
import 'services/storage_service.dart';

final navigatorKey = GlobalKey<NavigatorState>();

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  final storage = StorageService();
  final api = ApiClient(storage);
  final bookingRepo = BookingRepository(api);
  final auth = AuthProvider(AuthRepository(api), storage);

  // Token kedaluwarsa -> kembali ke halaman login
  api.onUnauthorized = () {
    if (auth.status == AuthStatus.masuk) {
      navigatorKey.currentState?.popUntil((r) => r.isFirst);
      auth.paksaKeluar();
    }
  };

  runApp(MultiProvider(
    providers: [
      Provider.value(value: storage),
      Provider.value(value: AuthRepository(api)),
      ChangeNotifierProvider.value(value: auth..init()),
      ChangeNotifierProvider(create: (_) => MotorProvider(MotorRepository(api))),
      ChangeNotifierProvider(create: (_) => LayananProvider(LayananRepository(api))),
      ChangeNotifierProvider(create: (_) => BookingProvider(bookingRepo)),
      ChangeNotifierProvider(create: (_) => AdminProvider(bookingRepo)),
    ],
    child: const BintangApp(),
  ));
}

class BintangApp extends StatelessWidget {
  const BintangApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Bintang Service',
      debugShowCheckedModeBanner: false,
      navigatorKey: navigatorKey,
      theme: buildTheme(),
      home: const _Gerbang(),
    );
  }
}

/// Menentukan halaman awal sesuai status login & peran.
class _Gerbang extends StatelessWidget {
  const _Gerbang();

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    switch (auth.status) {
      case AuthStatus.memeriksa:
        return const _Splash();
      case AuthStatus.keluar:
        return const LoginScreen();
      case AuthStatus.masuk:
        return auth.user!.isAdmin ? const AdminHome() : const PelangganHome();
    }
  }
}

class _Splash extends StatelessWidget {
  const _Splash();

  @override
  Widget build(BuildContext context) {
    return const Scaffold(
      backgroundColor: AppColors.primary,
      body: Center(
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          Icon(Icons.star_rounded, color: AppColors.accent, size: 80),
          SizedBox(height: 12),
          Text('Bintang Service',
              style: TextStyle(color: Colors.white, fontSize: 26, fontWeight: FontWeight.bold)),
          SizedBox(height: 24),
          CircularProgressIndicator(color: Colors.white),
        ]),
      ),
    );
  }
}

/// Logout + bersihkan semua data di memori.
Future<void> keluarAkun(BuildContext context) async {
  context.read<MotorProvider>().reset();
  context.read<LayananProvider>().reset();
  context.read<BookingProvider>().reset();
  context.read<AdminProvider>().reset();
  await context.read<AuthProvider>().logout();
}
