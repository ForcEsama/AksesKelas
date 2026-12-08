import 'package:material_ui/material_ui.dart';

/// Shared Modern Editorial Education color tokens aligned with the AksesKelas website.
abstract final class AksesKelasColors {
  static const brand = Color(0xff1d4ed8);
  static const brandDark = Color(0xff173da8);
  static const brandSoft = Color(0xffeaf1ff);
  static const teal = Color(0xff49bbbd);
  static const tealDark = Color(0xff126e70);
  static const tealSoft = Color(0xffe6f7f6);
  static const navy = Color(0xff172554);
  static const ink = Color(0xff27364b);
  static const muted = Color(0xff526176);
  static const paper = Color(0xffebf5fe);
  static const surface = Color(0xffffffff);
  static const line = Color(0xffd6e4f2);
  static const errorSurface = Color(0xfffff1f2);
  static const errorBorder = Color(0xfffecdd3);
  static const errorText = Color(0xff9f1239);
  static const success = Color(0xff15803d);
  static const successSoft = Color(0xfff0fdf4);
  static const warning = Color(0xffb45309);
  static const warningSoft = Color(0xfffffbeb);

  // Dark editorial palette aligned with AksesKelas website :root[data-theme='dark'].
  static const darkBrand = Color(0xff60a5fa);
  static const darkBrandSolid = Color(0xff2563eb);
  static const darkBrandDark = Color(0xff1d4ed8);
  static const darkBrandSoft = Color(0xff172744);
  static const darkTeal = Color(0xff5eead4);
  static const darkTealSoft = Color(0xff102b32);
  static const darkNavy = Color(0xfff1f5f9);
  static const darkInk = Color(0xffdbe4f0);
  static const darkMuted = Color(0xff94a3b8);
  static const darkPaper = Color(0xff0b1220);
  static const darkSurface = Color(0xff111b2e);
  static const darkLine = Color(0xff23324d);
  static const darkErrorSurface = Color(0xff3b1820);
  static const darkErrorBorder = Color(0xff7f1d1d);
  static const darkErrorText = Color(0xfffca5a5);
  static const darkSuccess = Color(0xff6ee7b7);
  static const darkSuccessSoft = Color(0xff0b3529);
  static const darkWarning = Color(0xfffcd34d);
  static const darkWarningSoft = Color(0xff3b2711);

  static bool isDark(BuildContext context) =>
      Theme.of(context).brightness == Brightness.dark;

  static Color surfaceOf(BuildContext context) =>
      isDark(context) ? darkSurface : surface;

  static Color paperOf(BuildContext context) =>
      isDark(context) ? darkPaper : paper;

  static Color lineOf(BuildContext context) =>
      isDark(context) ? darkLine : line;

  static Color navyOf(BuildContext context) =>
      isDark(context) ? darkNavy : navy;

  static Color inkOf(BuildContext context) =>
      isDark(context) ? darkInk : ink;

  static Color mutedOf(BuildContext context) =>
      isDark(context) ? darkMuted : muted;

  static Color brandOf(BuildContext context) =>
      isDark(context) ? darkBrand : brand;

  static Color brandSolidOf(BuildContext context) =>
      isDark(context) ? darkBrandSolid : brand;

  static Color brandSoftOf(BuildContext context) =>
      isDark(context) ? darkBrandSoft : brandSoft;

  static Color tealDarkOf(BuildContext context) =>
      isDark(context) ? darkTeal : tealDark;

  static Color tealSoftOf(BuildContext context) =>
      isDark(context) ? darkTealSoft : tealSoft;

  static Color errorSurfaceOf(BuildContext context) =>
      isDark(context) ? darkErrorSurface : errorSurface;

  static Color errorBorderOf(BuildContext context) =>
      isDark(context) ? darkErrorBorder : errorBorder;

  static Color errorTextOf(BuildContext context) =>
      isDark(context) ? darkErrorText : errorText;

