import 'package:flutter/material.dart';

class AppColors {
  static const primary = Color(0xFF1E3A8A); // biru tua
  static const accent = Color(0xFFF59E0B); // kuning bintang
  static const bg = Color(0xFFF5F7FB);

  static Color status(String s) {
    switch (s) {
      case 'menunggu':
        return const Color(0xFFF59E0B);
      case 'dikerjakan':
        return const Color(0xFF2563EB);
      case 'selesai':
        return const Color(0xFF16A34A);
      case 'diambil':
        return const Color(0xFF64748B);
      case 'dibatalkan':
        return const Color(0xFFDC2626);
      default:
        return Colors.grey;
    }
  }

  static String labelStatus(String s) {
    switch (s) {
      case 'menunggu':
        return 'Menunggu';
      case 'dikerjakan':
        return 'Sedang Dikerjakan';
      case 'selesai':
        return 'Selesai - Siap Diambil';
      case 'diambil':
        return 'Sudah Diambil';
      case 'dibatalkan':
        return 'Dibatalkan';
      default:
        return s;
    }
  }
}

ThemeData buildTheme() {
  return ThemeData(
    useMaterial3: true,
    colorScheme: ColorScheme.fromSeed(seedColor: AppColors.primary, primary: AppColors.primary),
    scaffoldBackgroundColor: AppColors.bg,
    appBarTheme: const AppBarTheme(
      backgroundColor: AppColors.primary,
      foregroundColor: Colors.white,
      centerTitle: false,
    ),
  );
}

InputDecoration inputDeco(String label, {IconData? icon, String? hint, Widget? suffix}) {
  return InputDecoration(
    labelText: label,
    hintText: hint,
    prefixIcon: icon == null ? null : Icon(icon),
    suffixIcon: suffix,
    filled: true,
    fillColor: Colors.white,
    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
  );
}
