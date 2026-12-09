import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:material_ui/material_ui.dart';
import 'package:akseskelas_mobile/student_material_editorial.dart';

void main() {
  const speechChannel = MethodChannel('akseskelas/local_speech');
  final calls = <MethodCall>[];

  setUp(() {
    calls.clear();
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(speechChannel, (call) async {
          calls.add(call);
          return null;
        });
  });

  tearDown(() {
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(speechChannel, null);
  });

  testWidgets('reads selected text through local platform channel', (
    tester,
  ) async {
    http.Request? audioRequest;
    final client = MockClient((request) async {
      audioRequest = request;
      return http.Response(
        '{"message":"Audio server tidak diaktifkan.","data":null}',
        503,
        headers: {'content-type': 'application/json'},
      );
    });
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: SingleChildScrollView(
            child: EditorialLocalSpeechPanel(
              text: 'Seluruh isi materi',
              sections: const {'Tujuan': 'Memahami materi'},
              selectedText: 'Teks pilihan',
              initialSpeed: 1.25,
              audioEndpoint: Uri.parse(
                'https://e2e.test/api/student/materials/1/audio',
              ),
              token: 'test-token',
              client: client,
            ),
          ),
        ),
      ),
    );

    await tester.tap(find.text('Bacakan teks terpilih'));
    await tester.pumpAndSettle();

    expect(calls, hasLength(2));
    expect(calls.first.method, 'stop');
    expect(calls.last.method, 'speak');
    expect(calls.last.arguments['text'], 'Teks pilihan');
    expect(calls.last.arguments['rate'], 1.25);
    expect(audioRequest?.method, 'POST');
    expect(audioRequest?.body, contains('Teks pilihan'));
    client.close();
  });
}
