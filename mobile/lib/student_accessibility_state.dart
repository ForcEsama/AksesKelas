import 'dart:async';

import 'package:material_ui/material_ui.dart';

import 'accessibility_preferences.dart';
import 'app_theme.dart';

/// Holds server-confirmed preferences only for the currently authenticated student.
class StudentAccessibilityState extends ChangeNotifier {
  StudentAccessibilityState({required this.repository, this.onUnauthenticated});

  final AccessibilityPreferencesRepository repository;
  final Future<void> Function()? onUnauthenticated;
  AccessibilityPreferences _preferences = AccessibilityPreferences.defaults();
  String? _accountKey;
  Uri? _endpoint;
  Uri? _resetEndpoint;
  String? _token;
  bool _loading = false;
  bool _confirmedLoaded = false;
  String? _error;
  int _generation = 0;
  Future<AccessibilityPreferences>? _refreshTask;

  AccessibilityPreferences get preferences => _preferences;
  bool get loading => _loading;
  String? get error => _error;
  bool get hasConfirmedPreferences => _accountKey != null && _confirmedLoaded;

  /// Starts an isolated preference session and ignores responses from old sessions.
  Future<void> activate({
    required String accountKey,
    required Uri endpoint,
    required Uri resetEndpoint,
    required String token,
  }) async {
    if (_accountKey == accountKey && _token == token) return;
    _generation++;
    _refreshTask = null;
    _accountKey = accountKey;
    _endpoint = endpoint;
    _resetEndpoint = resetEndpoint;
    _token = token;
    _preferences = AccessibilityPreferences.defaults();
    _confirmedLoaded = false;
    _error = null;
    _loading = true;
    notifyListeners();
    try {
      await refresh();
    } catch (_) {
      // Keep defaults available; callers can retry through the settings page.
    }
  }

  Future<AccessibilityPreferences> refresh() {
    final pending = _refreshTask;
    if (pending != null) return pending;
    final task = _performRefresh();
    _refreshTask = task;
    task.then(
      (_) {
        if (identical(_refreshTask, task)) _refreshTask = null;
      },
      onError: (Object _) {
        if (identical(_refreshTask, task)) _refreshTask = null;
      },
    );
    return task;
  }

  Future<AccessibilityPreferences> _performRefresh() async {
    final endpoint = _endpoint;
    final token = _token;
    final accountKey = _accountKey;
    if (endpoint == null || token == null || accountKey == null) {
      return _preferences;
    }
    final generation = _generation;
    _loading = true;
    _error = null;
    notifyListeners();
    try {
      final confirmed = await repository.fetch(endpoint, token);
      if (!_isCurrent(generation, accountKey)) return _preferences;
      _preferences = confirmed;
      _confirmedLoaded = true;
      _loading = false;
      _error = null;
      notifyListeners();
      return confirmed;
    } catch (error) {
      if (!_isCurrent(generation, accountKey)) return _preferences;
      _loading = false;
      _error = accessibilityNetworkMessage(error);
      notifyListeners();
      if (error is AccessibilityPreferencesApiException &&
          error.statusCode == 401 &&
          onUnauthenticated != null) {
        unawaited(onUnauthenticated!());
      }
      rethrow;
    }
  }

  Future<AccessibilityPreferences> update(AccessibilityPreferences draft) =>
      _write(
        (endpoint, token) =>
            repository.update(endpoint, token, draft, baseline: _preferences),
      );

  Future<AccessibilityPreferences> reset() {
    final endpoint = _resetEndpoint;
    if (endpoint == null) throw StateError('Sesi siswa tidak tersedia.');
    return _write((_, token) => repository.reset(endpoint, token));
  }

