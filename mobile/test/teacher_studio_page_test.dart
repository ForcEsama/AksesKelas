import 'dart:convert';

import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

import 'package:akseskelas_mobile/teacher_studio_page.dart';

void main() {
  testWidgets('loads assigned materials and class mappings with Bearer auth', (
    tester,
  ) async {
    final paths = <String>[];
    final client = MockClient((request) async {
      paths.add(request.url.path);
      expect(request.headers['authorization'], 'Bearer test-token');
      if (request.url.path.endsWith('/teacher/material-mappings')) {
        return http.Response(
          jsonEncode({
            'data': [
              {'id': 7, 'class_name': 'VII B', 'subject': 'IPA'},
            ],
          }),
          200,
        );
      }

      return http.Response(
        jsonEncode({
          'data': {
            'data': [
              {
                'id': 9,
                'title': 'Sistem Tata Surya',
                'content_type': 'text',
                'status': 'draft',
                'subject': {'name': 'IPA'},
              },
            ],
          },
        }),
        200,
      );
    });

    await tester.pumpWidget(
      MaterialApp(
        home: TeacherStudioPage(
          apiBaseUrl: 'http://localhost/api',
          token: 'test-token',
          onLogout: () {},
          client: client,
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Studio Konten Inklusif'), findsOneWidget);
    expect(find.text('Sistem Tata Surya'), findsOneWidget);
    expect(find.textContaining('IPA'), findsOneWidget);
    expect(
      paths,
      containsAll(['/api/teacher/material-mappings', '/api/teacher/materials']),
    );
  });

  testWidgets('expires the session when the teacher API returns 401', (
    tester,
  ) async {
    var logoutCalled = false;
    final client = MockClient((_) async => http.Response('{}', 401));

    await tester.pumpWidget(
      MaterialApp(
        home: TeacherStudioPage(
          apiBaseUrl: 'http://localhost/api',
          token: 'test-token',
          onLogout: () => logoutCalled = true,
          client: client,
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(logoutCalled, isTrue);
  });
}
