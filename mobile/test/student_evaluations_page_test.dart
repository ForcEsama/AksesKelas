import 'dart:convert';
import 'dart:async';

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
                'evaluation': {
                  'id': 12,
                  'title': 'Evaluasi IPA',
                  'student_status': 'submitted',
                  'attempt': {'submitted_at': '2026-12-06T09:00:00Z'},
                  'can_start': false,
                  'can_resume': false,
                },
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
    expect(find.text('Belum ada jawaban tersimpan.'), findsOneWidget);
    expect(find.text('Jawaban tersimpan di server.'), findsNothing);

    await tester.enterText(find.byType(TextFormField), 'Bumi');
    await tester.pump(const Duration(milliseconds: 400));
    await tester.pumpAndSettle();
    expect(requests.any((request) => request.startsWith('PUT ')), isTrue);
    expect(find.text('Jawaban tersimpan di server.'), findsOneWidget);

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

    await tester.tap(find.byTooltip('Kembali'));
    await tester.pumpAndSettle();
    expect(find.text('Lihat status dan hasil'), findsOneWidget);
    await tester.tap(find.byTooltip('Kembali'));
    await tester.pumpAndSettle();
    expect(find.textContaining('Sudah dikirim'), findsOneWidget);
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

  testWidgets('a stale autosave response cannot replace a newer selection', (
    tester,
  ) async {
    final firstSave = Completer<http.Response>();
    final secondSave = Completer<http.Response>();
    final secondSaveStarted = Completer<void>();
    final requests = <http.Request>[];
    final client = MockClient((request) async {
      requests.add(request);
      if (request.method == 'GET' &&
          request.url.path.endsWith('/evaluations')) {
        return _jsonResponse(_listPayload());
      }
      if (request.method == 'GET' &&
          request.url.path.endsWith('/evaluations/12')) {
        return _jsonResponse(_detailPayload());
      }
      if (request.method == 'POST' &&
          request.url.path.endsWith('/evaluations/12/attempt')) {
        return _jsonResponse(_attemptPayload(multipleChoice: true));
      }
      if (request.method == 'PUT' && request.url.path.endsWith('/answers/3')) {
        if (jsonDecode(request.body)['selected_option_id'] == 31) {
          return firstSave.future;
        }
        if (!secondSaveStarted.isCompleted) secondSaveStarted.complete();
        return secondSave.future;
      }
      return _jsonResponse({'message': 'Unexpected request'}, statusCode: 500);
    });

    await tester.pumpWidget(_evaluationsApp(client));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Evaluasi IPA'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Mulai evaluasi'));
    await tester.pumpAndSettle();

    await tester.tap(find.text('Pilihan A'));
    await tester.pump(const Duration(milliseconds: 400));
    await tester.pump();
    expect(firstSave.isCompleted, isFalse);

    await tester.tap(find.text('Pilihan B'));
    await tester.pump(const Duration(milliseconds: 400));
    firstSave.complete(
      _jsonResponse({
        'data': {
          'answer': {'question_id': 3},
        },
      }),
    );
    await tester.pump();
    await secondSaveStarted.future;
    expect(find.text('Menyimpan jawaban…'), findsOneWidget);
    expect(find.text('Jawaban tersimpan di server.'), findsNothing);
    secondSave.complete(
      _jsonResponse({
        'data': {
          'answer': {'question_id': 3},
        },
      }),
    );
    await tester.pumpAndSettle();

    expect(find.text('Jawaban tersimpan di server.'), findsOneWidget);
    expect(requests.where((request) => request.method == 'PUT'), hasLength(2));
    expect(tester.takeException(), isNull);
  });

  testWidgets('persisted server answers are shown as saved on resume', (
    tester,
  ) async {
    final client = MockClient((request) async {
      if (request.method == 'GET' &&
          request.url.path.endsWith('/evaluations')) {
        return _jsonResponse(_listPayload());
      }
      if (request.method == 'GET' &&
          request.url.path.endsWith('/evaluations/12')) {
        return _jsonResponse(_detailPayload());
      }
      if (request.method == 'POST' &&
          request.url.path.endsWith('/evaluations/12/attempt')) {
        return _jsonResponse(
          _attemptPayload(multipleChoice: true, persistedAnswer: true),
        );
      }
      return _jsonResponse({'message': 'Unexpected request'}, statusCode: 500);
    });

    await tester.pumpWidget(_evaluationsApp(client));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Evaluasi IPA'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Mulai evaluasi'));
    await tester.pumpAndSettle();

    expect(find.text('Jawaban tersimpan di server.'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('failed autosave stays visibly unsaved and can be retried', (
    tester,
  ) async {
    final retryResponse = Completer<http.Response>();
    final retryStarted = Completer<void>();
    var saveAttempts = 0;
    final client = MockClient((request) async {
      if (request.method == 'GET' &&
          request.url.path.endsWith('/evaluations')) {
        return _jsonResponse(_listPayload());
      }
      if (request.method == 'GET' &&
          request.url.path.endsWith('/evaluations/12')) {
        return _jsonResponse(_detailPayload());
      }
      if (request.method == 'POST' &&
          request.url.path.endsWith('/evaluations/12/attempt')) {
        return _jsonResponse(_attemptPayload(multipleChoice: true));
      }
      if (request.method == 'PUT' && request.url.path.endsWith('/answers/3')) {
        saveAttempts++;
        if (saveAttempts == 1) {
          return _jsonResponse({'message': 'unavailable'}, statusCode: 500);
        }
        if (!retryStarted.isCompleted) retryStarted.complete();
        return retryResponse.future;
      }
      return _jsonResponse({'message': 'Unexpected request'}, statusCode: 500);
    });

    await tester.pumpWidget(_evaluationsApp(client));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Evaluasi IPA'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Mulai evaluasi'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Pilihan A'));
    await tester.pump(const Duration(milliseconds: 400));
    await tester.pumpAndSettle();

    expect(find.text('Ada jawaban yang belum tersimpan.'), findsOneWidget);
    expect(find.text('Jawaban tersimpan di server.'), findsNothing);
    expect(find.text('Coba simpan jawaban lagi'), findsOneWidget);
    await tester.tap(find.text('Coba simpan jawaban lagi'));
    await tester.pump();
    await retryStarted.future;
    expect(find.text('Menyimpan jawaban…'), findsOneWidget);
    expect(find.text('Jawaban tersimpan di server.'), findsNothing);
    retryResponse.complete(
      _jsonResponse({'message': 'unavailable'}, statusCode: 500),
    );
    await tester.pumpAndSettle();
    expect(find.text('Ada jawaban yang belum tersimpan.'), findsOneWidget);
    expect(find.text('Coba simpan jawaban lagi'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('failed submission does not show submitted success', (
    tester,
  ) async {
    final client = MockClient((request) async {
      if (request.method == 'GET' &&
          request.url.path.endsWith('/evaluations')) {
        return _jsonResponse(_listPayload());
      }
      if (request.method == 'GET' &&
          request.url.path.endsWith('/evaluations/12')) {
        return _jsonResponse(_detailPayload());
      }
      if (request.method == 'POST' &&
          request.url.path.endsWith('/evaluations/12/attempt')) {
        return _jsonResponse(_attemptPayload());
      }
      if (request.method == 'PUT' && request.url.path.endsWith('/answers/3')) {
        return _jsonResponse({
          'data': {
            'answer': {'question_id': 3},
          },
        });
      }
      if (request.method == 'POST' && request.url.path.endsWith('/submit')) {
        return _jsonResponse({'message': 'unavailable'}, statusCode: 500);
      }
      return _jsonResponse({'message': 'Unexpected request'}, statusCode: 500);
    });

    await tester.pumpWidget(_evaluationsApp(client));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Evaluasi IPA'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Mulai evaluasi'));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextFormField), 'Jawaban');
    await tester.pump(const Duration(milliseconds: 400));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Kirim evaluasi'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Kirim evaluasi').last);
    await tester.pumpAndSettle();

    expect(find.text('Jawaban berhasil dikirim.'), findsNothing);
    expect(find.text('Sudah dikirim'), findsNothing);
    expect(find.textContaining('Server mengalami kendala'), findsOneWidget);
    expect(find.text('Coba lagi'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('pending autosave blocks submission and locks answer input', (
    tester,
  ) async {
    final pendingSave = Completer<http.Response>();
    final saveStarted = Completer<void>();
    var submitCalls = 0;
    final client = MockClient((request) async {
      if (request.method == 'GET' &&
          request.url.path.endsWith('/evaluations')) {
        return _jsonResponse(_listPayload());
      }
      if (request.method == 'GET' &&
          request.url.path.endsWith('/evaluations/12')) {
        return _jsonResponse(_detailPayload());
      }
      if (request.method == 'POST' &&
          request.url.path.endsWith('/evaluations/12/attempt')) {
        return _jsonResponse(_attemptPayload());
      }
      if (request.method == 'PUT' && request.url.path.endsWith('/answers/3')) {
        if (!saveStarted.isCompleted) saveStarted.complete();
        return pendingSave.future;
      }
      if (request.method == 'POST' && request.url.path.endsWith('/submit')) {
        submitCalls++;
        return _jsonResponse(_submittedPayload());
      }
      return _jsonResponse({'message': 'Unexpected request'}, statusCode: 500);
    });

    await tester.pumpWidget(_evaluationsApp(client));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Evaluasi IPA'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Mulai evaluasi'));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextFormField), 'Jawaban siswa');
    await tester.pump(const Duration(milliseconds: 400));
    await saveStarted.future;

    await tester.tap(find.text('Kirim evaluasi'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Kirim evaluasi').last);
    await tester.pump();

    expect(
      tester.widget<TextFormField>(find.byType(TextFormField)).enabled,
      isFalse,
    );
    expect(submitCalls, 0);
    pendingSave.complete(
      _jsonResponse({
        'data': {
          'answer': {'question_id': 3},
        },
      }),
    );
    await tester.pumpAndSettle();

    expect(submitCalls, 1);
    expect(tester.takeException(), isNull);
  });

  testWidgets(
    'a 401 received after disposal does not invalidate a new session',
    (tester) async {
      final pendingResponse = Completer<http.Response>();
      var invalidSessionCallbacks = 0;
      final client = MockClient((_) => pendingResponse.future);

      await tester.pumpWidget(
        _evaluationsApp(
          client,
          onSessionInvalid: () async {
            invalidSessionCallbacks++;
          },
        ),
      );
      await tester.pump();
      await tester.pumpWidget(const MaterialApp(home: SizedBox.shrink()));
      pendingResponse.complete(
        _jsonResponse({'message': 'Unauthenticated'}, statusCode: 401),
      );
      await tester.pumpAndSettle();

      expect(invalidSessionCallbacks, 0);
      expect(tester.takeException(), isNull);
    },
  );
}

Widget _evaluationsApp(
  http.Client client, {
  Future<void> Function()? onSessionInvalid,
}) => MaterialApp(
  home: StudentEvaluationsPage(
    token: 'test-token',
    endpoint: Uri.parse('https://e2e.example.test/api/student/evaluations'),
    onHome: () {},
    onClass: () {},
    onMaterials: () {},
    onSessionInvalid: onSessionInvalid,
    client: client,
  ),
);

http.Response _jsonResponse(
  Map<String, dynamic> body, {
  int statusCode = 200,
}) => http.Response(jsonEncode(body), statusCode);

Map<String, dynamic> _listPayload() => {
  'data': {
    'items': [
      {
        'id': 12,
        'title': 'Evaluasi IPA',
        'student_status': 'available',
        'can_start': true,
      },
    ],
    'pagination': {'current_page': 1, 'last_page': 1, 'total': 1},
  },
};

Map<String, dynamic> _detailPayload() => {
  'data': {
    'evaluation': {
      'id': 12,
      'title': 'Evaluasi IPA',
      'student_status': 'available',
      'can_start': true,
      'instructions': 'Jawab soal berikut.',
      'question_count': 1,
    },
  },
};

Map<String, dynamic> _attemptPayload({
  bool multipleChoice = false,
  bool persistedAnswer = false,
}) => {
  'data': {
    'attempt': {
      'id': 7,
      'evaluation_id': 12,
      'status': 'in_progress',
      'evaluation': {'id': 12, 'title': 'Evaluasi IPA'},
      'questions': [
        {
          'id': 3,
          'type': multipleChoice ? 'multiple_choice' : 'short_answer',
          'prompt': 'Jawaban soal',
          'is_required': true,
          'answer': persistedAnswer ? {'selected_option_id': 31} : null,
          'options': multipleChoice
              ? [
                  {'id': 31, 'label': 'Pilihan A'},
                  {'id': 32, 'label': 'Pilihan B'},
                ]
              : [],
          'attachments': [],
        },
      ],
    },
  },
};

Map<String, dynamic> _submittedPayload() => {
  'data': {
    'attempt': {
      'id': 7,
      'evaluation_id': 12,
      'status': 'submitted',
      'submitted_at': '2026-12-07T09:00:00Z',
      'evaluation': {
        'id': 12,
        'title': 'Evaluasi IPA',
        'student_status': 'submitted',
        'attempt': {'submitted_at': '2026-12-07T09:00:00Z'},
        'can_start': false,
        'can_resume': false,
      },
      'questions': [
        {
          'id': 3,
          'type': 'short_answer',
          'prompt': 'Jawaban soal',
          'is_required': true,
          'answer': {'answer_text': 'Jawaban siswa'},
          'options': [],
          'attachments': [],
        },
      ],
    },
  },
};