  Future<AccessibilityPreferences> _write(
    Future<AccessibilityPreferences> Function(Uri endpoint, String token)
    action,
  ) async {
    final endpoint = _endpoint;
    final token = _token;
    final accountKey = _accountKey;
    if (endpoint == null || token == null || accountKey == null) {
      throw StateError('Sesi siswa tidak tersedia.');
    }
    final generation = _generation;
    try {
      final confirmed = await action(endpoint, token);
      if (!_isCurrent(generation, accountKey)) return _preferences;
      _preferences = confirmed;
      _error = null;
      notifyListeners();
      return confirmed;
    } catch (error) {
      if (_isCurrent(generation, accountKey)) {
        _error = accessibilityNetworkMessage(error);
        notifyListeners();
        if (error is AccessibilityPreferencesApiException &&
            error.statusCode == 401 &&
            onUnauthenticated != null) {
          unawaited(onUnauthenticated!());
        }
      }
      rethrow;
    }
  }

  bool _isCurrent(int generation, String accountKey) =>
      generation == _generation && accountKey == _accountKey;

  void clear() {
    _generation++;
    _refreshTask = null;
    _accountKey = null;
    _endpoint = null;
    _resetEndpoint = null;
    _token = null;
    _preferences = AccessibilityPreferences.defaults();
    _confirmedLoaded = false;
    _loading = false;
    _error = null;
    notifyListeners();
  }
}

class StudentAccessibilityScope
    extends InheritedNotifier<StudentAccessibilityState> {
  const StudentAccessibilityScope({
    required StudentAccessibilityState state,
    required super.child,
    super.key,
  }) : super(notifier: state);

  static StudentAccessibilityState of(BuildContext context) {
    final scope = maybeOf(context);
    assert(
      scope != null,
      'StudentAccessibilityScope is required on student screens.',
    );
    return scope!;
  }

  static StudentAccessibilityState? maybeOf(BuildContext context) => context
      .dependOnInheritedWidgetOfExactType<StudentAccessibilityScope>()
      ?.notifier;
}

class _PreferenceTextScaler extends TextScaler {
  const _PreferenceTextScaler(this.systemScaler, this.factor);

  final TextScaler systemScaler;
  final double factor;

  @override
  double get textScaleFactor => systemScaler.scale(14) / 14 * factor;

  @override
  double scale(double fontSize) => systemScaler.scale(fontSize) * factor;

  @override
  bool operator ==(Object other) =>
      other is _PreferenceTextScaler &&
      other.systemScaler == systemScaler &&
      other.factor == factor;

  @override
  int get hashCode => Object.hash(systemScaler, factor);
}

class StudentAccessibilityPresentation extends StatelessWidget {
  const StudentAccessibilityPresentation({
    required this.state,
    required this.child,
    super.key,
  });

