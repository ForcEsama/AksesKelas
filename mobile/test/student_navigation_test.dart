import 'package:akseskelas_mobile/student_navigation_bar.dart';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  testWidgets('materials opens while unfinished destinations stay disabled', (
    tester,
  ) async {
    var actionCount = 0;
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          bottomNavigationBar: StudentNavigationBar(
            selectedSection: StudentNavigationSection.home,
            onHome: () => actionCount++,
            onClass: () => actionCount++,
            onMaterials: () => actionCount++,
          ),
        ),
      ),
    );

    expect(find.text('Beranda'), findsOneWidget);
    expect(find.text('Kelas Saya'), findsOneWidget);
    expect(find.text('Materi'), findsOneWidget);
    expect(find.text('Progres'), findsOneWidget);
    expect(find.text('Segera Hadir'), findsOneWidget);

    await tester.tap(find.text('Materi'));
    expect(actionCount, 1);
    expect(find.text('Bagian ini belum tersedia.'), findsNothing);

    await tester.tap(find.text('Kelas Saya'));
    await tester.tap(find.text('Materi'));
    expect(actionCount, 3);
  });

  testWidgets('five destinations fit common phone widths without overflow', (
    tester,
  ) async {
    for (final size in [
      const Size(360, 800),
      const Size(390, 844),
      const Size(411, 914),
    ]) {
      tester.view.physicalSize = size;
      tester.view.devicePixelRatio = 1;
      await tester.pumpWidget(
        MaterialApp(
          home: Scaffold(
            bottomNavigationBar: StudentNavigationBar(
              selectedSection: StudentNavigationSection.home,
              onHome: () {},
              onClass: () {},
              onMaterials: () {},
            ),
          ),
        ),
      );
      await tester.pump();

      expect(tester.takeException(), isNull);
      expect(find.text('Segera Hadir'), findsOneWidget);
    }

    addTearDown(tester.view.resetPhysicalSize);
  });

  testWidgets('More menu lists unavailable pages without navigation actions', (
    tester,
  ) async {
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          bottomNavigationBar: StudentNavigationBar(
            selectedSection: StudentNavigationSection.home,
            onHome: () {},
            onClass: () {},
            onMaterials: () {},
          ),
        ),
      ),
    );

    await tester.tap(find.text('Lainnya'));
    await tester.pumpAndSettle();

    expect(find.text('Tugas & Evaluasi'), findsOneWidget);
    expect(find.text('Bookmark'), findsOneWidget);
    expect(find.text('Notifikasi'), findsOneWidget);
    expect(find.text('Profil Saya'), findsOneWidget);
    expect(find.text('Pengaturan Aksesibilitas'), findsOneWidget);
    expect(find.text('Segera Hadir'), findsNWidgets(6));
  });

  testWidgets('accessibility settings become a working More destination', (
    tester,
  ) async {
    var accessibilityOpens = 0;
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          bottomNavigationBar: StudentNavigationBar(
            selectedSection: StudentNavigationSection.home,
            onHome: () {},
            onClass: () {},
            onMaterials: () {},
            onAccessibility: () => accessibilityOpens++,
          ),
        ),
      ),
    );

    await tester.tap(find.text('Lainnya'));
    await tester.pumpAndSettle();
    expect(find.text('Pengaturan Aksesibilitas'), findsOneWidget);
    expect(find.text('Segera Hadir'), findsNWidgets(5));
    await tester.tap(find.text('Pengaturan Aksesibilitas'));
    await tester.pumpAndSettle();
    expect(accessibilityOpens, 1);
  });
}
