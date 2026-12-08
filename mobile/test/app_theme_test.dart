import 'package:akseskelas_mobile/app_theme.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('AksesKelasTheme applies Plus Jakarta Sans and editorial tokens', () {
    final theme = AksesKelasTheme.light();

    expect(theme.colorScheme.primary, AksesKelasColors.brand);
    expect(theme.scaffoldBackgroundColor, AksesKelasColors.surface);
    expect(theme.textTheme.headlineMedium?.fontFamily, 'Plus Jakarta Sans');
    expect(theme.textTheme.bodyMedium?.fontFamily, 'Plus Jakarta Sans');
    expect(theme.textTheme.labelLarge?.fontFamily, 'Plus Jakarta Sans');
    expect(theme.appBarTheme.titleTextStyle?.fontFamily, 'Plus Jakarta Sans');
    expect(theme.dialogTheme.titleTextStyle?.fontFamily, 'Plus Jakarta Sans');
  });
}