  final StudentAccessibilityState state;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: state,
      builder: (context, _) => _buildPresentation(context),
    );
  }

  Widget _buildPresentation(BuildContext context) {
    final preferences = state.preferences;
    final textFactor = switch (preferences.fontSize) {
      'large' => 1.25,
      'larger' => 1.5,
      _ => 1.0,
    };
    final lineHeight = switch (preferences.lineSpacing) {
      'relaxed' => 1.75,
      'wide' => 2.0,
      _ => 1.5,
    };
    final highContrast = preferences.contrastMode == 'high';
    final baseTheme = Theme.of(context);
    final colorScheme = highContrast
        ? const ColorScheme.light(
            primary: Color(0xff053f5c),
            onPrimary: Colors.white,
            secondary: Color(0xff053f5c),
            onSecondary: Colors.white,
            surface: Colors.white,
            onSurface: Colors.black,
            error: Color(0xff8b0000),
            onError: Colors.white,
          )
        : baseTheme.colorScheme;
    final fontFamily = preferences.fontFamily == 'system'
        ? 'Roboto'
        : AksesKelasTheme.fontFamily;
    final baseTextTheme = baseTheme.textTheme.apply(
      fontFamily: fontFamily,
      bodyColor: highContrast ? Colors.black : null,
      displayColor: highContrast ? Colors.black : null,
    );
    TextStyle? withLineHeight(TextStyle? style) =>
        style?.copyWith(height: lineHeight);
    final textTheme = baseTextTheme.copyWith(
      displayLarge: withLineHeight(baseTextTheme.displayLarge),
      displayMedium: withLineHeight(baseTextTheme.displayMedium),
      displaySmall: withLineHeight(baseTextTheme.displaySmall),
      headlineLarge: withLineHeight(baseTextTheme.headlineLarge),
      headlineMedium: withLineHeight(baseTextTheme.headlineMedium),
      headlineSmall: withLineHeight(baseTextTheme.headlineSmall),
      titleLarge: withLineHeight(baseTextTheme.titleLarge),
      titleMedium: withLineHeight(baseTextTheme.titleMedium),
      titleSmall: withLineHeight(baseTextTheme.titleSmall),
      bodyLarge: withLineHeight(baseTextTheme.bodyLarge),
      bodyMedium: withLineHeight(baseTextTheme.bodyMedium),
      bodySmall: withLineHeight(baseTextTheme.bodySmall),
      labelLarge: withLineHeight(baseTextTheme.labelLarge),
      labelMedium: withLineHeight(baseTextTheme.labelMedium),
      labelSmall: withLineHeight(baseTextTheme.labelSmall),
    );
    final theme = baseTheme.copyWith(
      colorScheme: colorScheme,
      scaffoldBackgroundColor: highContrast
          ? Colors.white
          : baseTheme.scaffoldBackgroundColor,
      textTheme: textTheme,
      appBarTheme: baseTheme.appBarTheme.copyWith(
        backgroundColor: highContrast ? Colors.white : null,
        foregroundColor: highContrast ? Colors.black : null,
        titleTextStyle: textTheme.titleLarge?.copyWith(
          color: highContrast ? Colors.black : null,
          fontFamily: fontFamily,
        ),
      ),
      cardTheme: baseTheme.cardTheme.copyWith(
        color: highContrast ? Colors.white : null,
        surfaceTintColor: highContrast ? Colors.white : null,
      ),
      inputDecorationTheme: baseTheme.inputDecorationTheme.copyWith(
        filled: true,
        fillColor: highContrast ? Colors.white : null,
        enabledBorder: highContrast
            ? const OutlineInputBorder(
                borderSide: BorderSide(color: Colors.black, width: 1.5),
              )
            : null,
        focusedBorder: const OutlineInputBorder(
          borderSide: BorderSide(color: AksesKelasColors.brand, width: 2.5),
        ),
      ),
      dividerColor: highContrast ? Colors.black : null,
      focusColor: const Color(0xfff7ad19),
    );
    final systemScaler = MediaQuery.textScalerOf(context);
    final scaler = _PreferenceTextScaler(systemScaler, textFactor);
    return StudentAccessibilityScope(
      state: state,
      child: Theme(
        data: theme,
        child: MediaQuery(
          data: MediaQuery.of(context).copyWith(textScaler: scaler),
          child: DefaultTextStyle.merge(
            style: TextStyle(
              height: lineHeight,
              fontFamily: fontFamily,
              color: highContrast ? Colors.black : null,
            ),
            child: child,
          ),
        ),
      ),
    );
  }
}

class StudentAccessibleParagraphs extends StatelessWidget {
  const StudentAccessibleParagraphs({
    required this.text,
    this.selectable = true,
    super.key,
  });

  final String text;
  final bool selectable;

  @override
  Widget build(BuildContext context) {
    final preferences =
        StudentAccessibilityScope.maybeOf(context)?.preferences ??
        AccessibilityPreferences.defaults();
    final gapFactor = switch (preferences.paragraphSpacing) {
      'relaxed' => 1.0,
      'wide' => 1.5,
      _ => 0.75,
    };
    final style = DefaultTextStyle.of(context).style.copyWith(
      height: switch (preferences.lineSpacing) {
        'relaxed' => 1.75,
        'wide' => 2.0,
        _ => 1.5,
      },
    );
    final paragraphs = text
        .split(RegExp(r'\n\s*\n'))
        .where((part) => part.isNotEmpty);
    final widgets = <Widget>[];
    for (final paragraph in paragraphs) {
      widgets.add(
        selectable
            ? SelectableText(paragraph, style: style)
            : Text(paragraph, style: style),
      );
      widgets.add(SizedBox(height: (style.fontSize ?? 16) * gapFactor));
    }
    if (widgets.isNotEmpty) widgets.removeLast();
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: widgets,
    );
  }
}
