import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import 'screens/splash_screen.dart';
import 'tema.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  SystemChrome.setSystemUIOverlayStyle(const SystemUiOverlayStyle(
    statusBarColor: warnaHitam,
    statusBarIconBrightness: Brightness.light,
    systemNavigationBarColor: warnaHitam,
  ));
  runApp(const BintangServiceApp());
}

class BintangServiceApp extends StatelessWidget {
  const BintangServiceApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Bintang Service',
      debugShowCheckedModeBanner: false,
      theme: temaAplikasi(),
      home: const SplashScreen(),
    );
  }
}
