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

/// Dark-theme colours (same navy + gold brand).
class BrandDark {
  static const bg = Color(0xFF0B1220);
  static const card = Color(0xFF131C2E);
  static const soft = Color(0xFF1B2538);
  static const line = Color(0xFF2A3650);
  static const head = Color(0xFFF3F4F6);
}

/// Colours that follow the light / dark theme.
extension ThemeColors on BuildContext {
  bool get isDark => Theme.of(this).brightness == Brightness.dark;
  Color get head => isDark ? BrandDark.head : Brand.navy;
  Color get soft => isDark ? BrandDark.soft : Brand.cream;
  Color get cardBg => isDark ? BrandDark.card : Colors.white;
}

ThemeData appTheme({bool dark = false}) {
  final scheme = dark
      ? ColorScheme.fromSeed(seedColor: Brand.navy, brightness: Brightness.dark, primary: Brand.gold2, onPrimary: Brand.navy2,
          secondary: Brand.gold, surface: BrandDark.card)
      : ColorScheme.fromSeed(seedColor: Brand.navy, primary: Brand.navy, secondary: Brand.gold, surface: Colors.white);
  final shape = RoundedRectangleBorder(borderRadius: BorderRadius.circular(14));
  final line = dark ? BrandDark.line : Brand.line;
  final card = dark ? BrandDark.card : Colors.white;
  return ThemeData(
    useMaterial3: true,
    brightness: dark ? Brightness.dark : Brightness.light,
    colorScheme: scheme,
    scaffoldBackgroundColor: dark ? BrandDark.bg : Brand.cream,
    cardColor: card,
    dividerColor: line,
    appBarTheme: const AppBarTheme(backgroundColor: Brand.navy, foregroundColor: Colors.white, centerTitle: false, elevation: 0),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(backgroundColor: Brand.gold, foregroundColor: Brand.navy2, minimumSize: const Size(64, 52),
          shape: shape, textStyle: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(foregroundColor: dark ? BrandDark.head : Brand.navy, minimumSize: const Size(64, 48), shape: shape,
          side: BorderSide(color: line, width: 1.5), textStyle: const TextStyle(fontWeight: FontWeight.w700)),
    ),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      errorMaxLines: 4,
      helperMaxLines: 3,
      fillColor: card,
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide(color: line)),
      enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide(color: line)),
      focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: Brand.gold, width: 2)),
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
    ),
    cardTheme: CardThemeData(color: card, elevation: 0, margin: EdgeInsets.zero,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18), side: BorderSide(color: line))),
    chipTheme: ChipThemeData(side: BorderSide(color: line)),
    navigationBarTheme: NavigationBarThemeData(backgroundColor: card, indicatorColor: dark ? Brand.gold : Brand.gold2),
  );
}