  static Color successOf(BuildContext context) =>
      isDark(context) ? darkSuccess : success;

  static Color successSoftOf(BuildContext context) =>
      isDark(context) ? darkSuccessSoft : successSoft;

  static Color warningOf(BuildContext context) =>
      isDark(context) ? darkWarning : warning;

  static Color warningSoftOf(BuildContext context) =>
      isDark(context) ? darkWarningSoft : warningSoft;
}

/// Centralized Plus Jakarta Sans typography and ThemeData for AksesKelas mobile.
abstract final class AksesKelasTheme {
  static const fontFamily = 'Plus Jakarta Sans';
  static const fontFallback = <String>['Roboto', 'sans-serif'];

  static TextTheme buildTextTheme({
    String family = fontFamily,
    Color displayColor = AksesKelasColors.navy,
    Color bodyColor = AksesKelasColors.ink,
    Color mutedColor = AksesKelasColors.muted,
  }) {
    TextStyle heading(
      double size,
      FontWeight weight,
      double height, {
      double letterSpacing = -0.3,
    }) => TextStyle(
      fontFamily: family,
      fontFamilyFallback: fontFallback,
      fontSize: size,
      fontWeight: weight,
      height: height,
      letterSpacing: letterSpacing,
      color: displayColor,
    );

    TextStyle body(
      double size,
      FontWeight weight,
      double height, {
      Color? color,
      double letterSpacing = 0,
    }) => TextStyle(
      fontFamily: family,
      fontFamilyFallback: fontFallback,
      fontSize: size,
      fontWeight: weight,
      height: height,
      letterSpacing: letterSpacing,
      color: color ?? bodyColor,
    );

    return TextTheme(
      displaySmall: heading(30, FontWeight.w700, 1.12, letterSpacing: -0.6),
      headlineMedium: heading(24, FontWeight.w700, 1.18, letterSpacing: -0.45),
      headlineSmall: heading(20, FontWeight.w700, 1.24, letterSpacing: -0.35),
      titleLarge: heading(18, FontWeight.w700, 1.28, letterSpacing: -0.25),
      titleMedium: heading(16, FontWeight.w600, 1.35, letterSpacing: -0.15),
      titleSmall: heading(14, FontWeight.w600, 1.35, letterSpacing: -0.1),
      bodyLarge: body(16, FontWeight.w400, 1.55),
      bodyMedium: body(14, FontWeight.w400, 1.55),
      bodySmall: body(12, FontWeight.w400, 1.45, color: mutedColor),
      labelLarge: body(14, FontWeight.w600, 1.25),
      labelMedium: body(12, FontWeight.w600, 1.25, letterSpacing: 0.2),
      labelSmall: body(11, FontWeight.w600, 1.2, color: mutedColor, letterSpacing: 0.4),
    );
  }

  static OutlineInputBorder inputBorder(Color color, {double width = 1}) =>
      OutlineInputBorder(
        borderRadius: BorderRadius.circular(10),
        borderSide: BorderSide(color: color, width: width),
      );

