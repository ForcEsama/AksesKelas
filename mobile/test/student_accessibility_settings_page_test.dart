import 'dart:convert';
import 'dart:async';

import 'package:akseskelas_mobile/accessibility_preferences.dart';
import 'package:akseskelas_mobile/student_accessibility_settings_page.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

const _endpoint =
    'https://e2e.example.test/api/student/accessibility-preferences';
const _resetEndpoint =
    'https://e2e.example.test/api/student/accessibility-preferences/reset';

Map<String, dynamic> _payload({
  String fontSize = 'default',
  String fontFamily = 'poppins',
  String contrast = 'standard',
  String lineSpacing = 'normal',
  String paragraphSpacing = 'normal',
  String materialFormat = 'automatic',
  double audioSpeed = 1,
}) => {
  'message': 'ok',
  'data': {
    'font_size': fontSize,
    'font_family': fontFamily,
    'contrast_mode': contrast,
    'line_spacing': lineSpacing,
    'paragraph_spacing': paragraphSpacing,
    'preferred_material_format': materialFormat,
    'audio_playback_speed': audioSpeed,
  },
};

void main() {
  test('model applies server defaults and parses numeric values', () {
    final preferences = AccessibilityPreferences.fromJson({
      ...accessibilityPreferenceDefaults,
      'audio_playback_speed': 1.5,
    });

    expect(preferences.fontSize, 'default');
    expect(preferences.audioPlaybackSpeed, 1.5);
    expect(preferences.toJson().keys, accessibilityPreferenceDefaults.keys);
  });

  testWidgets('loads preferences using authenticated API request', (
    tester,
  ) async {
    var requestCount = 0;
    final client = MockClient((request) async {
      requestCount++;
      expect(request.method, 'GET');
      expect(request.url.toString(), _endpoint);
      expect(request.headers['authorization'], 'Bearer test-session');
      return http.Response(jsonEncode(_payload(fontSize: 'large')), 200);
    });

    await tester.pumpWidget(_app(client));
    await tester.pumpAndSettle();

    expect(requestCount, 1);
    expect(find.text('Pengaturan Aksesibilitas'), findsOneWidget);
    await tester.drag(find.byType(ListView).first, const Offset(0, -1200));
    await tester.pumpAndSettle();
    expect(find.text('Pengenalan Pecahan'), findsOneWidget);
    await tester.drag(find.byType(ListView).first, const Offset(0, 1200));
    await tester.pumpAndSettle();
    expect(find.text('Besar'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('saves all selected preferences and adopts server response', (
    tester,
  ) async {
    http.Request? patchRequest;
    final client = MockClient((request) async {
      if (request.method == 'GET') {
        return http.Response(jsonEncode(_payload()), 200);
      }
      patchRequest = request;
      return http.Response(
        jsonEncode(_payload(fontSize: 'large', contrast: 'high')),
        200,
      );
    });

    await tester.pumpWidget(_app(client));
    await tester.pumpAndSettle();
    await tester.tap(find.byType(DropdownButtonFormField<String>).first);
    await tester.pumpAndSettle();
    await tester.tap(find.text('Besar').last);
    await tester.pumpAndSettle();
    await tester.tap(find.text('Simpan pengaturan'));
    await tester.pumpAndSettle();

    expect(patchRequest?.method, 'PATCH');
    expect(patchRequest?.url.toString(), _endpoint);
    expect(patchRequest?.headers['authorization'], 'Bearer test-session');
    final payload = jsonDecode(patchRequest!.body) as Map<String, dynamic>;
    expect(payload.keys.toSet(), accessibilityPreferenceDefaults.keys.toSet());
    expect(payload['font_size'], 'large');
    expect(
      find.text('Pengaturan aksesibilitas berhasil disimpan.'),
      findsOneWidget,
    );
    expect(tester.takeException(), isNull);
  });

  testWidgets('API error is visible and is not reported as successful save', (
    tester,
  ) async {
    final client = MockClient((request) async {
      if (request.method == 'GET') {
        return http.Response(jsonEncode(_payload()), 200);
      }
      return http.Response(
        jsonEncode({'message': 'Periksa kembali pilihan Anda.'}),
        422,
      );
    });

    await tester.pumpWidget(_app(client));
    await tester.pumpAndSettle();
    await tester.tap(find.byType(DropdownButtonFormField<String>).first);
    await tester.pumpAndSettle();
    await tester.tap(find.text('Besar').last);
    await tester.pumpAndSettle();
    await tester.tap(find.text('Simpan pengaturan'));
    await tester.pumpAndSettle();

    expect(find.text('Periksa kembali pilihan Anda.'), findsOneWidget);
    expect(
      find.text('Pengaturan aksesibilitas berhasil disimpan.'),
      findsNothing,
    );
    expect(tester.takeException(), isNull);
  });

  testWidgets('reset requires confirmation and then adopts server defaults', (
    tester,
  ) async {
    var resetCalls = 0;
    final client = MockClient((request) async {
      if (request.method == 'GET') {
        return http.Response(jsonEncode(_payload(fontSize: 'large')), 200);
      }
      resetCalls++;
      expect(request.method, 'POST');
      expect(request.url.toString(), _resetEndpoint);
      return http.Response(jsonEncode(_payload()), 200);
    });

    await tester.pumpWidget(_app(client));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Atur ulang'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Batal'));
    await tester.pumpAndSettle();
    expect(resetCalls, 0);

    await tester.tap(find.text('Atur ulang'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Atur ulang').last);
    await tester.pumpAndSettle();
    expect(resetCalls, 1);
    expect(find.text('Pengaturan dikembalikan ke nilai awal.'), findsOneWidget);
    expect(find.text('Normal'), findsWidgets);
  });

  testWidgets('401 invokes existing session invalidation callback', (
    tester,
  ) async {
    var invalidated = false;
    final client = MockClient((_) async => http.Response('{}', 401));

    await tester.pumpWidget(
      _app(client, onSessionInvalid: () async => invalidated = true),
    );
    await tester.pumpAndSettle();

    expect(invalidated, isTrue);
    expect(tester.takeException(), isNull);
  });

  testWidgets('account switching ignores a stale preference response', (
    tester,
  ) async {
    final firstResponse = Completer<http.Response>();
    final activeToken = ValueNotifier('first-session');
    addTearDown(activeToken.dispose);
    final client = MockClient((request) {
      if (request.headers['authorization'] == 'Bearer first-session') {
        return firstResponse.future;
      }
      expect(request.headers['authorization'], 'Bearer second-session');
      return Future.value(
        http.Response(jsonEncode(_payload(fontSize: 'larger')), 200),
      );
    });

    await tester.pumpWidget(
      MaterialApp(
        home: ValueListenableBuilder<String>(
          valueListenable: activeToken,
          builder: (context, token, _) => StudentAccessibilitySettingsPage(
            token: token,
            preferencesEndpoint: Uri.parse(_endpoint),
            resetEndpoint: Uri.parse(_resetEndpoint),
            onHome: () {},
            onClass: () {},
            onMaterials: () {},
            onLogout: () async {},
            client: client,
          ),
        ),
      ),
    );
    await tester.pump();
    activeToken.value = 'second-session';
    await tester.pumpAndSettle();

    expect(find.text('Ekstra besar'), findsOneWidget);
    firstResponse.complete(
      http.Response(jsonEncode(_payload(fontSize: 'default')), 200),
    );
    await tester.pumpAndSettle();
    expect(find.text('Ekstra besar'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('live preview reflects an unsaved font-size draft', (
    tester,
  ) async {
    final client = MockClient(
      (_) async => http.Response(jsonEncode(_payload()), 200),
    );
    await tester.pumpWidget(_app(client));
    await tester.pumpAndSettle();

    await tester.drag(find.byType(ListView).first, const Offset(0, -1200));
    await tester.pumpAndSettle();
    final previewTitle = tester.widget<Text>(find.text('Pengenalan Pecahan'));
    expect(previewTitle.style?.fontSize, 18);

    await tester.drag(find.byType(ListView).first, const Offset(0, 1200));
    await tester.pumpAndSettle();
    await tester.tap(find.byType(DropdownButtonFormField<String>).first);
    await tester.pumpAndSettle();
    await tester.tap(find.text('Besar').last);
    await tester.pumpAndSettle();
    await tester.drag(find.byType(ListView).first, const Offset(0, -1200));
    await tester.pumpAndSettle();

    final updatedTitle = tester.widget<Text>(find.text('Pengenalan Pecahan'));
    expect(updatedTitle.style?.fontSize, 22.5);
    expect(find.text('Perubahan belum disimpan'), findsNothing);
    expect(tester.takeException(), isNull);
  });

  testWidgets('layout fits supported phone widths without overflow', (
    tester,
  ) async {
    final client = MockClient(
      (_) async => http.Response(jsonEncode(_payload()), 200),
    );
    for (final size in [
      const Size(360, 800),
      const Size(390, 844),
      const Size(411, 914),
    ]) {
      tester.view.physicalSize = size;
      tester.view.devicePixelRatio = 1;
      await tester.pumpWidget(_app(client));
      await tester.pumpAndSettle();
      expect(tester.takeException(), isNull, reason: '$size');
    }
    addTearDown(tester.view.resetPhysicalSize);
  });
}

Widget _app(http.Client client, {Future<void> Function()? onSessionInvalid}) =>
    MaterialApp(
      home: StudentAccessibilitySettingsPage(
        token: 'test-session',
        preferencesEndpoint: Uri.parse(_endpoint),
        resetEndpoint: Uri.parse(_resetEndpoint),
        onHome: () {},
        onClass: () {},
        onMaterials: () {},
        onLogout: () async {},
        onSessionInvalid: onSessionInvalid,
        client: client,
      ),
    );
