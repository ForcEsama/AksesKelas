import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

import 'package:akseskelas_mobile/teacher_evaluations_page.dart';
import 'package:akseskelas_mobile/teacher_workspace_api.dart';

Map<String, dynamic> _detail({List<Map<String, dynamic>> questions = const []}) => {
  'data': {
    'id': 41,
    'title': 'Evaluasi IPA',
    'status': 'draft',
    'class': {'id': 2, 'name': 'VII B'},
    'subject': {'id': 3, 'name': 'IPA'},
    'permissions': {'can_edit': true, 'can_publish': true, 'can_archive': false},
    'questions': questions,
  },
};

void main() {
  testWidgets('teacher can create an evaluation draft using an assigned mapping', (
    tester,
  ) async {
    final calls = <http.Request>[];
    final client = MockClient((request) async {
      calls.add(request);
      if (request.url.path.endsWith('/teacher/evaluations') &&
          request.method == 'GET') {
        return http.Response(
          jsonEncode({
            'data': {
              'items': [],
              'mappings': [
                {
                  'id': 9,
                  'class_id': 2,
                  'class_name': 'VII B',
                  'subject_id': 3,
                  'subject_name': 'IPA',
                },
              ],
            },
          }),
          200,
        );
      }
      if (request.url.path.endsWith('/teacher/evaluations') &&
          request.method == 'POST') {
        return http.Response(jsonEncode(_detail()), 201);
      }
      if (request.url.path.endsWith('/teacher/evaluations/41')) {
        return http.Response(jsonEncode(_detail()), 200);
      }
      return http.Response('{}', 404);
    });

    await tester.pumpWidget(
      MaterialApp(
        home: TeacherEvaluationsPage(
          api: TeacherWorkspaceApi(
            apiBaseUrl: 'http://localhost/api',
            token: 'teacher-test',
            client: client,
          ),
          onSessionInvalid: () {},
        ),
      ),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('Buat evaluasi'));
    await tester.pumpAndSettle();
    await tester.enterText(find.widgetWithText(TextFormField, 'Judul'), 'Evaluasi IPA');
    await tester.tap(find.text('Simpan').last);
    await tester.pumpAndSettle();

    final create = calls.firstWhere((request) => request.method == 'POST');
    final payload = jsonDecode(create.body) as Map<String, dynamic>;
    expect(payload['class_subject_id'], 9);
    expect(payload['title'], 'Evaluasi IPA');
    expect(find.text('Detail Evaluasi'), findsOneWidget);
  });

  testWidgets('draft question builder posts validated options to the existing API', (
    tester,
  ) async {
    final calls = <http.Request>[];
    var hasQuestion = false;
    final client = MockClient((request) async {
      calls.add(request);
      if (request.url.path.endsWith('/teacher/evaluations/41/questions') &&
          request.method == 'POST') {
        hasQuestion = true;
        return http.Response(
          jsonEncode({
            'data': {
              'id': 5,
              'position': 1,
              'type': 'multiple_choice',
              'prompt': 'Planet terbesar?',
              'max_points': 2,
              'attachments': [],
              'options': [],
            },
          }),
          201,
        );
      }
      if (request.url.path.endsWith('/teacher/evaluations/41')) {
        return http.Response(
          jsonEncode(
            _detail(
              questions: hasQuestion
                  ? [
                      {
                        'id': 5,
                        'position': 1,
                        'type': 'multiple_choice',
                        'prompt': 'Planet terbesar?',
                        'max_points': 2,
                        'attachments': [],
                        'options': [],
                      },
                    ]
                  : [],
            ),
          ),
          200,
        );
      }
      return http.Response('{}', 404);
    });

    await tester.pumpWidget(
      MaterialApp(
        home: TeacherEvaluationDetailPage(
          api: TeacherWorkspaceApi(
            apiBaseUrl: 'http://localhost/api',
            token: 'teacher-test',
            client: client,
          ),
          evaluationId: 41,
          onSessionInvalid: () {},
        ),
      ),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('Tambah soal'));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextFormField).at(0), 'Planet terbesar?');
    await tester.enterText(find.byType(TextFormField).at(1), '2');
    for (var index = 2; index < 6; index++) {
      await tester.enterText(find.byType(TextFormField).at(index), 'Pilihan $index');
    }
    await tester.ensureVisible(find.text('Simpan soal'));
    await tester.tap(find.text('Simpan soal'));
    await tester.pumpAndSettle();

    final create = calls.firstWhere((request) => request.method == 'POST');
    final payload = jsonDecode(create.body) as Map<String, dynamic>;
    expect(payload['type'], 'multiple_choice');
    expect(payload['prompt'], 'Planet terbesar?');
    expect(payload['options'], hasLength(4));
    expect(find.textContaining('Planet terbesar?'), findsOneWidget);
  });
}
