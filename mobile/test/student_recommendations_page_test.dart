import 'dart:convert';

import 'package:akseskelas_mobile/student_recommendations_page.dart';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

void main() {
  testWidgets('renders a grounded recommendation and opens its material', (
    tester,
  ) async {
    Map<String, dynamic>? openedMaterial;
    final client = MockClient((request) async {
      expect(request.headers['Authorization'], 'Bearer test-token');
      return http.Response(
        jsonEncode({
          'data': {
            'subjects': [
              {'id': 4, 'name': 'IPA'},
            ],
            'sections': {
              'continue_learning': [
                {
                  'id': 12,
                  'title': 'Sistem Tata Surya',
                  'subject_name': 'IPA',
                  'content_type': 'text',
                  'reason': 'Lanjutkan dari progres terakhir.',
                  'simplified_available': true,
                },
              ],
            },
          },
        }),
        200,
      );
    });

    await tester.pumpWidget(
      MaterialApp(
        home: StudentRecommendationsPage(
          token: 'test-token',
          endpoint: Uri.parse('http://localhost/api/student/recommendations'),
          client: client,
          onOpenMaterial: (material) => openedMaterial = material,
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Sistem Tata Surya'), findsOneWidget);
    expect(
      find.textContaining('Lanjutkan dari progres terakhir.'),
      findsOneWidget,
    );
    expect(
      find.textContaining('Versi sederhana dari Guru tersedia'),
      findsOneWidget,
    );
    await tester.tap(find.text('Sistem Tata Surya'));
    expect(openedMaterial?['id'], 12);
  });

  testWidgets('shows a retry state and remains usable at phone widths', (
    tester,
  ) async {
    var calls = 0;
    final client = MockClient((request) async {
      calls++;
      expect(request.headers['Authorization'], 'Bearer test-token');
      if (calls == 1) return http.Response('', 503);
      return http.Response(
        jsonEncode({
          'data': {'subjects': [], 'sections': {}},
        }),
        200,
      );
    });
    final page = MaterialApp(
      home: StudentRecommendationsPage(
        token: 'test-token',
        endpoint: Uri.parse('http://localhost/api/student/recommendations'),
        client: client,
        onOpenMaterial: (_) {},
      ),
    );

    for (final size in [const Size(360, 800), const Size(390, 844)]) {
      tester.view.physicalSize = size;
      tester.view.devicePixelRatio = 1;
      await tester.pumpWidget(page);
      await tester.pumpAndSettle();
      if (calls == 1) {
        expect(find.text('Coba lagi'), findsOneWidget);
        await tester.tap(find.text('Coba lagi'));
        await tester.pumpAndSettle();
      }
      expect(tester.takeException(), isNull);
    }

    addTearDown(tester.view.resetPhysicalSize);
  });
}
