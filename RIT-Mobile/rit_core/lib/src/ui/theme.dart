import 'package:flutter/material.dart';

import '../models/models.dart';

class RitColors {
  static const navy900 = Color(0xFF0B2540);
  static const navy800 = Color(0xFF123B5E);
  static const navy700 = Color(0xFF1B5282);
  static const navy100 = Color(0xFFE7EFF7);
  static const navy50 = Color(0xFFF3F7FB);
  static const ink = Color(0xFF14202B);
  static const muted = Color(0xFF566676);
  static const danger = Color(0xFFA8201A);
  static const dangerBg = Color(0xFFFDF1F0);
  static const warn = Color(0xFF8A5300);
  static const warnBg = Color(0xFFFFF3DE);
  static const amber = Color(0xFFD68A00);

  static Color priority(Priority p) => switch (p) { Priority.urgent => danger, Priority.important => amber, Priority.normal => navy700 };
  static Color priorityBg(Priority p) => switch (p) { Priority.urgent => dangerBg, Priority.important => warnBg, Priority.normal => navy50 };
}

ThemeData buildTheme() {
  final scheme = ColorScheme.fromSeed(seedColor: RitColors.navy800, primary: RitColors.navy800, surface: Colors.white);
  return ThemeData(
    useMaterial3: true,
    colorScheme: scheme,
    scaffoldBackgroundColor: const Color(0xFFF2F5F9),
    appBarTheme: const AppBarTheme(backgroundColor: Colors.white, foregroundColor: RitColors.navy900, elevation: 0, scrolledUnderElevation: 1, centerTitle: false),
    cardTheme: CardThemeData(color: Colors.white, elevation: 0, margin: EdgeInsets.zero, shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16), side: const BorderSide(color: Color(0x241B5282)))),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: Colors.white,
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(14)),
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
    ),
    filledButtonTheme: FilledButtonThemeData(style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(52), shape: const StadiumBorder(), textStyle: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600))),
    navigationBarTheme: const NavigationBarThemeData(backgroundColor: Colors.white, indicatorColor: RitColors.navy100),
  );
}
