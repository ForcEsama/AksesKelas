import 'dart:convert';

import 'package:akseskelas_mobile/student_evaluations_page.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:material_ui/material_ui.dart';

void main() {
  testWidgets('student can open, resume, autosave, and submit an evaluation', (
    tester,
  ) async {
    final requests = <String>[];
    final client = MockClient((request) async {
      requests.add('${request.method} ${request.url.path}');
      if (request.method == 'GET' &&
          request.url.path.endsWith('/evaluations')) {
        return http.Response(
          jsonEncode({
            'data': {
              'items': [
                {
                  'id': 12,
                  'title': 'Evaluasi IPA',
                  'subject': {'name': 'IPA'},
                  'class': {'name': 'VII B'},
                  'student_status': 'available',
                  'can_start': true,
                },
              ],
              'pagination': {'current_page': 1, 'last_page': 1, 'total': 1},
            },
          }),
          200,
        );
      }
      if (request.method == 'GET' &&
          request.url.path.endsWith('/evaluations/12')) {
        return http.Response(
          jsonEncode({
            'data': {
              'evaluation': {
                'id': 12,
                'title': 'Evaluasi IPA',
                'instructions': 'Jawab dengan singkat.',
                'student_status': 'available',
                'can_start': true,
                'question_count': 1,
                'subject': {'name': 'IPA'},
                'class': {'name': 'VII B'},
                'teacher': {'name': 'Guru Uji'},
              },
              'instructions': 'Jawab dengan singkat.',
            },
          }),
          200,
        );
      }
      if (request.method == 'POST' &&
          request.url.path.endsWith('/evaluations/12/attempt')) {
        return http.Response(
          jsonEncode({
            'data': {
              'attempt': {
                'id': 7,
                'evaluation_id': 12,
                'status': 'in_progress',
                'evaluation': {
                  'id': 12,
                  'title': 'Evaluasi IPA',
                  'subject': {'name': 'IPA'},
                  'class': {'name': 'VII B'},
                },
                'progress': {'answered': 0, 'total': 1},
                'questions': [
                  {
                    'id': 3,
                    'type': 'short_answer',
                    'prompt': 'Apa nama planet tempat kita tinggal?',
                    'is_required': true,
                    'answer': null,
                    'options': [],
                    'attachments': [],
                  },
                ],
              },
            },
          }),
          200,
        );
      }
      if (request.method == 'PUT' && request.url.path.endsWith('/answers/3')) {
        expect(jsonDecode(request.body)['answer_text'], 'Bumi');
        return http.Response(
          jsonEncode({
            'data': {
              'answer': {'question_id': 3},
            },
          }),
          200,
        );
      }
      if (request.method == 'POST' && request.url.path.endsWith('/submit')) {
        return http.Response(
          jsonEncode({
            'data': {
              'attempt': {
                'id': 7,
                'evaluation_id': 12,
                'status': 'submitted',
                'submitted_at': '2026-12-06T09:00:00Z',
              },
            },
          }),
          200,
        );
      }
      return http.Response(jsonEncode({'message': 'Unexpected request'}), 500);
    });

    await tester.pumpWidget(
      MaterialApp(
        home: StudentEvaluationsPage(
          token: 'test-token',
          endpoint: Uri.parse(
            'https://e2e.example.test/api/student/evaluations',
          ),
          onHome: () {},
          onClass: () {},
          onMaterials: () {},
          client: client,
        ),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text('Evaluasi IPA'), findsOneWidget);

    await tester.tap(find.text('Evaluasi IPA'));
    await tester.pumpAndSettle();
    expect(find.text('Guru Uji'), findsOneWidget);

    await tester.tap(find.text('Mulai evaluasi'));
    await tester.pumpAndSettle();
    expect(find.text('Apa nama planet tempat kita tinggal?'), findsOneWidget);

    await tester.enterText(find.byType(TextFormField), 'Bumi');
    await tester.pump(const Duration(milliseconds: 400));
    await tester.pumpAndSettle();
    expect(requests.any((request) => request.startsWith('PUT ')), isTrue);

    await tester.tap(find.text('Kirim evaluasi'));
    await tester.pumpAndSettle();
    expect(find.text('Periksa jawaban'), findsOneWidget);
    expect(find.text('1 dari 1 soal telah dijawab.'), findsOneWidget);
    expect(
      find.text('Setelah dikirim, jawaban tidak dapat diubah.'),
      findsOneWidget,
    );
    await tester.tap(find.text('Kirim evaluasi').last);
    await tester.pumpAndSettle();
    expect(find.textContaining('Evaluasi IPA'), findsOneWidget);
    expect(find.textContaining('Jawaban berhasil dikirim'), findsOneWidget);
    expect(requests.any((request) => request.endsWith('/submit')), isTrue);
    expect(tester.takeException(), isNull);
  });

  testWidgets('student can refresh and read only the published result', (
    tester,
  ) async {
    final requests = <String>[];
    final client = MockClient((request) async {
      requests.add('${request.method} ${request.url.path}');
      if (request.method == 'GET' &&
          request.url.path.endsWith('/evaluations')) {
        return http.Response(
          jsonEncode({
            'data': {
              'items': [
                {
                  'id': 12,
                  'title': 'Evaluasi IPA',
                  'subject': {'name': 'IPA'},
                  'class': {'name': 'VII B'},
                  'student_status': 'submitted',
                  'attempt': {'submitted_at': '2026-12-06T09:00:00Z'},
                },
              ],
              'pagination': {'current_page': 1, 'last_page': 1, 'total': 1},
            },
          }),
          200,
        );
      }
      if (request.method == 'GET' &&
          request.url.path.endsWith('/evaluations/12')) {
        return http.Response(
          jsonEncode({
            'data': {
              'evaluation': {
                'id': 12,
                'title': 'Evaluasi IPA',
                'student_status': 'submitted',
                'attempt': {'submitted_at': '2026-12-06T09:00:00Z'},
                'subject': {'name': 'IPA'},
                'class': {'name': 'VII B'},
                'question_count': 1,
              },
            },
          }),
          200,
        );
      }
      if (request.method == 'GET' &&
          request.url.path.endsWith('/evaluations/12/result')) {
        return http.Response(
          jsonEncode({
            'data': {
              'available': true,
              'evaluation': {
                'title': 'Evaluasi IPA',
                'subject': 'IPA',
                'class': 'VII B',
              },
              'submitted_at': '2026-12-06T09:00:00Z',
              'published_at': '2026-12-07T09:00:00Z',
              'earned_points': '1.50',
              'maximum_points': '2.00',
              'percentage': 75,
              'questions': [
                {
                  'position': 1,
                  'prompt': 'Apa nama planet?',
                  'maximum_points': '2.00',
                  'earned_points': '1.50',
                  'feedback': 'Jawaban cukup jelas.',
                },
              ],
            },
          }),
          200,
        );
      }
      return http.Response(jsonEncode({'message': 'Unexpected request'}), 500);
    });

    await tester.pumpWidget(
      MaterialApp(
        home: StudentEvaluationsPage(
          token: 'test-token',
          endpoint: Uri.parse(
            'https://e2e.example.test/api/student/evaluations',
          ),
          onHome: () {},
          onClass: () {},
          onMaterials: () {},
          client: client,
        ),
      ),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('Evaluasi IPA'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Lihat status dan hasil'));
    await tester.pumpAndSettle();
    expect(find.text('1.50 / 2.00'), findsOneWidget);
    expect(
      find.textContaining('Umpan balik guru: Jawaban cukup jelas.'),
      findsOneWidget,
    );
    expect(requests, contains('GET /api/student/evaluations/12/result'));
    expect(tester.takeException(), isNull);
  });
}