  static ThemeData light() {
    final textTheme = buildTextTheme();
    const colorScheme = ColorScheme.light(
      primary: AksesKelasColors.brand,
      onPrimary: Colors.white,
      primaryContainer: AksesKelasColors.brandSoft,
      onPrimaryContainer: AksesKelasColors.navy,
      secondary: AksesKelasColors.tealDark,
      onSecondary: Colors.white,
      secondaryContainer: AksesKelasColors.tealSoft,
      onSecondaryContainer: AksesKelasColors.navy,
      surface: AksesKelasColors.surface,
      onSurface: AksesKelasColors.ink,
      onSurfaceVariant: AksesKelasColors.muted,
      outline: AksesKelasColors.line,
      outlineVariant: AksesKelasColors.line,
      error: AksesKelasColors.errorText,
      onError: Colors.white,
      errorContainer: AksesKelasColors.errorSurface,
      onErrorContainer: AksesKelasColors.errorText,
    );

    return ThemeData(
      useMaterial3: true,
      fontFamily: fontFamily,
      fontFamilyFallback: fontFallback,
      colorScheme: colorScheme,
      scaffoldBackgroundColor: AksesKelasColors.surface,
      textTheme: textTheme,
      dividerTheme: const DividerThemeData(
        color: AksesKelasColors.line,
        thickness: 1,
        space: 1,
      ),
      appBarTheme: AppBarTheme(
        backgroundColor: AksesKelasColors.surface,
        foregroundColor: AksesKelasColors.navy,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        scrolledUnderElevation: 0,
        shape: const Border(
          bottom: BorderSide(color: AksesKelasColors.line),
        ),
        titleTextStyle: textTheme.titleLarge,
      ),
      cardTheme: CardThemeData(
        color: AksesKelasColors.surface,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        margin: EdgeInsets.zero,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(12),
          side: const BorderSide(color: AksesKelasColors.line),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: AksesKelasColors.surface,
        contentPadding: const EdgeInsets.symmetric(
          horizontal: 14,
          vertical: 15,
        ),
        labelStyle: textTheme.bodyMedium?.copyWith(
          color: AksesKelasColors.muted,
        ),
        hintStyle: textTheme.bodyMedium?.copyWith(
          color: AksesKelasColors.muted,
        ),
        border: inputBorder(AksesKelasColors.line),
        enabledBorder: inputBorder(AksesKelasColors.line),
        focusedBorder: inputBorder(AksesKelasColors.brand, width: 2),
        errorBorder: inputBorder(AksesKelasColors.errorText),
        focusedErrorBorder: inputBorder(AksesKelasColors.errorText, width: 2),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: AksesKelasColors.brand,
          foregroundColor: Colors.white,
          minimumSize: const Size(48, 48),
          elevation: 0,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(10),
          ),
          textStyle: textTheme.labelLarge,
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: AksesKelasColors.navy,
          minimumSize: const Size(48, 48),
          side: const BorderSide(color: AksesKelasColors.line),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(10),
          ),
          textStyle: textTheme.labelLarge,
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(
          foregroundColor: AksesKelasColors.brand,
          minimumSize: const Size(48, 44),
          textStyle: textTheme.labelLarge,
        ),
      ),
      dialogTheme: DialogThemeData(
        backgroundColor: AksesKelasColors.surface,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
          side: const BorderSide(color: AksesKelasColors.line),
        ),
        titleTextStyle: textTheme.titleLarge,
        contentTextStyle: textTheme.bodyMedium,
      ),
      bottomSheetTheme: const BottomSheetThemeData(
        backgroundColor: AksesKelasColors.surface,
        surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(18)),
          side: BorderSide(color: AksesKelasColors.line),
        ),
      ),
      snackBarTheme: SnackBarThemeData(
        backgroundColor: AksesKelasColors.navy,
        contentTextStyle: textTheme.bodyMedium?.copyWith(color: Colors.white),
        behavior: SnackBarBehavior.floating,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      ),
    );
  }

  static ThemeData dark() {
    final textTheme = buildTextTheme(
      displayColor: AksesKelasColors.darkNavy,
      bodyColor: AksesKelasColors.darkInk,
      mutedColor: AksesKelasColors.darkMuted,
    );
    const colorScheme = ColorScheme.dark(
      primary: AksesKelasColors.darkBrand,
      onPrimary: Color(0xff0b1220),
      primaryContainer: AksesKelasColors.darkBrandSoft,
      onPrimaryContainer: AksesKelasColors.darkNavy,
      secondary: AksesKelasColors.darkTeal,
      onSecondary: Color(0xff0b1220),
      secondaryContainer: AksesKelasColors.darkTealSoft,
      onSecondaryContainer: AksesKelasColors.darkNavy,
      surface: AksesKelasColors.darkSurface,
      onSurface: AksesKelasColors.darkInk,
      onSurfaceVariant: AksesKelasColors.darkMuted,
      outline: AksesKelasColors.darkLine,
      outlineVariant: AksesKelasColors.darkLine,
      error: AksesKelasColors.darkErrorText,
      onError: Color(0xff0b1220),
      errorContainer: AksesKelasColors.darkErrorSurface,
      onErrorContainer: AksesKelasColors.darkErrorText,
    );

    return ThemeData(
      useMaterial3: true,
      brightness: Brightness.dark,
      fontFamily: fontFamily,
      fontFamilyFallback: fontFallback,
      colorScheme: colorScheme,
      scaffoldBackgroundColor: AksesKelasColors.darkPaper,
      dividerTheme: const DividerThemeData(
        color: AksesKelasColors.darkLine,
        thickness: 1,
        space: 1,
      ),
      textTheme: textTheme,
      appBarTheme: AppBarTheme(
        backgroundColor: AksesKelasColors.darkSurface,
        foregroundColor: AksesKelasColors.darkNavy,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        scrolledUnderElevation: 0,
        shape: const Border(
          bottom: BorderSide(color: AksesKelasColors.darkLine),
        ),
        titleTextStyle: textTheme.titleLarge,
      ),
      cardTheme: CardThemeData(
        color: AksesKelasColors.darkSurface,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        margin: EdgeInsets.zero,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(12),
          side: const BorderSide(color: AksesKelasColors.darkLine),
        ),
      ),
      listTileTheme: const ListTileThemeData(
        textColor: AksesKelasColors.darkInk,
        iconColor: AksesKelasColors.darkMuted,
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: AksesKelasColors.darkPaper,
        contentPadding: const EdgeInsets.symmetric(
          horizontal: 14,
          vertical: 15,
        ),
        labelStyle: textTheme.bodyMedium?.copyWith(
          color: AksesKelasColors.darkMuted,
        ),
        hintStyle: textTheme.bodyMedium?.copyWith(
          color: AksesKelasColors.darkMuted,
        ),
        border: inputBorder(AksesKelasColors.darkLine),
        enabledBorder: inputBorder(AksesKelasColors.darkLine),
        focusedBorder: inputBorder(AksesKelasColors.darkBrand, width: 2),
        errorBorder: inputBorder(AksesKelasColors.darkErrorText),
        focusedErrorBorder: inputBorder(AksesKelasColors.darkErrorText, width: 2),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: AksesKelasColors.darkBrandSolid,
          foregroundColor: Colors.white,
          minimumSize: const Size(48, 48),
          elevation: 0,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(10),
          ),
          textStyle: textTheme.labelLarge,
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: AksesKelasColors.darkNavy,
          minimumSize: const Size(48, 48),
          side: const BorderSide(color: AksesKelasColors.darkLine),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(10),
          ),
          textStyle: textTheme.labelLarge,
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(
          foregroundColor: AksesKelasColors.darkBrand,
          minimumSize: const Size(48, 44),
          textStyle: textTheme.labelLarge,
        ),
      ),
      dialogTheme: DialogThemeData(
        backgroundColor: AksesKelasColors.darkSurface,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
          side: const BorderSide(color: AksesKelasColors.darkLine),
        ),
        titleTextStyle: textTheme.titleLarge,
        contentTextStyle: textTheme.bodyMedium,
      ),
      bottomSheetTheme: const BottomSheetThemeData(
        backgroundColor: AksesKelasColors.darkSurface,
        surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(18)),
          side: BorderSide(color: AksesKelasColors.darkLine),
        ),
      ),
      snackBarTheme: SnackBarThemeData(
        backgroundColor: AksesKelasColors.darkBrandSoft,
        contentTextStyle: textTheme.bodyMedium?.copyWith(
          color: AksesKelasColors.darkNavy,
        ),
        behavior: SnackBarBehavior.floating,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      ),
    );
  }
}
