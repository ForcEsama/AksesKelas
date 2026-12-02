import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

import 'package:akseskelas_mobile/main.dart';

void main() {
  testWidgets('shows the AksesKelas login form', (WidgetTester tester) async {
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(
          const MethodChannel('plugins.it_nomads.com/flutter_secure_storage'),
          (call) async => null,
        );
    await tester.pumpWidget(const AksesKelasApp());
    await tester.pumpAndSettle();

    expect(find.text('Masuk ke AksesKelas'), findsOneWidget);
    expect(find.text('Pembelajaran Digital Inklusif'), findsOneWidget);
    expect(find.text('Email'), findsOneWidget);
    expect(find.text('Kata sandi'), findsOneWidget);
    expect(find.text('Ingat saya'), findsOneWidget);
    expect(find.text('Masuk'), findsOneWidget);
    expect(find.text('Pilih Peran Pengguna'), findsNothing);
    expect(find.text('atau'), findsNothing);
  });

  testWidgets('loads student dashboard and shows honest empty data', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(430, 932);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    final client = MockClient((request) async {
      expect(request.url.path, endsWith('/student/dashboard'));
      expect(request.headers['Authorization'], 'Bearer test-token');
      return http.Response(
        '{"data":{"student":{"name":"Sinta","school_name":"Test School"},"class":{"name":"VII B","academic_year":"2026/2027","homeroom_teacher":null},"metrics":{"materials_total":null,"active_tasks":null,"evaluations_total":null,"progress_percent":null,"materials_completed":null,"tasks_completed":null,"evaluations_completed":null}}}',
        200,
        headers: {'content-type': 'application/json'},
      );
    });

    await tester.pumpWidget(
      MaterialApp(
        home: StudentDashboardPage(
          token: 'test-token',
          user: const {'name': 'Sinta'},
          onLogout: () async {},
          client: client,
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Halo, Sinta 👋'), findsOneWidget);
    expect(find.text('VII B'), findsOneWidget);
    expect(find.text('Test School'), findsOneWidget);
    await tester.drag(find.byType(ListView), const Offset(0, -520));
    await tester.pumpAndSettle();
    expect(find.text('Tugas Mendatang'), findsOneWidget);
    expect(
      find.text('Belum ada data tugas yang perlu dikerjakan.'),
      findsOneWidget,
    );
    expect(find.text('Beranda'), findsOneWidget);
  });

  testWidgets('student dashboard fits the supported phone widths', (
    tester,
  ) async {
    for (final size in [
      const Size(360, 800),
      const Size(390, 844),
      const Size(411, 914),
    ]) {
      tester.view.physicalSize = size;
      tester.view.devicePixelRatio = 1;
      final client = MockClient(
        (request) async => http.Response(
          '{"data":{"student":{"name":"Sinta","school_name":"Test School"},"class":{"name":"VII B","academic_year":"2026/2027","homeroom_teacher":null},"metrics":{"materials_total":null,"active_tasks":null,"evaluations_total":null,"progress_percent":null,"materials_completed":null,"tasks_completed":null,"evaluations_completed":null}}}',
          200,
          headers: {'content-type': 'application/json'},
        ),
      );

      await tester.pumpWidget(
        MaterialApp(
          home: StudentDashboardPage(
            token: 'test-token',
            user: const {'name': 'Sinta'},
            onLogout: () async {},
            client: client,
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(tester.takeException(), isNull);
      await tester.drag(find.byType(ListView), const Offset(0, -2000));
      await tester.pumpAndSettle();
      expect(tester.takeException(), isNull);
    }

    addTearDown(tester.view.resetPhysicalSize);
  });
}
