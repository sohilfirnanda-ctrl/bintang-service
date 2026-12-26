import 'package:flutter/material.dart';

/// Warna dari logo Bintang Service: hitam, merah, perak.
const Color warnaHitam = Color(0xFF0A0A0A);
const Color warnaKartu = Color(0xFF1A1A1C);
const Color warnaMerah = Color(0xFFD9262E);
const Color warnaPerak = Color(0xFFC7C9CC);

ThemeData temaAplikasi() {
  return ThemeData(
    useMaterial3: true,
    brightness: Brightness.dark,
    colorScheme: ColorScheme.fromSeed(
      seedColor: warnaMerah,
      brightness: Brightness.dark,
      primary: warnaMerah,
    ),
    scaffoldBackgroundColor: warnaHitam,
  );
}
