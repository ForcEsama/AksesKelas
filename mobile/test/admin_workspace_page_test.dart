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
}
