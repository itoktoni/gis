import 'package:flutter/material.dart';

/// Palet PalmTrack — port dari capacitor/src/css/app.css
class PtColors {
  static const sea50 = Color(0xFFEEF7F0);
  static const sea100 = Color(0xFFDDEEE1);
  static const sea200 = Color(0xFFBADEC4);
  static const sea600 = Color(0xFF428A55);
  static const sea700 = Color(0xFF326740);
  static const sea800 = Color(0xFF21452B);
  static const sea900 = Color(0xFF112215);
  static const sea950 = Color(0xFF0C180F);

  static const ruby50 = Color(0xFFFAEBEC);
  static const ruby100 = Color(0xFFF5D6D9);
  static const ruby500 = Color(0xFFCB3443);
  static const ruby600 = Color(0xFFA22A36);
  static const ruby800 = Color(0xFF51151B);

  static const mauve50 = Color(0xFFF4F0F3);
  static const mauve100 = Color(0xFFE9E2E7);
  static const mauve200 = Color(0xFFD3C5CE);
  static const mauve600 = Color(0xFF74586A);
  static const ink = Color(0xFF140F13);

  static const warn = Color(0xFFE0A100);

  static const primary = sea800;
  static const success = sea600;
  static const bg = mauve50;
  static const card = Colors.white;
  static const line = mauve100;
  static const mute = mauve600;
}

ThemeData ptTheme() {
  final scheme = ColorScheme.fromSeed(
    seedColor: PtColors.primary,
    primary: PtColors.primary,
    surface: Colors.white,
  );
  return ThemeData(
    useMaterial3: true,
    colorScheme: scheme,
    scaffoldBackgroundColor: PtColors.bg,
    fontFamily: 'Roboto',
    appBarTheme: const AppBarTheme(
      backgroundColor: Colors.white,
      foregroundColor: PtColors.primary,
      elevation: 0,
    ),
    cardTheme: CardThemeData(
      color: PtColors.card,
      elevation: 0,
      margin: EdgeInsets.zero,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: const BorderSide(color: PtColors.line),
      ),
    ),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: Colors.white,
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: PtColors.mauve200),
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: PtColors.mauve200),
      ),
    ),
    snackBarTheme: const SnackBarThemeData(behavior: SnackBarBehavior.floating),
  );
}
