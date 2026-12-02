import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

import 'package:akseskelas_mobile/student_my_class_page.dart';

void main() {
  const token = 'test-token';
  final endpoint = Uri.parse('http://localhost/api/student/my-class');
  final illustration = Uri.parse(
    'http://localhost/images/dashboard/student-mobile.png',
  );

  testWidgets(
    'loads the authenticated class and shows honest unavailable values',
    (tester) async {
      tester.view.physicalSize = const Size(390, 844);
      tester.view.devicePixelRatio = 1;
      addTearDown(tester.view.resetPhysicalSize);
      final client = MockClient((request) async {
        expect(request.url, endpoint);
        expect(request.headers['Authorization'], 'Bearer $token');
        expect(request.headers['Accept'], 'application/json');
        return http.Response(
          '{"data":{"class":{"name":"VII B","academic_year":"2026/2027","is_active":true,"school":{"name":"Sekolah Pilot AksesKelas"},"homeroom_teacher":null,"student_count":1,"subjects":[],"subjects_total":0},"learning_summary":{"active_tasks":null,"evaluations_total":null,"progress_percent":null}}}',
          200,
          headers: {'content-type': 'application/json'},
        );
      });

      await tester.pumpWidget(
        MaterialApp(
          home: StudentMyClassPage(
            token: token,
            endpoint: endpoint,
            illustration: illustration,
            onMaterials: () {},
            client: client,
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('Kelas Saya'), findsNWidgets(2));
      expect(find.text('VII B'), findsNWidgets(2));
      expect(find.text('Tahun Ajaran 2026/2027'), findsOneWidget);
      expect(find.text('Sekolah Pilot AksesKelas'), findsOneWidget);
      expect(find.text('Belum tersedia'), findsAtLeastNWidgets(1));
      await tester.scrollUntilVisible(
        find.text('Mata pelajaran belum ditetapkan untuk kelas ini.'),
        300,
        scrollable: find.byType(Scrollable).first,
      );
      expect(
        find.text('Mata pelajaran belum ditetapkan untuk kelas ini.'),
        findsOneWidget,
      );
      await tester.scrollUntilVisible(
        find.text('Data progres pembelajaran belum tersedia.'),
        300,
        scrollable: find.byType(Scrollable).first,
      );
      expect(
        find.text('Data progres pembelajaran belum tersedia.'),
        findsOneWidget,
      );
      expect(find.text('75%'), findsNothing);
      expect(find.text('Kelas'), findsAtLeastNWidgets(1));
    },
  );

  testWidgets('shows the empty state when the student has no active class', (
    tester,
  ) async {
    final client = MockClient(
      (request) async => http.Response(
        '{"data":{"class":null,"learning_summary":{"active_tasks":null,"evaluations_total":null,"progress_percent":null}}}',
        200,
        headers: {'content-type': 'application/json'},
      ),
    );
    await tester.pumpWidget(
      MaterialApp(
        home: StudentMyClassPage(
          token: token,
          endpoint: endpoint,
          illustration: illustration,
          onMaterials: () {},
          client: client,
        ),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text('Belum Ada Kelas'), findsOneWidget);
    expect(
      find.text(
        'Anda belum terdaftar pada kelas. Silakan hubungi sekolah atau wali kelas Anda.',
      ),
      findsOneWidget,
    );
    expect(find.text('Hubungi Sekolah'), findsNothing);
  });

  testWidgets('class page fits the supported phone widths', (tester) async {
    for (final size in [
      const Size(360, 800),
      const Size(390, 844),
      const Size(411, 914),
    ]) {
      tester.view.physicalSize = size;
      tester.view.devicePixelRatio = 1;
      final client = MockClient(
        (request) async => http.Response(
          '{"data":{"class":{"name":"VII B","academic_year":"2026/2027","is_active":true,"school":{"name":"Test School"},"homeroom_teacher":null,"student_count":1,"subjects":[],"subjects_total":0},"learning_summary":{"active_tasks":null,"evaluations_total":null,"progress_percent":null}}}',
          200,
          headers: {'content-type': 'application/json'},
        ),
      );

      await tester.pumpWidget(
        MaterialApp(
          home: StudentMyClassPage(
            token: token,
            endpoint: endpoint,
            illustration: illustration,
            onMaterials: () {},
            client: client,
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(tester.takeException(), isNull);
      await tester.drag(find.byType(ListView), const Offset(0, -1600));
      await tester.pumpAndSettle();
      expect(tester.takeException(), isNull);
    }

    addTearDown(tester.view.resetPhysicalSize);
  });

  testWidgets('shows a retry action for unavailable API data', (tester) async {
    var attempts = 0;
    final client = MockClient((request) async {
      attempts++;
      return http.Response(
        '{"message":"Konfigurasi kelas belum konsisten.","data":null}',
        409,
        headers: {'content-type': 'application/json'},
      );
    });
    await tester.pumpWidget(
      MaterialApp(
        home: StudentMyClassPage(
          token: token,
          endpoint: endpoint,
          illustration: illustration,
          onMaterials: () {},
          client: client,
        ),
      ),
    );
    await tester.pumpAndSettle();
    expect(
      find.text(
        'Konfigurasi kelas belum konsisten. Hubungi administrator sekolah.',
      ),
      findsOneWidget,
    );
    await tester.tap(find.text('Coba lagi'));
    await tester.pumpAndSettle();
    expect(attempts, 2);
  });
}
