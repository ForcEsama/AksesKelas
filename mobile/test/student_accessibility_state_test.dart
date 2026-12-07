import 'dart:async';
import 'dart:convert';

import 'package:akseskelas_mobile/accessibility_preferences.dart';
import 'package:akseskelas_mobile/student_accessibility_state.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:material_ui/material_ui.dart';

const _preferencesUri =
    'https://e2e.example.test/api/student/accessibility-preferences';
const _resetUri = '$_preferencesUri/reset';

Map<String, dynamic> _response({
  String size = 'default',
  String family = 'poppins',
  String contrast = 'standard',
  String lineSpacing = 'normal',
  String paragraphSpacing = 'normal',
}) => {
  'message': 'ok',
  'data': {
    ...accessibilityPreferenceDefaults,
    'font_size': size,
    'font_family': family,
    'contrast_mode': contrast,
    'line_spacing': lineSpacing,
    'paragraph_spacing': paragraphSpacing,
  },
};

void main() {
  test('mobile defaults serialize the shared seven-field contract', () {
    expect(AccessibilityPreferences.defaults().toJson(), {
      'font_size': 'default',
      'font_family': 'poppins',
      'contrast_mode': 'standard',
      'line_spacing': 'normal',
      'paragraph_spacing': 'normal',
      'preferred_material_format': 'automatic',
      'audio_playback_speed': 1.0,
    });
    expect(
      AccessibilityPreferences.fromJson({
        ...accessibilityPreferenceDefaults,
        'audio_playback_speed': 1.25,
      }).toJson()['audio_playback_speed'],
      1.25,
    );
  });

  test('confirmed values are account scoped and clear on logout', () async {
    final client = MockClient((request) async {
      expect(request.headers['authorization'], isNotEmpty);
      return http.Response(
        jsonEncode(
          _response(
            size: request.headers['authorization']!.endsWith('b')
                ? 'larger'
                : 'large',
          ),
        ),
        200,
      );
    });
    final state = StudentAccessibilityState(
      repository: AccessibilityPreferencesRepository(client: client),
    );
    addTearDown(() {
      state.dispose();
      client.close();
    });

    await state.activate(
      accountKey: 'student-a',
      endpoint: Uri.parse(_preferencesUri),
      resetEndpoint: Uri.parse(_resetUri),
      token: 'token-a',
    );
    expect(state.preferences.fontSize, 'large');

    await state.activate(
      accountKey: 'student-b',
      endpoint: Uri.parse(_preferencesUri),
      resetEndpoint: Uri.parse(_resetUri),
      token: 'token-b',
    );
    expect(state.preferences.fontSize, 'larger');
    state.clear();
    expect(state.hasConfirmedPreferences, isFalse);
    expect(state.preferences.fontSize, 'default');
  });

  test(
    'late response from a previous account cannot replace current state',
    () async {
      final firstResponse = Completer<http.Response>();
      var call = 0;
      final client = MockClient((_) {
        call++;
        return call == 1
            ? firstResponse.future
            : Future.value(
                http.Response(jsonEncode(_response(size: 'larger')), 200),
              );
      });
      final state = StudentAccessibilityState(
        repository: AccessibilityPreferencesRepository(client: client),
      );
      addTearDown(() {
        state.dispose();
        client.close();
      });

      final first = state.activate(
        accountKey: 'student-a',
        endpoint: Uri.parse(_preferencesUri),
        resetEndpoint: Uri.parse(_resetUri),
        token: 'token-a',
      );
      await Future<void>.delayed(Duration.zero);
      await state.activate(
        accountKey: 'student-b',
        endpoint: Uri.parse(_preferencesUri),
        resetEndpoint: Uri.parse(_resetUri),
        token: 'token-b',
      );
      firstResponse.complete(
        http.Response(jsonEncode(_response(size: 'large')), 200),
      );
      await first;
      expect(state.preferences.fontSize, 'larger');
    },
  );

  test('save and reset publish only server-confirmed values', () async {
    final client = MockClient((request) async {
      if (request.method == 'GET') {
        return http.Response(jsonEncode(_response()), 200);
      }
      if (request.method == 'PATCH') {
        expect(request.url.toString(), _preferencesUri);
        return http.Response(jsonEncode(_response(size: 'larger')), 200);
      }
      expect(request.method, 'POST');
      expect(request.url.toString(), _resetUri);
      return http.Response(jsonEncode(_response()), 200);
    });
    final state = StudentAccessibilityState(
      repository: AccessibilityPreferencesRepository(client: client),
    );
    addTearDown(() {
      state.dispose();
      client.close();
    });
    await state.activate(
      accountKey: 'student-a',
      endpoint: Uri.parse(_preferencesUri),
      resetEndpoint: Uri.parse(_resetUri),
      token: 'token-a',
    );

    await state.update(state.preferences.copyWith(fontSize: 'large'));
    expect(state.preferences.fontSize, 'larger');
    await state.reset();
    expect(state.preferences.fontSize, 'default');
  });

  test('save sends only fields changed from the confirmed snapshot', () async {
    var current = {...accessibilityPreferenceDefaults, 'font_size': 'large'};
    final client = MockClient((request) async {
      if (request.method == 'GET') {
        return http.Response(jsonEncode({'data': current}), 200);
      }
      final payload = jsonDecode(request.body) as Map<String, dynamic>;
      expect(payload, {'audio_playback_speed': 1.25});
      current = {
        ...current,
        'font_size': 'larger',
        'audio_playback_speed': 1.25,
      };
      return http.Response(jsonEncode({'data': current}), 200);
    });
    final state = StudentAccessibilityState(
      repository: AccessibilityPreferencesRepository(client: client),
    );
    addTearDown(() {
      state.dispose();
      client.close();
    });
    await state.activate(
      accountKey: 'student-a',
      endpoint: Uri.parse(_preferencesUri),
      resetEndpoint: Uri.parse(_resetUri),
      token: 'token-a',
    );

    await state.update(state.preferences.copyWith(audioPlaybackSpeed: 1.25));

    expect(state.preferences.fontSize, 'larger');
    expect(state.preferences.audioPlaybackSpeed, 1.25);
  });

  testWidgets('student presentation composes app scaling with system scaling', (
    tester,
  ) async {
    final client = MockClient(
      (_) async => http.Response(
        jsonEncode(
          _response(
            size: 'large',
            family: 'system',
            contrast: 'high',
            lineSpacing: 'wide',
            paragraphSpacing: 'wide',
          ),
        ),
        200,
      ),
    );
    final state = StudentAccessibilityState(
      repository: AccessibilityPreferencesRepository(client: client),
    );
    await state.activate(
      accountKey: 'student-a',
      endpoint: Uri.parse(_preferencesUri),
      resetEndpoint: Uri.parse(_resetUri),
      token: 'token-a',
    );
    await tester.pumpWidget(
      MaterialApp(
        home: StudentAccessibilityPresentation(
          state: state,
          child: const Scaffold(body: Text('Konten siswa')),
        ),
      ),
    );
    expect(tester.takeException(), isNull);
    expect(find.text('Konten siswa'), findsOneWidget);
    expect(
      MediaQuery.textScalerOf(tester.element(find.text('Konten siswa')))
          .scale(16),
      20,
    );
    final contentContext = tester.element(find.text('Konten siswa'));
    expect(
      Theme.of(contentContext).colorScheme.primary,
      const Color(0xff053f5c),
    );
    expect(Theme.of(contentContext).colorScheme.onSurface, Colors.black);
    expect(DefaultTextStyle.of(contentContext).style.color, Colors.black);
    expect(DefaultTextStyle.of(contentContext).style.fontFamily, 'Roboto');
    expect(DefaultTextStyle.of(contentContext).style.height, 2.0);
    await tester.pumpWidget(const MaterialApp(home: SizedBox.shrink()));
    state.dispose();
    client.close();
  });
}
