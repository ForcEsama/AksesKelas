import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:material_ui/material_ui.dart';
import 'package:akseskelas_mobile/student_engagement_pages.dart';

void main() {
  testWidgets('shows server learning history and opens its material', (
    tester,
  ) async {
    Map<String, dynamic>? opened;
    final client = MockClient(
      (request) async => httpResponse({
        'message': 'ok',
        'data': {
          'has_class': true,
          'summary': {
            'overall_percent': 50,
            'materials_completed': 1,
            'materials_total': 2,
            'evaluations_completed': 0,
            'evaluations_total': 0,
          },
          'subjects': [],
          'evaluation_results': [],
          'material_history': [
            {
              'material_id': 42,
              'title': 'Pecahan',
              'subject_name': 'Matematika',
              'class_name': 'VII A',
              'last_accessed_at': '2026-12-10T09:00:00Z',
              'is_completed': false,
              'completed_at': null,
            },
          ],
        },
      }),
    );

    await tester.pumpWidget(
      MaterialApp(
        home: StudentProgressPage(
          token: 'test-token',
          endpoint: Uri.parse('https://example.test/api/student/progress'),
          bottomBar: const SizedBox.shrink(),
          client: client,
          onOpenMaterial: (material, classroom) => opened = material,
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Pecahan'), findsOneWidget);
    expect(find.textContaining('Matematika'), findsOneWidget);
    await tester.tap(find.text('Pecahan'));
    expect(opened?['id'], 42);
    client.close();
  });

  testWidgets('shows a real empty state when history is empty', (tester) async {
    final client = MockClient(
      (request) async => httpResponse({
        'message': 'ok',
        'data': {
          'has_class': true,
          'summary': {
            'overall_percent': 0,
            'materials_completed': 0,
            'materials_total': 0,
            'evaluations_completed': 0,
            'evaluations_total': 0,
          },
          'subjects': [],
          'evaluation_results': [],
          'material_history': [],
        },
      }),
    );

    await tester.pumpWidget(
      MaterialApp(
        home: StudentProgressPage(
          token: 'test-token',
          endpoint: Uri.parse('https://example.test/api/student/progress'),
          bottomBar: const SizedBox.shrink(),
          client: client,
        ),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text('Belum ada riwayat materi'), findsOneWidget);
    client.close();
  });
}

http.Response httpResponse(Map<String, dynamic> body) => http.Response(
  jsonEncode(body),
  200,
  headers: {'content-type': 'application/json'},
);
