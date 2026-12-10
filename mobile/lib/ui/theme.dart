// ignore_for_file: deprecated_member_use
import 'package:flutter/material.dart';

class Brand {
  static const navy = Color(0xFF14213D);
  static const navy2 = Color(0xFF0A1128);
  static const gold = Color(0xFFD4A23A);
  static const gold2 = Color(0xFFF6D47A);
  static const cream = Color(0xFFFBF8F1);
  static const line = Color(0xFFE9E5DA);
  static const muted = Color(0xFF6B7280);
  static const green = Color(0xFF16A34A);
  static const red = Color(0xFFDC2626);
}

ThemeData appTheme() {
  final scheme = ColorScheme.fromSeed(seedColor: Brand.navy, primary: Brand.navy, secondary: Brand.gold, surface: Colors.white);
  final shape = RoundedRectangleBorder(borderRadius: BorderRadius.circular(14));
  return ThemeData(
    useMaterial3: true,
    colorScheme: scheme,
    scaffoldBackgroundColor: Brand.cream,
    appBarTheme: const AppBarTheme(backgroundColor: Brand.navy, foregroundColor: Colors.white, centerTitle: false, elevation: 0),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(backgroundColor: Brand.gold, foregroundColor: Brand.navy2, minimumSize: const Size(64, 52),
          shape: shape, textStyle: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(foregroundColor: Brand.navy, minimumSize: const Size(64, 48), shape: shape,
          side: const BorderSide(color: Brand.line, width: 1.5), textStyle: const TextStyle(fontWeight: FontWeight.w700)),
    ),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      errorMaxLines: 4,
      helperMaxLines: 3,
      fillColor: Colors.white,
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: Brand.line)),
      enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: Brand.line)),
      focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: Brand.gold, width: 2)),
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
    ),
    cardTheme: CardThemeData(color: Colors.white, elevation: 0, margin: EdgeInsets.zero,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18), side: const BorderSide(color: Brand.line))),
    chipTheme: const ChipThemeData(side: BorderSide(color: Brand.line)),
    navigationBarTheme: const NavigationBarThemeData(backgroundColor: Colors.white, indicatorColor: Brand.gold2),
  );
}
