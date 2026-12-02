import 'package:akseskelas_mobile/app_icon.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  testWidgets('every shared Lucide icon mapping builds', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        home: Wrap(
          children: [
            for (final name in AppIconName.values) AppIcon(name: name),
          ],
        ),
      ),
    );

    expect(find.byType(AppIcon), findsNWidgets(AppIconName.values.length));
    expect(tester.takeException(), isNull);
  });
}
