import 'dart:convert';

import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

import 'package:akseskelas_mobile/teacher_workspace_page.dart';

void main() {
  testWidgets('teacher workspace loads dashboard through authenticated API', (
    tester,
  ) async {
    final requested = <String>[];
    final client = MockClient((request) async {
      requested.add(request.url.path);
      expect(request.headers['authorization'], 'Bearer teacher-test');
      if (request.url.path.endsWith('/teacher/dashboard')) {
        return http.Response(
          jsonEncode({
            'data': {
              'classes_taught': 2,
              'students_in_classes': 18,
              'academic_year': {'name': '2026/2027'},
            },
          }),
          200,
        );
      }
      if (request.url.path.endsWith('/teacher/evaluations')) {
        return http.Response(
          jsonEncode({
            'data': {'items': [], 'mappings': []},
          }),
          200,
        );
      }
      return http.Response(jsonEncode({'data': []}), 200);
    });

    await tester.pumpWidget(
      MaterialApp(
        home: TeacherWorkspacePage(
          apiBaseUrl: 'http://localhost/api',
          token: 'teacher-test',
          onLogout: () {},
          client: client,
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Ruang Guru'), findsOneWidget);
    expect(find.text('2'), findsOneWidget);
    expect(find.text('18'), findsOneWidget);
    expect(requested, contains('/api/teacher/dashboard'));
    expect(requested, contains('/api/teacher/evaluations'));
  });

  testWidgets('teacher workspace opens assigned classes and expires on 401', (
    tester,
  ) async {
    var logoutCalled = false;
    final client = MockClient((request) async {
      if (request.url.path.endsWith('/teacher/dashboard')) {
        return http.Response(jsonEncode({'data': {}}), 200);
      }
      if (request.url.path.endsWith('/teacher/evaluations')) {
        return http.Response(
          jsonEncode({
            'data': {'items': [], 'mappings': []},
          }),
          200,
        );
      }
      if (request.url.path.endsWith('/teacher/classes')) {
        return http.Response('{}', 401);
      }
      return http.Response(jsonEncode({'data': []}), 200);
    });

    await tester.pumpWidget(
      MaterialApp(
        home: TeacherWorkspacePage(
          apiBaseUrl: 'http://localhost/api',
          token: 'teacher-test',
          onLogout: () => logoutCalled = true,
          client: client,
        ),
      ),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('Kelas'));
    await tester.pumpAndSettle();

    expect(logoutCalled, isTrue);
  });
}
