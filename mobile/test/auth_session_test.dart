import 'dart:async';
import 'dart:io';

import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

import 'package:akseskelas_mobile/auth_session.dart';
import 'package:akseskelas_mobile/main.dart';
import 'package:akseskelas_mobile/student_my_class_page.dart';

class MemoryTokenStore implements AuthTokenStore {
  MemoryTokenStore([this.value]);

  String? value;

  @override
  Future<void> delete() async => value = null;

  @override
  Future<String?> read() async => value;

  @override
  Future<void> write(String token) async => value = token;
}

void main() {
  const apiBaseUrl = 'http://localhost/api';
  const savedToken = 'test-token-value';
  const profile =
      '{"user":{"id":1,"name":"Pengguna Uji","email":"user@example.test","roles":[{"slug":"admin"}]}}';

  test(
    'restore accepts the server profile and sends the saved Bearer token',
    () async {
      final store = MemoryTokenStore(savedToken);
      final client = MockClient((request) async {
        expect(request.url.path, '/api/user');
        expect(request.headers['Authorization'], 'Bearer $savedToken');
        return http.Response(profile, 200);
      });
      final session = AuthSessionManager(
        apiBaseUrl: apiBaseUrl,
        tokenStore: store,
        client: client,
      );

      final result = await session.restore();

      expect(result.status, SessionRestoreStatus.restored);
      expect(result.role, 'admin');
      expect(result.token, savedToken);
      expect(store.value, savedToken);
    },
  );

  test('401 and 403 clear an expired or inactive saved session', () async {
    for (final status in [401, 403]) {
      final store = MemoryTokenStore(savedToken);
      final session = AuthSessionManager(
        apiBaseUrl: apiBaseUrl,
        tokenStore: store,
        client: MockClient((_) async => http.Response('', status)),
      );

      final result = await session.restore();

      expect(result.status, SessionRestoreStatus.expired);
      expect(store.value, isNull);
    }
  });

  test(
    'offline, timeout, and server errors preserve the stored token',
    () async {
      final offlineStore = MemoryTokenStore(savedToken);
      final offlineSession = AuthSessionManager(
        apiBaseUrl: apiBaseUrl,
        tokenStore: offlineStore,
        client: MockClient((_) async => throw const SocketException('offline')),
      );
      expect(
        (await offlineSession.restore()).status,
        SessionRestoreStatus.offline,
      );
      expect(offlineStore.value, savedToken);

      final timeoutStore = MemoryTokenStore(savedToken);
      final pendingResponse = Completer<http.Response>();
      final timeoutSession = AuthSessionManager(
        apiBaseUrl: apiBaseUrl,
        tokenStore: timeoutStore,
        client: MockClient((_) => pendingResponse.future),
        requestTimeout: const Duration(milliseconds: 1),
      );
      expect(
        (await timeoutSession.restore()).status,
        SessionRestoreStatus.timeout,
      );
      expect(timeoutStore.value, savedToken);

      final serverStore = MemoryTokenStore(savedToken);
      final serverSession = AuthSessionManager(
        apiBaseUrl: apiBaseUrl,
        tokenStore: serverStore,
        client: MockClient((_) async => http.Response('', 503)),
      );
      expect(
        (await serverSession.restore()).status,
        SessionRestoreStatus.serverError,
      );
      expect(serverStore.value, savedToken);
    },
  );

  test(
    'logout revokes the bearer token and always removes local storage',
    () async {
      final store = MemoryTokenStore(savedToken);
      final client = MockClient((request) async {
        expect(request.url.path, '/api/logout');
        expect(request.headers['Authorization'], 'Bearer $savedToken');
        return http.Response('', 200);
      });
      final session = AuthSessionManager(
        apiBaseUrl: apiBaseUrl,
        tokenStore: store,
        client: client,
      );

      expect(await session.logout(savedToken), isTrue);
      expect(store.value, isNull);
    },
  );

  test(
    'secure token store uses Flutter Secure Storage read write and delete',
    () async {
      final methods = <String>[];
      TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
          .setMockMethodCallHandler(
            const MethodChannel('plugins.it_nomads.com/flutter_secure_storage'),
            (call) async {
              methods.add(call.method);
              return call.method == 'read' ? savedToken : null;
            },
          );
      addTearDown(() {
        TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
            .setMockMethodCallHandler(
              const MethodChannel(
                'plugins.it_nomads.com/flutter_secure_storage',
              ),
              null,
            );
      });

      const store = FlutterSecureAuthTokenStore();
      expect(await store.read(), savedToken);
      await store.write(savedToken);
      await store.delete();
      expect(methods, ['read', 'write', 'delete']);
    },
  );

  testWidgets('LoginPage restores a valid saved session', (tester) async {
    final store = MemoryTokenStore(savedToken);
    final client = MockClient((request) async {
      expect(request.url.path, '/api/user');
      return http.Response(profile, 200);
    });

    await tester.pumpWidget(
      MaterialApp(
        home: LoginPage(client: client, tokenStore: store),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Autentikasi Admin Berhasil'), findsOneWidget);
    expect(store.value, savedToken);
  });

  testWidgets('LoginPage clears an expired session and shows the login form', (
    tester,
  ) async {
    final store = MemoryTokenStore(savedToken);
    final client = MockClient((request) async {
      expect(request.url.path, '/api/user');
      return http.Response('', 401);
    });

    await tester.pumpWidget(
      MaterialApp(
        home: LoginPage(client: client, tokenStore: store),
      ),
    );
    await tester.pumpAndSettle();

    expect(store.value, isNull);
    expect(find.text('Masuk ke AksesKelas'), findsOneWidget);
    expect(find.textContaining('Sesi telah berakhir'), findsOneWidget);
  });

  testWidgets(
    'Kelas Saya forwards expired authorization to the session owner',
    (tester) async {
      var expiredSessionCount = 0;
      final client = MockClient((_) async => http.Response('', 401));

      await tester.pumpWidget(
        MaterialApp(
          home: StudentMyClassPage(
            token: savedToken,
            endpoint: Uri.parse('$apiBaseUrl/student/my-class'),
            illustration: Uri.parse('http://localhost/image.png'),
            onMaterials: () {},
            client: client,
            onSessionInvalid: () async {
              expiredSessionCount++;
            },
          ),
        ),
      );
      await tester.pump();
      await tester.pump(const Duration(milliseconds: 100));

      expect(expiredSessionCount, 1);
    },
  );
}
