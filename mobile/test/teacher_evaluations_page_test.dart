import 'dart:convert';

import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

import 'package:akseskelas_mobile/teacher_evaluations_page.dart';
import 'package:akseskelas_mobile/teacher_workspace_api.dart';

Map<String, dynamic> _detail({
  List<Map<String, dynamic>> questions = const [],
}) => {
  'data': {
    'id': 41,
    'title': 'Evaluasi IPA',
    'status': 'draft',
    'class': {'id': 2, 'name': 'VII B'},
    'subject': {'id': 3, 'name': 'IPA'},
    'permissions': {
      'can_edit': true,
      'can_publish': true,
      'can_archive': false,
    },
    'questions': questions,
  },
};

void main() {
  testWidgets(
    'evaluation search and server pagination preserve query filters',
    (tester) async {
      final requests = <Uri>[];
      final client = MockClient((request) async {
        requests.add(request.url);
        final page = request.url.queryParameters['page'] ?? '1';
        return http.Response(
          jsonEncode({
            'data': {
              'items': [
                {
                  'id': page == '1' ? 41 : 42,
                  'title': page == '1'
                      ? 'Evaluasi awal'
                      : 'Evaluasi berikutnya',
                  'status': 'draft',
                  'class': {'name': 'VII B'},
                  'subject': {'name': 'IPA'},
                },
              ],
              'pagination': {'current_page': int.parse(page), 'last_page': 2},
              'mappings': [],
            },
          }),
          200,
        );
      });

      await tester.pumpWidget(
        MaterialApp(
          home: Scaffold(
            body: TeacherEvaluationsPage(
              api: TeacherWorkspaceApi(
                apiBaseUrl: 'http://localhost/api',
                token: 'teacher-test',
                client: client,
              ),
              onSessionInvalid: () {},
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();
      await tester.enterText(find.byType(TextField), 'energi');
      await tester.testTextInput.receiveAction(TextInputAction.search);
      await tester.pumpAndSettle();
      expect(requests.last.queryParameters['search'], 'energi');
      expect(requests.last.queryParameters['page'], '1');

      await tester.tap(find.byTooltip('Halaman berikutnya'));
      await tester.pumpAndSettle();
      expect(requests.last.queryParameters['search'], 'energi');
      expect(requests.last.queryParameters['page'], '2');
      expect(find.text('Evaluasi berikutnya'), findsOneWidget);
    },
  );

  testWidgets(
    'teacher can create an evaluation draft using an assigned mapping',
    (tester) async {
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
          home: Scaffold(
            body: TeacherEvaluationsPage(
              api: TeacherWorkspaceApi(
                apiBaseUrl: 'http://localhost/api',
                token: 'teacher-test',
                client: client,
              ),
              onSessionInvalid: () {},
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();
      await tester.tap(find.text('Buat evaluasi'));
      await tester.pumpAndSettle();
      await tester.enterText(find.byType(TextFormField).first, 'Evaluasi IPA');
      await tester.tap(find.text('Simpan').last);
      await tester.pumpAndSettle();

      final create = calls.firstWhere((request) => request.method == 'POST');
      final payload = jsonDecode(create.body) as Map<String, dynamic>;
      expect(payload['class_subject_id'], 9);
      expect(payload['title'], 'Evaluasi IPA');
    },
  );

  testWidgets(
    'draft question builder posts validated options to the existing API',
    (tester) async {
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
      await tester.enterText(
        find.byType(TextFormField).at(0),
        'Planet terbesar?',
      );
      await tester.enterText(find.byType(TextFormField).at(1), '2');
      for (var index = 2; index < 6; index++) {
        await tester.enterText(
          find.byType(TextFormField).at(index),
          'Pilihan $index',
        );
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
    },
  );

  testWidgets(
    'draft question edits, ordering, and image alt management use existing API actions',
    (tester) async {
      final calls = <http.Request>[];
      final questions = <Map<String, dynamic>>[
        {
          'id': 5,
          'position': 1,
          'type': 'multiple_choice',
          'prompt': 'Soal pertama',
          'max_points': 2,
          'options': [
            {'label': 'Pilihan A', 'is_correct': true},
            {'label': 'Pilihan B', 'is_correct': false},
            {'label': 'Pilihan C', 'is_correct': false},
            {'label': 'Pilihan D', 'is_correct': false},
          ],
          'attachments': [
            {
              'id': 8,
              'original_name': 'diagram.png',
              'alt_text': 'Diagram awal',
            },
          ],
        },
        {
          'id': 6,
          'position': 2,
          'type': 'short_answer',
          'prompt': 'Soal kedua',
          'max_points': 3,
          'options': [],
          'attachments': [],
        },
      ];
      final client = MockClient((request) async {
        calls.add(request);
        if (request.url.path.endsWith('/questions/reorder') &&
            request.method == 'PATCH') {
          final ids = (jsonDecode(request.body)['question_ids'] as List)
              .cast<int>();
          questions.sort(
            (a, b) => ids
                .indexOf(a['id'] as int)
                .compareTo(ids.indexOf(b['id'] as int)),
          );
          for (var i = 0; i < questions.length; i++) {
            questions[i]['position'] = i + 1;
          }
          return http.Response('{}', 200);
        }
        if (request.url.path.endsWith('/questions/5') &&
            request.method == 'PATCH') {
          final payload = jsonDecode(request.body) as Map<String, dynamic>;
          questions.first['prompt'] = payload['prompt'];
          return http.Response('{}', 200);
        }
        if (request.url.path.endsWith('/attachments/8') &&
            request.method == 'PATCH') {
          final payload = jsonDecode(request.body) as Map<String, dynamic>;
          questions.first['attachments'][0]['alt_text'] = payload['alt_text'];
          return http.Response('{}', 200);
        }
        if (request.url.path.endsWith('/attachments/8') &&
            request.method == 'DELETE') {
          questions.first['attachments'] = [];
          return http.Response('{}', 200);
        }
        if (request.url.path.endsWith('/teacher/evaluations/41')) {
          return http.Response(jsonEncode(_detail(questions: questions)), 200);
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
      await tester.tap(find.byTooltip('Aksi soal').first);
      await tester.pumpAndSettle();
      await tester.tap(find.text('Ubah soal'));
      await tester.pumpAndSettle();
      await tester.enterText(
        find.byType(TextFormField).first,
        'Soal diperbarui',
      );
      await tester.tap(find.text('Simpan perubahan'));
      await tester.pumpAndSettle();
      final update = calls.firstWhere(
        (request) => request.url.path.endsWith('/questions/5'),
      );
      expect(jsonDecode(update.body)['prompt'], 'Soal diperbarui');

      await tester.tap(find.byTooltip('Aksi soal').last);
      await tester.pumpAndSettle();
      await tester.tap(find.text('Naikkan soal'));
      await tester.pumpAndSettle();
      final reorder = calls.firstWhere(
        (request) => request.url.path.endsWith('/questions/reorder'),
      );
      expect(jsonDecode(reorder.body)['question_ids'], [6, 5]);

      await tester.tap(find.byTooltip('Aksi soal').last);
      await tester.pumpAndSettle();
      await tester.tap(find.textContaining('Ubah teks alternatif'));
      await tester.pumpAndSettle();
      await tester.enterText(
        find.byType(TextFormField).last,
        'Diagram alur pembelajaran',
      );
      await tester.tap(find.text('Simpan'));
      await tester.pumpAndSettle();
      final altUpdate = calls.firstWhere(
        (request) =>
            request.url.path.endsWith('/attachments/8') &&
            request.method == 'PATCH',
      );
      expect(
        jsonDecode(altUpdate.body)['alt_text'],
        'Diagram alur pembelajaran',
      );

      await tester.tap(find.byTooltip('Aksi soal').last);
      await tester.pumpAndSettle();
      await tester.tap(find.textContaining('Hapus gambar'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Hapus').last);
      await tester.pumpAndSettle();
      expect(
        calls.any(
          (request) =>
              request.url.path.endsWith('/attachments/8') &&
              request.method == 'DELETE',
        ),
        isTrue,
      );
    },
  );

  testWidgets(
    'published evaluation keeps draft question controls unavailable',
    (tester) async {
      final client = MockClient((request) async {
        return http.Response(
          jsonEncode({
            'data': {
              'id': 41,
              'title': 'Terbitan IPA',
              'status': 'published',
              'class': {'name': 'VII B'},
              'subject': {'name': 'IPA'},
              'permissions': {'can_edit': false, 'can_publish': false},
              'questions': [
                {
                  'id': 5,
                  'position': 1,
                  'type': 'short_answer',
                  'prompt': 'Jelaskan daur air.',
                  'max_points': 4,
                  'options': [],
                  'attachments': [],
                },
              ],
            },
          }),
          200,
        );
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
      expect(find.text('Terbitan IPA'), findsOneWidget);
      expect(find.byTooltip('Aksi soal'), findsNothing);
      expect(find.text('Tambah soal'), findsNothing);
      expect(find.text('Terbitkan'), findsNothing);
    },
  );
}
