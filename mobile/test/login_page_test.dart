import 'dart:async';
import 'dart:convert';

import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

import 'package:akseskelas_mobile/auth_session.dart';
import 'package:akseskelas_mobile/main.dart';

class _MemoryTokenStore implements AuthTokenStore {
  String? value;

  @override
  Future<void> delete() async => value = null;

  @override
  Future<String?> read() async => value;

  @override
  Future<void> write(String token) async => value = token;
}

void main() {
  Future<void> enterCredentials(WidgetTester tester) async {
    await tester.enterText(
      find.byType(TextFormField).at(0),
      'siswa@example.test',
    );
    await tester.enterText(find.byType(TextFormField).at(1), 'kata-sandi-uji');
  }

  Future<void> showLogin(
    WidgetTester tester, {
    required http.Client client,
    _MemoryTokenStore? tokenStore,
    Size viewport = const Size(390, 844),
  }) async {
    tester.view.physicalSize = viewport;
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    await tester.pumpWidget(
      MaterialApp(
        home: LoginPage(
          client: client,
          tokenStore: tokenStore ?? _MemoryTokenStore(),
        ),
      ),
    );
    await tester.pumpAndSettle();
  }

  testWidgets('validates empty email and password locally', (tester) async {
    await showLogin(
      tester,
      client: MockClient((_) async => http.Response('', 500)),
    );

    await tester.ensureVisible(find.text('Masuk'));
    await tester.tap(find.text('Masuk'));
    await tester.pump();

    expect(find.text('Email wajib diisi.'), findsOneWidget);
    expect(find.text('Kata sandi wajib diisi.'), findsOneWidget);
  });

  testWidgets('rejects an invalid email format', (tester) async {
    await showLogin(
      tester,
      client: MockClient((_) async => http.Response('', 500)),
    );
    await tester.enterText(
      find.byType(TextFormField).at(0),
      'email-tidak-valid',
    );
    await tester.enterText(find.byType(TextFormField).at(1), 'kata-sandi-uji');

    await tester.ensureVisible(find.text('Masuk'));
    await tester.tap(find.text('Masuk'));
    await tester.pump();

    expect(find.text('Masukkan alamat email yang valid.'), findsOneWidget);
  });

  testWidgets('password visibility toggle has a semantic tooltip', (
    tester,
  ) async {
    await showLogin(
      tester,
      client: MockClient((_) async => http.Response('', 500)),
    );
    final passwordInput = find.descendant(
      of: find.byType(TextFormField).at(1),
      matching: find.byType(EditableText),
    );
    expect(tester.widget<EditableText>(passwordInput).obscureText, isTrue);

    await tester.tap(find.byTooltip('Tampilkan kata sandi'));
    await tester.pump();

    expect(tester.widget<EditableText>(passwordInput).obscureText, isFalse);
    expect(find.byTooltip('Sembunyikan kata sandi'), findsOneWidget);
  });

  testWidgets('remember me stores a successful login token', (tester) async {
    final store = _MemoryTokenStore();
    final client = MockClient((request) async {
      expect(request.url.path, '/api/login');
      return http.Response(
        '{"user":{"id":1,"name":"Guru Uji","email":"guru@example.test","roles":[{"slug":"teacher"}]},"token":"issued-test-token"}',
        200,
        headers: {'content-type': 'application/json'},
      );
    });
    await showLogin(tester, client: client, tokenStore: store);
    await enterCredentials(tester);

    await tester.ensureVisible(find.text('Masuk'));
    await tester.tap(find.text('Masuk'));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 100));

    expect(store.value, 'issued-test-token');
    expect(find.byKey(const ValueKey('teacher-workspace')), findsOneWidget);
  });

  testWidgets('admin enrollment verifies before secure token storage', (
    tester,
  ) async {
    final store = _MemoryTokenStore();
    final requests = <String>[];
    final client = MockClient((request) async {
      requests.add(request.url.path);
      if (request.url.path == '/api/login') {
        return http.Response(
          '{"challenge_id":"challenge-id-1234567890123456789012345678901234567890123456789012345678901234","purpose":"enroll"}',
          202,
        );
      }
      if (request.url.path == '/api/login/mfa/enrollment') {
        return http.Response('{"data":{"secret":"TESTSECRET"}}', 200);
      }
      if (request.url.path == '/api/login/mfa/verify') {
        expect(jsonDecode(request.body)['code'], '123456');
        return http.Response(
          '{"data":{"user":{"id":1,"name":"Admin Uji","email":"admin@example.test","roles":[{"slug":"admin"}]},"token":"verified-admin-token","recovery_codes":["ABCD-EFGH-IJKL-MNOP"]}}',
          200,
        );
      }
      return http.Response('{}', 404);
    });

    await showLogin(tester, client: client, tokenStore: store);
    await enterCredentials(tester);
    await tester.ensureVisible(find.text('Masuk'));
    await tester.tap(find.text('Masuk'));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 350));

    expect(find.text('TESTSECRET'), findsOneWidget);
    await tester.enterText(
      find.descendant(
        of: find.byType(AlertDialog).first,
        matching: find.byType(TextField),
      ),
      '123456',
    );
    await tester.tap(find.text('Verifikasi'));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 350));
    expect(find.text('ABCD-EFGH-IJKL-MNOP'), findsOneWidget);
    await tester.tap(find.text('Saya sudah menyimpan'));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 350));

    expect(requests, contains('/api/login/mfa/verify'));
    expect(store.value, 'verified-admin-token');
    expect(find.byKey(const ValueKey('admin-workspace')), findsOneWidget);
  });

  testWidgets('shows loading then a clear authentication error', (
    tester,
  ) async {
    final response = Completer<http.Response>();
    final client = MockClient((_) => response.future);
    await showLogin(tester, client: client);
    await enterCredentials(tester);

    await tester.ensureVisible(find.text('Masuk'));
    await tester.tap(find.text('Masuk'));
    await tester.pump();
    expect(find.text('Memproses...'), findsOneWidget);

    response.complete(http.Response('', 401));
    await tester.pumpAndSettle();
    expect(find.text('Email atau kata sandi tidak sesuai.'), findsOneWidget);
  });

  testWidgets('login layout fits common and short mobile viewports', (
    tester,
  ) async {
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetViewInsets);
    tester.view.devicePixelRatio = 1;

    for (final size in [
      const Size(360, 800),
      const Size(390, 844),
      const Size(412, 915),
      const Size(360, 640),
    ]) {
      tester.view.physicalSize = size;
      await showLogin(
        tester,
        client: MockClient((_) async => http.Response('', 401)),
        viewport: size,
      );
      expect(tester.takeException(), isNull, reason: 'Viewport: $size');

      tester.view.viewInsets = const FakeViewPadding(bottom: 300);
      await tester.pump();
      expect(tester.takeException(), isNull, reason: 'Keyboard at $size');
      expect(find.text('Masuk ke AksesKelas'), findsOneWidget);
      tester.view.resetViewInsets();
    }
  });

  testWidgets('captures the mobile login preview at 390 by 844', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    await tester.pumpWidget(
      MaterialApp(
        home: RepaintBoundary(
          key: const ValueKey('login-preview'),
          child: LoginPage(
            client: MockClient((_) async => http.Response('', 401)),
            tokenStore: _MemoryTokenStore(),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();

    await expectLater(
      find.byKey(const ValueKey('login-preview')),
      matchesGoldenFile('goldens/login_page_390x844.png'),
    );
  });
}
