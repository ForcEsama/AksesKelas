import 'package:akseskelas_mobile/student_materials_page.dart';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

void main() {
  const token = 'test-token';
  final classEndpoint = Uri.parse('http://localhost/api/student/my-class');
  final materialsEndpoint = Uri.parse('http://localhost/api/student/materials');

  testWidgets('loads published list and filters by active class subject', (
    tester,
  ) async {
    final requests = <Uri>[];
    final client = MockClient((request) async {
      requests.add(request.url);
      expect(request.headers['Authorization'], 'Bearer $token');
      if (request.url.path.endsWith('/my-class')) {
        return http.Response(
          '{"data":{"class":{"name":"VII B","academic_year":"2026/2027","school":{"name":"Sekolah Pilot"},"subjects":[{"id":4,"code":"IPA","name":"IPA"}]}}}',
          200,
          headers: {'content-type': 'application/json'},
        );
      }
      return http.Response(
        '{"data":{"current_page":1,"last_page":1,"data":[{"id":21,"title":"Sistem Tata Surya","description":"Materi IPA","content_type":"text","subject":{"id":4,"code":"IPA","name":"IPA"},"attachments":[]}]}}',
        200,
        headers: {'content-type': 'application/json'},
      );
    });

    await tester.pumpWidget(
      MaterialApp(
        home: StudentMaterialsPage(
          token: token,
          materialsEndpoint: materialsEndpoint,
          myClassEndpoint: classEndpoint,
          onHome: () {},
          onClass: () {},
          client: client,
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Kelas VII B'), findsOneWidget);
    expect(find.text('Sistem Tata Surya'), findsOneWidget);
    expect(find.text('IPA · Bacaan'), findsOneWidget);

    await tester.tap(find.byType(DropdownButtonFormField<String>));
    await tester.pumpAndSettle();
    await tester.tap(find.text('IPA').last);
    await tester.pumpAndSettle();
    expect(requests.last.queryParameters['subject_id'], '4');
    expect(requests.last.queryParameters['per_page'], '15');
  });

  testWidgets('shows empty state and no-class context without sample data', (
    tester,
  ) async {
    final client = MockClient((request) async {
      if (request.url.path.endsWith('/my-class')) {
        return http.Response('{"data":{"class":null}}', 200);
      }
      return http.Response(
        '{"data":{"current_page":1,"last_page":1,"data":[]}}',
        200,
      );
    });

    await tester.pumpWidget(
      MaterialApp(
        home: StudentMaterialsPage(
          token: token,
          materialsEndpoint: materialsEndpoint,
          myClassEndpoint: classEndpoint,
          onHome: () {},
          onClass: () {},
          client: client,
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Belum ada kelas aktif'), findsOneWidget);
    expect(find.text('Materi belum tersedia'), findsOneWidget);
    expect(
      find.text('Materi akan tersedia setelah sekolah menetapkan kelas Anda.'),
      findsOneWidget,
    );
    expect(find.text('Sistem Tata Surya'), findsNothing);
  });

  testWidgets('loads the next API page without discarding earlier items', (
    tester,
  ) async {
    final client = MockClient((request) async {
      if (request.url.path.endsWith('/my-class')) {
        return http.Response(
          '{"data":{"class":{"name":"VII B","subjects":[]}}}',
          200,
        );
      }
      final page = request.url.queryParameters['page'];
      final title = page == '2'
          ? 'Energi dan Perubahannya'
          : 'Sistem Tata Surya';
      return http.Response(
        '{"data":{"current_page":$page,"last_page":2,"data":[{"id":${page == '2' ? 22 : 21},"title":"$title","content_type":"text","subject":{"name":"IPA"}}]}}',
        200,
      );
    });

    await tester.pumpWidget(
      MaterialApp(
        home: StudentMaterialsPage(
          token: token,
          materialsEndpoint: materialsEndpoint,
          myClassEndpoint: classEndpoint,
          onHome: () {},
          onClass: () {},
          client: client,
        ),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text('Sistem Tata Surya'), findsOneWidget);

    await tester.tap(find.text('Muat materi berikutnya'));
    await tester.pumpAndSettle();

    expect(find.text('Sistem Tata Surya'), findsOneWidget);
    expect(find.text('Energi dan Perubahannya'), findsOneWidget);
    expect(find.text('Muat materi berikutnya'), findsNothing);
  });

  testWidgets('materials list fits common phone widths', (tester) async {
    final client = MockClient((request) async {
      if (request.url.path.endsWith('/my-class')) {
        return http.Response(
          '{"data":{"class":{"name":"VII B","subjects":[]}}}',
          200,
        );
      }
      return http.Response(
        '{"data":{"current_page":1,"last_page":1,"data":[{"id":21,"title":"Sistem Tata Surya dan Karakteristik Benda Langit","description":"${'Materi pembelajaran ' * 20}","content_type":"text","subject":{"name":"Ilmu Pengetahuan Alam"}}]}}',
        200,
      );
    });

    for (final size in [
      const Size(360, 800),
      const Size(390, 844),
      const Size(412, 915),
    ]) {
      tester.view.physicalSize = size;
      tester.view.devicePixelRatio = 1;
      await tester.pumpWidget(
        MaterialApp(
          home: StudentMaterialsPage(
            token: token,
            materialsEndpoint: materialsEndpoint,
            myClassEndpoint: classEndpoint,
            onHome: () {},
            onClass: () {},
            client: client,
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(tester.takeException(), isNull);
      expect(
        find.text('Sistem Tata Surya dan Karakteristik Benda Langit'),
        findsOneWidget,
      );
    }

    addTearDown(tester.view.resetPhysicalSize);
  });
}
