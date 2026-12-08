import 'package:flutter/services.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:material_ui/material_ui.dart';

import 'app_icon.dart';

/// Persists and broadcasts the user's light/dark theme preference across the app.
class AppThemeController extends ChangeNotifier {
  AppThemeController({FlutterSecureStorage? storage})
    : _storage = storage ?? const FlutterSecureStorage();

  static const _storageKey = 'ak_theme';

  final FlutterSecureStorage _storage;
  ThemeMode _mode = ThemeMode.light;

  ThemeMode get mode => _mode;
  bool get isDark => _mode == ThemeMode.dark;

  Future<void> load() async {
    try {
      final raw = await _storage.read(key: _storageKey);
      if (raw == 'dark' && _mode != ThemeMode.dark) {
        _mode = ThemeMode.dark;
        notifyListeners();
      } else if (raw == 'light' && _mode != ThemeMode.light) {
        _mode = ThemeMode.light;
        notifyListeners();
      }
    } on PlatformException {
      // Ignore storage errors in restricted or headless environments.
    } on MissingPluginException {
      // Ignore in widget tests without secure storage bindings.
    }
  }

  Future<void> setMode(ThemeMode nextMode) async {
    if (_mode == nextMode) return;
    _mode = nextMode;
    notifyListeners();
    try {
      await _storage.write(
        key: _storageKey,
        value: nextMode == ThemeMode.dark ? 'dark' : 'light',
      );
    } on PlatformException {
      // Keep runtime state even if persistence fails.
    } on MissingPluginException {
      // Ignore in widget tests without secure storage bindings.
    }
  }

  Future<void> toggle() =>
      setMode(isDark ? ThemeMode.light : ThemeMode.dark);
}

class AppThemeScope extends InheritedNotifier<AppThemeController> {
  const AppThemeScope({
    required AppThemeController controller,
    required super.child,
    super.key,
  }) : super(notifier: controller);

  static AppThemeController? maybeOf(BuildContext context) => context
      .dependOnInheritedWidgetOfExactType<AppThemeScope>()
      ?.notifier;
}

/// Accessible light/dark mode toggle button that adapts to the active theme.
class ThemeToggleButton extends StatelessWidget {
  const ThemeToggleButton({super.key, this.color});

  final Color? color;

  @override
  Widget build(BuildContext context) {
    final controller = AppThemeScope.maybeOf(context);
    if (controller == null) return const SizedBox.shrink();

    final isDark = controller.isDark;
    final label = isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap';

    return Semantics(
      button: true,
      toggled: isDark,
      label: label,
      child: IconButton(
        onPressed: controller.toggle,
        tooltip: isDark ? 'Mode terang' : 'Mode gelap',
        constraints: const BoxConstraints(minWidth: 48, minHeight: 48),
        icon: AppIcon(
          name: isDark ? AppIconName.sun : AppIconName.moon,
          color: color ?? Theme.of(context).colorScheme.onSurfaceVariant,
        ),
      ),
    );
  }
}
