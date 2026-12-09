import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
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
    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(
          body: SingleChildScrollView(
            child: EditorialLocalSpeechPanel(
              text: 'Seluruh isi materi',
              sections: {'Tujuan': 'Memahami materi'},
              selectedText: 'Teks pilihan',
              initialSpeed: 1.25,
            ),
          ),
        ),
      ),
    );

    await tester.tap(find.text('Bacakan teks terpilih'));
    await tester.pump();

    expect(calls, hasLength(1));
    expect(calls.single.method, 'speak');
    expect(calls.single.arguments['text'], 'Teks pilihan');
    expect(calls.single.arguments['rate'], 1.25);
  });
}
