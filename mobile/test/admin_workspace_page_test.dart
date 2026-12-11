import 'dart:convert';

import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

import 'package:akseskelas_mobile/admin_workspace_page.dart';

void main() {
  testWidgets(
    'admin workspace loads real dashboard values and opens student list',
    (tester) async {
      final requests = <String>[];
      final client = MockClient((request) async {
        requests.add(request.url.path);
        expect(request.headers['authorization'], 'Bearer admin-test');
        if (request.url.path.endsWith('/admin/dashboard')) {
          return http.Response(
            jsonEncode({
              'data': {
                'schools': {'total': 1, 'active': 1},
                'users': {'total': 4, 'active': 4},
                'students': {'total': 2, 'active': 2},
                'teachers': {'total': 1, 'active': 1},
                'classes': {'total': 1, 'active': 1},
                'subjects': {'total': 1, 'active': 1},
                'student_placements': {'placed': 2, 'unassigned': 0},
                'teacher_assignments': {'assigned': 1, 'unassigned': 0},
                'academic_years': {'current_by_school': []},
              },
            }),
            200,
          );
        }
        if (request.url.path.endsWith('/admin/students')) {
          return http.Response(
            jsonEncode({
              'data': {'data': [], 'current_page': 1, 'last_page': 1},
            }),
            200,
          );
        }
        return http.Response(jsonEncode({'data': []}), 200);
      });

      await tester.pumpWidget(
        MaterialApp(
          home: AdminWorkspacePage(
            apiBaseUrl: 'http://localhost/api',
            token: 'admin-test',
            user: const {'name': 'Admin Uji'},
            onLogout: () async {},
            onSessionInvalid: () {},
            client: client,
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('Ringkasan sekolah'), findsOneWidget);
      expect(find.text('Siswa aktif'), findsOneWidget);
      expect(find.text('2'), findsWidgets);

      await tester.tap(find.byIcon(Icons.menu));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Siswa').last);
      await tester.pumpAndSettle();

      expect(requests, contains('/api/admin/students'));
      expect(find.text('Siswa'), findsWidgets);
    },
  );

  testWidgets('admin workspace delegates an expired API session', (
    tester,
  ) async {
    var sessionInvalid = false;
    final client = MockClient((_) async => http.Response('{}', 401));

    await tester.pumpWidget(
      MaterialApp(
        home: AdminWorkspacePage(
          apiBaseUrl: 'http://localhost/api',
          token: 'admin-test',
          user: const {},
          onLogout: () async {},
          onSessionInvalid: () => sessionInvalid = true,
          client: client,
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(sessionInvalid, isTrue);
  });

  testWidgets('admin security workspace exposes protected account controls', (
    tester,
  ) async {
    final requests = <String>[];
    final client = MockClient((request) async {
      requests.add(request.url.path);
      if (request.url.path.endsWith('/admin/dashboard')) {
        return http.Response(jsonEncode({'data': {}}), 200);
      }
      if (request.url.path.endsWith('/admin/security/overview')) {
        return http.Response(
          jsonEncode({
            'data': {
              'mfa': {'enabled': true, 'enrolled_at': '2026-12-11T00:00:00Z'},
              'current_session_verified': true,
              'high_impact_actions': {'emergency_content': false},
              'recent_security_events': [],
            },
          }),
          200,
        );
      }
      return http.Response(jsonEncode({'data': []}), 200);
    });

    await tester.pumpWidget(
      MaterialApp(
        home: AdminWorkspacePage(
          apiBaseUrl: 'http://localhost/api',
          token: 'admin-test',
          user: const {'name': 'Admin Uji'},
          onLogout: () async {},
          onSessionInvalid: () {},
          client: client,
        ),
      ),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.byIcon(Icons.menu));
    await tester.pumpAndSettle();
    await tester.scrollUntilVisible(
      find.text('Keamanan akun'),
      240,
      scrollable: find.byType(Scrollable).last,
    );
    await tester.tap(find.text('Keamanan akun').last);
    await tester.pumpAndSettle();
    await tester.pump(const Duration(milliseconds: 100));
    await tester.pumpAndSettle();

    expect(requests, contains('/api/admin/security/overview'));
    expect(
      find.descendant(
        of: find.byType(AppBar),
        matching: find.text('Keamanan akun'),
      ),
      findsOneWidget,
    );
  });

  testWidgets('school configuration submits allowlisted values after step-up', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(1200, 2400);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    final requests = <String>[];
    Map<String, dynamic>? updateBody;
    final client = MockClient((request) async {
      requests.add(request.url.path);
      if (request.url.path.endsWith('/admin/dashboard')) {
        return http.Response(jsonEncode({'data': {}}), 200);
      }
      if (request.url.path.endsWith('/admin/system-config')) {
        return http.Response(
          jsonEncode({
            'data': {
              'schools': [
                {
                  'id': 7,
                  'name': 'Sekolah Uji',
                  'code': 'SU07',
                  'email': null,
                  'phone': null,
                  'address': null,
                  'is_active': true,
                },
              ],
            },
          }),
          200,
        );
      }
      if (request.url.path.endsWith('/admin/security/step-up')) {
        final body = jsonDecode(request.body) as Map<String, dynamic>;
        expect(body['action'], 'admin.system_config.school.update');
        expect(body['target_id'], '7');
        expect(
          (body['parameters'] as Map)['values'],
          containsPair('name', 'Sekolah Baru'),
        );
        return http.Response(
          jsonEncode({
            'data': {'grant': 'one-use-grant'},
          }),
          200,
        );
      }
      if (request.url.path.endsWith('/admin/system-config/schools/7')) {
        updateBody = jsonDecode(request.body) as Map<String, dynamic>;
        return http.Response(
          jsonEncode({
            'data': {
              'school': {'id': 7, 'name': 'Sekolah Baru'},
            },
          }),
          200,
        );
      }
      return http.Response(jsonEncode({'data': []}), 200);
    });

    await tester.pumpWidget(
      MaterialApp(
        home: AdminWorkspacePage(
          apiBaseUrl: 'http://localhost/api',
          token: 'admin-test',
          user: const {},
          onLogout: () async {},
          onSessionInvalid: () {},
          client: client,
        ),
      ),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.byIcon(Icons.menu));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Konfigurasi sistem'));
    await tester.pumpAndSettle();
    await tester.pump(const Duration(milliseconds: 300));
    await tester.pumpAndSettle();

    expect(requests, contains('/api/admin/system-config'));
    expect(find.text('Identitas sekolah'), findsOneWidget);
    await tester.enterText(find.byType(TextFormField).first, 'Sekolah Baru');
    final configurationConfirmation = find.byType(CheckboxListTile).first;
    await tester.ensureVisible(configurationConfirmation);
    await tester.tap(configurationConfirmation);
    await tester.pumpAndSettle();
    expect(
      tester.widget<CheckboxListTile>(configurationConfirmation).value,
      isTrue,
    );
    final saveConfiguration = find.widgetWithText(
      FilledButton,
      'Simpan dengan verifikasi ulang',
    );
    await tester.ensureVisible(saveConfiguration);
    await tester.tap(saveConfiguration);
    await tester.pumpAndSettle();
    final configurationCredentials = find.byType(AlertDialog).last;
    final configurationCredentialFields = find.descendant(
      of: configurationCredentials,
      matching: find.byType(TextField),
    );
    await tester.enterText(
      configurationCredentialFields.at(0),
      'current-password',
    );
    await tester.enterText(configurationCredentialFields.at(1), '123456');
    await tester.tap(
      find.descendant(
        of: configurationCredentials,
        matching: find.text('Lanjutkan'),
      ),
    );
    await tester.pumpAndSettle();

    expect(requests, contains('/api/admin/security/step-up'));
    expect(requests, contains('/api/admin/system-config/schools/7'));
    expect(updateBody, containsPair('confirmed', true));
    expect(updateBody, containsPair('step_up_grant', 'one-use-grant'));
    expect(updateBody, containsPair('name', 'Sekolah Baru'));
  });

  testWidgets(
    'emergency content restriction requires confirmation and step-up',
    (tester) async {
      tester.view.physicalSize = const Size(1200, 2400);
      tester.view.devicePixelRatio = 1;
      addTearDown(tester.view.resetPhysicalSize);
      addTearDown(tester.view.resetDevicePixelRatio);
      final requests = <String>[];
      final client = MockClient((request) async {
        requests.add(request.url.path);
        if (request.url.path.endsWith('/admin/dashboard')) {
          return http.Response(jsonEncode({'data': {}}), 200);
        }
        if (request.url.path.endsWith('/admin/emergency/content')) {
          return http.Response(
            jsonEncode({
              'data': {
                'items': [
                  {
                    'type': 'material',
                    'id': 12,
                    'title': 'Materi uji',
                    'class': 'VII A',
                    'is_restricted': false,
                  },
                ],
              },
            }),
            200,
          );
        }
        if (request.url.path.endsWith('/admin/emergency/content/material/12')) {
          return http.Response(
            jsonEncode({
              'data': {
                'type': 'material',
                'id': 12,
                'title': 'Materi uji',
                'is_restricted': false,
                'impact': {
                  'active_students': 3,
                  'in_progress_attempts': 0,
                  'submitted_attempts_preserved': 0,
                },
              },
            }),
            200,
          );
        }
        if (request.url.path.endsWith('/admin/security/step-up')) {
          final body = jsonDecode(request.body) as Map<String, dynamic>;
          expect(body['action'], 'admin.emergency.content.restrict');
          expect(body['target_id'], '12');
          return http.Response(
            jsonEncode({
              'data': {'grant': 'content-grant'},
            }),
            200,
          );
        }
        if (request.url.path.endsWith(
          '/admin/emergency/content/material/12/restrict',
        )) {
          final body = jsonDecode(request.body) as Map<String, dynamic>;
          expect(body['confirmed'], true);
          expect(body['step_up_grant'], 'content-grant');
          expect(body['reason'], 'Tinjauan keamanan materi');
          return http.Response(
            jsonEncode({
              'data': {'is_restricted': true},
            }),
            200,
          );
        }
        return http.Response(jsonEncode({'data': []}), 200);
      });

      await tester.pumpWidget(
        MaterialApp(
          home: AdminWorkspacePage(
            apiBaseUrl: 'http://localhost/api',
            token: 'admin-test',
            user: const {},
            onLogout: () async {},
            onSessionInvalid: () {},
            client: client,
          ),
        ),
      );
      await tester.pumpAndSettle();
      await tester.tap(find.byIcon(Icons.menu));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Kontrol konten darurat'));
      await tester.pumpAndSettle();
      await tester.pump(const Duration(milliseconds: 300));
      await tester.pumpAndSettle();
      expect(requests, contains('/api/admin/emergency/content'));
      await tester.tap(find.text('Materi uji'));
      await tester.pumpAndSettle();
      final contentDialog = find.byType(AlertDialog).last;
      final reasonField = find
          .descendant(of: contentDialog, matching: find.byType(TextField))
          .first;
      await tester.enterText(reasonField, 'Tinjauan keamanan materi');
      final emergencyConfirmation = find.byType(CheckboxListTile).first;
      await tester.ensureVisible(emergencyConfirmation);
      await tester.tap(emergencyConfirmation);
      await tester.pumpAndSettle();
      expect(
        tester.widget<CheckboxListTile>(emergencyConfirmation).value,
        isTrue,
      );
      final restrictButton = find.widgetWithText(FilledButton, 'Batasi akses');
      await tester.ensureVisible(restrictButton);
      await tester.tap(restrictButton);
      await tester.pumpAndSettle();
      final credentialsDialog = find.byType(AlertDialog).last;
      final credentialFields = find.descendant(
        of: credentialsDialog,
        matching: find.byType(TextField),
      );
      await tester.enterText(credentialFields.at(0), 'current-password');
      await tester.enterText(credentialFields.at(1), '123456');
      await tester.tap(
        find.descendant(
          of: credentialsDialog,
          matching: find.text('Lanjutkan'),
        ),
      );
      await tester.pumpAndSettle();

      expect(requests, contains('/api/admin/security/step-up'));
      expect(
        requests,
        contains('/api/admin/emergency/content/material/12/restrict'),
      );
    },
  );

  testWidgets(
    'emergency notification publication uses preview binding and step-up',
    (tester) async {
      tester.view.physicalSize = const Size(1200, 2400);
      tester.view.devicePixelRatio = 1;
      addTearDown(tester.view.resetPhysicalSize);
      addTearDown(tester.view.resetDevicePixelRatio);
      final requests = <String>[];
      Map<String, dynamic>? publishBody;
      final client = MockClient((request) async {
        requests.add(request.url.path);
        if (request.url.path.endsWith('/admin/dashboard')) {
          return http.Response(jsonEncode({'data': {}}), 200);
        }
        if (request.url.path.endsWith(
          '/admin/emergency/notifications/25/preview',
        )) {
          return http.Response(
            jsonEncode({
              'data': {
                'recipient_count': 2,
                'configuration_hash': 'preview-hash',
              },
            }),
            200,
          );
        }
        if (request.url.path.endsWith(
          '/admin/emergency/notifications/25/publish',
        )) {
          publishBody = jsonDecode(request.body) as Map<String, dynamic>;
          return http.Response(
            jsonEncode({
              'data': {'status': 'published', 'recipients_count': 2},
            }),
            200,
          );
        }
        if (request.url.path.endsWith('/admin/emergency/notifications')) {
          return http.Response(
            jsonEncode({
              'data': {
                'data': [
                  {
                    'id': 25,
                    'title': 'Pemberitahuan uji',
                    'recipient_type': 'students',
                    'status': 'draft',
                    'recipients_count': 0,
                  },
                ],
                'current_page': 1,
                'last_page': 1,
              },
            }),
            200,
          );
        }
        if (request.url.path.endsWith('/admin/schools')) {
          return http.Response(
            jsonEncode({
              'data': [
                {'id': 7, 'name': 'Sekolah Uji', 'code': 'SU07'},
              ],
            }),
            200,
          );
        }
        if (request.url.path.endsWith('/admin/security/step-up')) {
          final body = jsonDecode(request.body) as Map<String, dynamic>;
          expect(body['action'], 'admin.emergency.notification.publish');
          expect(
            (body['parameters'] as Map)['configuration_hash'],
            'preview-hash',
          );
          return http.Response(
            jsonEncode({
              'data': {'grant': 'notification-grant'},
            }),
            200,
          );
        }
        return http.Response(jsonEncode({'data': []}), 200);
      });

      await tester.pumpWidget(
        MaterialApp(
          home: AdminWorkspacePage(
            apiBaseUrl: 'http://localhost/api',
            token: 'admin-test',
            user: const {},
            onLogout: () async {},
            onSessionInvalid: () {},
            client: client,
          ),
        ),
      );
      await tester.pumpAndSettle();
      await tester.tap(find.byIcon(Icons.menu));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Notifikasi darurat'));
      await tester.pumpAndSettle();
      expect(requests, contains('/api/admin/emergency/notifications'));
      await tester.tap(find.text('Terbitkan'));
      await tester.pumpAndSettle();

      final publicationDialog = find.byType(AlertDialog).last;
      await tester.enterText(
        find
            .descendant(of: publicationDialog, matching: find.byType(TextField))
            .first,
        'Pemberitahuan uji terkontrol',
      );
      final publicationConfirmation = find.descendant(
        of: publicationDialog,
        matching: find.byType(CheckboxListTile),
      );
      await tester.tap(publicationConfirmation);
      await tester.pumpAndSettle();
      final continueButton = find.widgetWithText(
        FilledButton,
        'Lanjut verifikasi',
      );
      await tester.ensureVisible(continueButton);
      await tester.tap(continueButton);
      await tester.pumpAndSettle();

      final credentialsDialog = find.byType(AlertDialog).last;
      final credentialFields = find.descendant(
        of: credentialsDialog,
        matching: find.byType(TextField),
      );
      await tester.enterText(credentialFields.at(0), 'current-password');
      await tester.enterText(credentialFields.at(1), '123456');
      await tester.tap(
        find.descendant(
          of: credentialsDialog,
          matching: find.text('Lanjutkan'),
        ),
      );
      await tester.pumpAndSettle();

      expect(
        requests,
        contains('/api/admin/emergency/notifications/25/preview'),
      );
      expect(requests, contains('/api/admin/security/step-up'));
      expect(
        requests,
        contains('/api/admin/emergency/notifications/25/publish'),
      );
      expect(publishBody, containsPair('configuration_hash', 'preview-hash'));
      expect(publishBody, containsPair('step_up_grant', 'notification-grant'));
      expect(publishBody, containsPair('confirmed', true));
    },
  );

  testWidgets('emergency activity opens a read-only audit detail', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(1200, 2400);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    final requests = <String>[];
    final client = MockClient((request) async {
      requests.add(request.url.path);
      if (request.url.path.endsWith('/admin/dashboard')) {
        return http.Response(jsonEncode({'data': {}}), 200);
      }
      if (request.url.path.endsWith('/admin/emergency/activity')) {
        return http.Response(
          jsonEncode({
            'data': {
              'data': [
                {
                  'id': 91,
                  'action': 'admin.emergency.content.restricted',
                  'actor_role': 'admin',
                  'outcome': 'success',
                  'created_at': '2026-12-11T10:00:00Z',
                },
              ],
              'current_page': 1,
              'last_page': 1,
            },
          }),
          200,
        );
      }
      if (request.url.path.endsWith('/admin/audit-events/91')) {
        return http.Response(
          jsonEncode({
            'data': {
              'id': 91,
              'action': 'admin.emergency.content.restricted',
              'actor_role': 'admin',
              'actor_id': 1,
              'target_type': 'material',
              'target_id': 12,
              'reason': 'Tinjauan keamanan',
              'outcome': 'success',
              'correlation_id': 'corr-safe-91',
              'metadata': {'reason_code': 'CONTENT_RISK'},
              'created_at': '2026-12-11T10:00:00Z',
            },
          }),
          200,
        );
      }
      return http.Response(jsonEncode({'data': []}), 200);
    });

    await tester.pumpWidget(
      MaterialApp(
        home: AdminWorkspacePage(
          apiBaseUrl: 'http://localhost/api',
          token: 'admin-test',
          user: const {},
          onLogout: () async {},
          onSessionInvalid: () {},
          client: client,
        ),
      ),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.byIcon(Icons.menu));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Aktivitas darurat'));
    await tester.pumpAndSettle();

    expect(requests, contains('/api/admin/emergency/activity'));
    expect(find.text('admin.emergency.content.restricted'), findsOneWidget);
    await tester.tap(find.text('admin.emergency.content.restricted'));
    await tester.pumpAndSettle();

    expect(requests, contains('/api/admin/audit-events/91'));
    expect(find.textContaining('Tinjauan keamanan'), findsOneWidget);
    expect(find.textContaining('material 12'), findsOneWidget);
    expect(find.textContaining('Metadata aman'), findsOneWidget);
  });
}
