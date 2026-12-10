import 'dart:convert';

import 'package:akseskelas_mobile/student_navigation_bar.dart';
import 'package:akseskelas_mobile/student_navigation_shell.dart';
import 'package:akseskelas_mobile/student_my_class_page.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:material_ui/material_ui.dart';

void main() {
  group('AppDeepLink.parse', () {
    test('parses supported student routes and material detail IDs', () {
      expect(
        AppDeepLink.parse('/dashboard')?.section,
        StudentNavigationSection.home,
      );
      expect(
        AppDeepLink.parse('/kelas-saya')?.section,
        StudentNavigationSection.classRoom,
      );
      expect(
        AppDeepLink.parse('/materi')?.section,
        StudentNavigationSection.materials,
      );
      expect(AppDeepLink.parse('/materi')?.materialId, isNull);

      final detail = AppDeepLink.parse('/materi/17');
      expect(detail?.section, StudentNavigationSection.materials);
      expect(detail?.materialId, 17);

      expect(
        AppDeepLink.parse('/evaluasi')?.section,
        StudentNavigationSection.evaluations,
      );
      expect(
        AppDeepLink.parse('/siswa/pengaturan-aksesibilitas')?.section,
        StudentNavigationSection.accessibility,
      );
    });

    test('returns null for root, login, or unknown routes', () {
      expect(AppDeepLink.parse(null), isNull);
      expect(AppDeepLink.parse(''), isNull);
      expect(AppDeepLink.parse('/'), isNull);
      expect(AppDeepLink.parse('/login'), isNull);
      expect(AppDeepLink.parse('/admin/students'), isNull);
      expect(AppDeepLink.parse('/materi/abc')?.materialId, isNull);
    });
  });

  group('StudentShellPage', () {
    MockClient createMockClient(List<String> requestedPaths) {
      return MockClient((request) async {
        requestedPaths.add(request.url.path);

        if (request.url.path.endsWith('/student/dashboard')) {
          return http.Response(
            jsonEncode({
              'data': {
                'student': {'name': 'Sinta', 'school_name': 'SMPN 1 Nusantara'},
                'class': {
                  'name': 'VIII-A',
                  'academic_year': '2026/2027',
                  'student_count': 28,
                },
                'metrics': {
                  'materials_total': 17,
                  'active_tasks': 2,
                  'evaluations_total': 8,
                  'progress_percent': 60,
                },
              },
            }),
            200,
          );
        }

        if (request.url.path.endsWith('/student/my-class')) {
          return http.Response(
            jsonEncode({
              'data': {
                'class': {
                  'name': 'VIII-A',
                  'academic_year': '2026/2027',
                  'student_count': 28,
                  'school': {'name': 'SMPN 1 Nusantara'},
                  'homeroom_teacher': 'Budi Santoso',
                  'subjects': [
                    {'id': 1, 'name': 'Matematika', 'code': 'MTK-8'},
                  ],
                },
                'learning_summary': {'materials_total': 17},
              },
            }),
            200,
          );
        }

        return http.Response(jsonEncode({'data': []}), 200);
      });
    }

    testWidgets(
      'lazily mounts tabs and avoids repeated API calls when switching tabs',
      (tester) async {
        final requestedPaths = <String>[];
        final client = createMockClient(requestedPaths);

        await tester.pumpWidget(
          MaterialApp(
            home: StudentShellPage(
              token: 'test-token',
              user: const {'name': 'Sinta'},
              apiRoot: 'https://akseskelas.test/api',
              onLogout: () async {},
              client: client,
            ),
          ),
        );
        await tester.pumpAndSettle();

        expect(
          requestedPaths.where((p) => p.endsWith('/student/dashboard')).length,
          1,
        );
        expect(
          requestedPaths.where((p) => p.endsWith('/student/my-class')).length,
          0,
        );

        await tester.tap(
          find.descendant(
            of: find.byType(StudentNavigationBar),
            matching: find.text('Kelas Saya'),
          ),
        );
        await tester.pumpAndSettle();
        expect(
          requestedPaths.where((p) => p.endsWith('/student/my-class')).length,
          1,
        );

        await tester.tap(find.text('Beranda').last);
        await tester.pumpAndSettle();
        await tester.tap(find.text('Kelas Saya').first);
        await tester.pumpAndSettle();

        expect(
          requestedPaths.where((p) => p.endsWith('/student/dashboard')).length,
          1,
        );
        expect(
          requestedPaths.where((p) => p.endsWith('/student/my-class')).length,
          1,
        );
      },
    );

    testWidgets('Android back from non-home tab returns to Beranda', (
      tester,
    ) async {
      final requestedPaths = <String>[];
      final client = createMockClient(requestedPaths);

      await tester.pumpWidget(
        MaterialApp(
          home: StudentShellPage(
            token: 'test-token',
            user: const {'name': 'Sinta'},
            apiRoot: 'https://akseskelas.test/api',
            onLogout: () async {},
            client: client,
          ),
        ),
      );
      await tester.pumpAndSettle();

      await tester.tap(
        find.descendant(
          of: find.byType(StudentNavigationBar),
          matching: find.text('Kelas Saya'),
        ),
      );
      await tester.pumpAndSettle();
      expect(
        requestedPaths.where((p) => p.endsWith('/student/my-class')).length,
        1,
      );
      expect(find.text('VIII-A'), findsWidgets);
      await tester.scrollUntilVisible(
        find.text('Matematika'),
        250,
        scrollable: find.descendant(
          of: find.byType(StudentMyClassPage),
          matching: find.byType(Scrollable),
        ),
      );
      expect(find.text('Matematika'), findsOneWidget);

      await tester.binding.handlePopRoute();
      await tester.pumpAndSettle();

      expect(find.text('Halo, Sinta 👋'), findsOneWidget);
    });
  });
}
