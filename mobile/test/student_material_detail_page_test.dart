import 'dart:convert';
import 'dart:io';

import 'package:akseskelas_mobile/student_material_detail_page.dart';
import 'package:akseskelas_mobile/student_materials_page.dart';
import 'package:akseskelas_mobile/student_material_video.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:pdfrx/pdfrx.dart';

const _token = 'test-token';
final _detailUri = Uri.parse('http://localhost/api/student/materials/12');
final _classroom = <String, dynamic>{
  'name': 'VII B',
  'academic_year': '2026/2027',
  'school': {'name': 'Sekolah Pilot'},
};
final _pixel = base64Decode(
  'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/s4QAAAAASUVORK5CYII=',
);

Map<String, dynamic> _payload({
  String contentType = 'text',
  List<Map<String, dynamic>> attachments = const [],
  String body = 'Baris pertama\nBaris kedua',
  String? externalUrl,
}) => {
  'data': {
    'id': 12,
    'title': 'Sistem Tata Surya',
    'description': 'Materi IPA untuk kelas VII.',
    'content_type': contentType,
    'body': body,
    'external_url': externalUrl,
    'status': 'published',
    'published_at': '2026-11-28T10:00:00Z',
    'subject': {'id': 4, 'name': 'IPA'},
    'attachments': attachments,
  },
};

Map<String, dynamic> _attachment(int id, String name, String mime) => {
  'id': id,
  'original_name': name,
  'mime_type': mime,
  'file_size': 128,
};

Widget _app({
  required http.Client client,
  MaterialVideoControllerFactory? videoControllerFactory,
  Future<void> Function()? onSessionInvalid,
  Future<bool> Function(Uri uri)? openExternal,
}) => MaterialApp(
  home: StudentMaterialDetailPage(
    token: _token,
    detailEndpoint: _detailUri,
    classroom: _classroom,
    onHome: () {},
    onClass: () {},
    onMaterials: () {},
    onSessionInvalid: onSessionInvalid,
    openExternal: openExternal,
    videoControllerFactory:
        videoControllerFactory ?? _fakeVideoControllerFactory,
    client: client,
  ),
);

class _FakeVideoController implements MaterialVideoController {
  _FakeVideoController(this.uri, this.headers, this.onDispose) {
    _state.value = const MaterialVideoState(
      initialized: true,
      aspectRatio: 16 / 9,
    );
  }

  final Uri uri;
  final Map<String, String> headers;
  final VoidCallback onDispose;
  final ValueNotifier<MaterialVideoState> _state = ValueNotifier(
    const MaterialVideoState(),
  );

  @override
  ValueListenable<MaterialVideoState> get state => _state;

  @override
  Future<void> initialize() async {}

  @override
  Future<void> play() async {
    _state.value = const MaterialVideoState(
      initialized: true,
      playing: true,
      aspectRatio: 16 / 9,
    );
  }

  @override
  Future<void> pause() async {
    _state.value = const MaterialVideoState(
      initialized: true,
      aspectRatio: 16 / 9,
    );
  }

  @override
  Widget buildVideo() => const ColoredBox(color: Colors.black);

  @override
  Future<void> dispose() async {
    onDispose();
    _state.dispose();
  }
}

final List<_FakeVideoController> _fakeVideos = [];

MaterialVideoController _fakeVideoControllerFactory(
  Uri uri,
  Map<String, String> headers,
) {
  final controller = _FakeVideoController(uri, headers, () {});
  _fakeVideos.add(controller);
  return controller;
}

String _pdf() {
  final objects = <String>[
    '1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n',
    '2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n',
    '3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 20 20] /Contents 4 0 R >>\nendobj\n',
    '4 0 obj\n<< /Length 0 >>\nstream\n\nendstream\nendobj\n',
  ];
  final output = StringBuffer('%PDF-1.4\n');
  final offsets = <int>[0];
  for (final object in objects) {
    offsets.add(utf8.encode(output.toString()).length);
    output.write(object);
  }
  final xrefOffset = utf8.encode(output.toString()).length;
  output.write('xref\n0 5\n0000000000 65535 f \n');
  for (final offset in offsets.skip(1)) {
    output.write('${offset.toString().padLeft(10, '0')} 00000 n \n');
  }
  output.write(
    'trailer\n<< /Size 5 /Root 1 0 R >>\nstartxref\n$xrefOffset\n%%EOF',
  );
  return output.toString();
}

void main() {
  const secureStorageChannel = MethodChannel(
    'plugins.it_nomads.com/flutter_secure_storage',
  );
  setUp(() {
    _fakeVideos.clear();
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(secureStorageChannel, (call) async => null);
  });
  tearDown(() {
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(secureStorageChannel, null);
  });

  testWidgets('loads detail with API data and preserves text line breaks', (
    tester,
  ) async {
    final client = MockClient((request) async {
      expect(request.headers['Authorization'], 'Bearer $_token');
      return http.Response(jsonEncode(_payload()), 200);
    });

    await tester.pumpWidget(_app(client: client));
    await tester.pumpAndSettle();

    expect(find.text('Sistem Tata Surya'), findsOneWidget);
    expect(find.text('IPA'), findsOneWidget);
    expect(
      find.text('Kelas VII B · Sekolah Pilot · Tahun ajaran 2026/2027'),
      findsOneWidget,
    );
    expect(find.text('Materi IPA untuk kelas VII.'), findsOneWidget);
    expect(find.text('Baris pertama'), findsOneWidget);
    expect(find.text('Baris kedua'), findsOneWidget);
    expect(find.text('Nama Guru'), findsNothing);
  });

  testWidgets(
    'shows provider unavailable while keeping the material readable',
    (tester) async {
      final client = MockClient((request) async {
        if (request.url.path.endsWith('/student/ai-learning/availability')) {
          return http.Response(
            jsonEncode({
              'data': {'provider_configured': false},
            }),
            200,
          );
        }
        return http.Response(jsonEncode(_payload()), 200);
      });

      await tester.pumpWidget(_app(client: client));
      await tester.pumpAndSettle();

      expect(find.text('Baris pertama'), findsOneWidget);
      expect(
        find.textContaining('Provider AI belum dikonfigurasi.'),
        findsOneWidget,
      );
      expect(
        tester
            .widget<FilledButton>(
              find.widgetWithText(FilledButton, 'Jelaskan istilah'),
            )
            .onPressed,
        isNull,
      );
    },
  );

  testWidgets('opens a selected list item as an API-backed detail page', (
    tester,
  ) async {
    final client = MockClient((request) async {
      expect(request.headers['Authorization'], 'Bearer $_token');
      if (request.url.path.endsWith('/student/ai-learning/availability')) {
        return http.Response(
          jsonEncode({
            'data': {'provider_configured': true},
          }),
          200,
        );
      }
      if (request.url.path.endsWith('/my-class')) {
        return http.Response(
          jsonEncode({
            'data': {'class': _classroom},
          }),
          200,
        );
      }
      if (request.url.path == '/api/student/materials') {
        return http.Response(
          jsonEncode({
            'data': {
              'current_page': 1,
              'last_page': 1,
              'data': [
                {
                  'id': 12,
                  'title': 'Sistem Tata Surya',
                  'content_type': 'text',
                  'subject': {'name': 'IPA'},
                  'attachments': [],
                },
              ],
            },
          }),
          200,
        );
      }
      expect(request.url, _detailUri);
      return http.Response(jsonEncode(_payload()), 200);
    });

    await tester.pumpWidget(
      MaterialApp(
        home: StudentMaterialsPage(
          token: _token,
          materialsEndpoint: Uri.parse(
            'http://localhost/api/student/materials',
          ),
          myClassEndpoint: Uri.parse('http://localhost/api/student/my-class'),
          client: client,
          onHome: () {},
          onClass: () {},
          onOpenMaterial: (material, classroom) {
            Navigator.of(tester.element(find.byType(StudentMaterialsPage)))
                .push<void>(
                  MaterialPageRoute<void>(
                    builder: (context) => StudentMaterialDetailPage(
                      token: _token,
                      detailEndpoint: _detailUri,
                      classroom: classroom,
                      client: client,
                      onHome: () {},
                      onClass: () {},
                      onMaterials: () => Navigator.pop(context),
                    ),
                  ),
                );
          },
        ),
      ),
    );
    await tester.pumpAndSettle();

    await tester.tap(find.text('Sistem Tata Surya'));
    await tester.pumpAndSettle();

    expect(find.text('Detail Materi'), findsOneWidget);
    expect(find.text('Baris pertama'), findsOneWidget);
    expect(find.text('Baris kedua'), findsOneWidget);
  });

  testWidgets('shows an explicit empty state when there are no attachments', (
    tester,
  ) async {
    final client = MockClient(
      (_) async => http.Response(jsonEncode(_payload()), 200),
    );
    await tester.pumpWidget(_app(client: client));
    await tester.pumpAndSettle();
    expect(find.text('Materi ini tidak memiliki lampiran.'), findsOneWidget);
  });

  testWidgets('renders every private image attachment using Bearer auth', (
    tester,
  ) async {
    final paths = <String>[];
    final client = MockClient((request) async {
      expect(request.headers['Authorization'], 'Bearer $_token');
      paths.add(request.url.path);
      if (request.url.path == _detailUri.path) {
        return http.Response(
          jsonEncode(
            _payload(
              contentType: 'image',
              attachments: [
                _attachment(31, 'diagram-1.png', 'image/png'),
                _attachment(32, 'diagram-2.png', 'image/png'),
              ],
            ),
          ),
          200,
        );
      }
      return http.Response.bytes(
        _pixel,
        200,
        headers: {'content-type': 'image/png'},
      );
    });
    await tester.pumpWidget(_app(client: client));
    await tester.pumpAndSettle();

    expect(find.text('diagram-1.png'), findsOneWidget);
    expect(find.text('diagram-2.png'), findsOneWidget);
    expect(find.byType(Image), findsNWidgets(2));
    expect(paths, contains('/api/student/materials/12/attachments/31'));
    expect(paths, contains('/api/student/materials/12/attachments/32'));

    final firstImage = find.bySemanticsLabel('Perbesar gambar diagram-1.png');
    await tester.ensureVisible(firstImage);
    await tester.pumpAndSettle();
    await tester.tap(firstImage);
    await tester.pumpAndSettle();
    expect(find.text('Tutup gambar'), findsNothing);
    expect(find.byType(InteractiveViewer), findsOneWidget);
  });

  testWidgets('loads private PDF bytes into the in-app PDF viewer', (
    tester,
  ) async {
    var attachmentRequest = false;
    final client = MockClient((request) async {
      expect(request.headers['Authorization'], 'Bearer $_token');
      if (request.url.path == _detailUri.path) {
        return http.Response(
          jsonEncode(
            _payload(
              contentType: 'pdf',
              attachments: [_attachment(33, 'materi.pdf', 'application/pdf')],
            ),
          ),
          200,
        );
      }
      attachmentRequest = true;
      return http.Response.bytes(utf8.encode(_pdf()), 200);
    });
    await tester.pumpWidget(_app(client: client));
    await tester.pumpAndSettle(const Duration(milliseconds: 100));

    expect(attachmentRequest, isTrue);
    expect(find.text('materi.pdf'), findsOneWidget);
    expect(find.byType(PdfViewer), findsOneWidget);
  });

  testWidgets('rejects unsafe URLs and opens valid HTTP links externally', (
    tester,
  ) async {
    Uri? opened;
    MockClient linkClient(String url) => MockClient(
      (_) async => http.Response(
        jsonEncode(_payload(contentType: 'link', externalUrl: url)),
        200,
      ),
    );

    for (final url in [
      'https://example.org/materi',
      'http://example.org/materi',
    ]) {
      await tester.pumpWidget(
        _app(
          client: linkClient(url),
          openExternal: (uri) async {
            opened = uri;
            return true;
          },
        ),
      );
      await tester.pumpAndSettle();
      final openLinkButton = find.text('Buka tautan');
      await tester.ensureVisible(openLinkButton);
      await tester.pumpAndSettle();
      await tester.tap(openLinkButton);
      await tester.pumpAndSettle();
      expect(opened, Uri.parse(url));
    }

    var unsafeOpenAttempts = 0;
    for (final url in [
      'javascript:alert(1)',
      'data:text/html,<script>alert(1)</script>',
      'file:///etc/passwd',
      'mailto:student@example.org',
      '//example.org/materi',
    ]) {
      await tester.pumpWidget(
        _app(
          client: linkClient(url),
          openExternal: (_) async {
            unsafeOpenAttempts++;
            return true;
          },
        ),
      );
      await tester.pumpAndSettle();
      expect(find.text('Buka tautan'), findsNothing, reason: url);
      expect(
        find.text('Tautan tidak tersedia atau tidak menggunakan HTTP/HTTPS.'),
        findsOneWidget,
        reason: url,
      );
    }
    expect(unsafeOpenAttempts, 0);
  });

  testWidgets('verifies byte-range and supplies authenticated video headers', (
    tester,
  ) async {
    final ranges = <String?>[];
    final client = MockClient((request) async {
      expect(request.headers['Authorization'], 'Bearer $_token');
      if (request.url.path == '/api/student/ai-learning/availability') {
        return http.Response(
          jsonEncode({
            'data': {'provider_configured': false},
          }),
          200,
        );
      }
      if (request.url.path == _detailUri.path) {
        return http.Response(
          jsonEncode(
            _payload(
              contentType: 'video',
              attachments: [_attachment(34, 'lesson.mp4', 'video/mp4')],
            ),
          ),
          200,
        );
      }
      ranges.add(request.headers['Range']);
      return http.Response.bytes(
        [0],
        206,
        headers: {'content-range': 'bytes 0-0/1'},
      );
    });
    var disposed = false;
    MaterialVideoController factory(Uri uri, Map<String, String> headers) {
      expect(uri.path, '/api/student/materials/12/attachments/34');
      expect(headers['Authorization'], 'Bearer $_token');
      final controller = _FakeVideoController(
        uri,
        headers,
        () => disposed = true,
      );
      _fakeVideos.add(controller);
      return controller;
    }

    await tester.pumpWidget(
      _app(client: client, videoControllerFactory: factory),
    );
    await tester.pumpAndSettle();
    expect(ranges, ['bytes=0-0']);
    expect(find.byType(StudentMaterialVideoPlayer), findsOneWidget);
    final playButton = find.byTooltip('Putar video');
    await tester.ensureVisible(playButton);
    await tester.pumpAndSettle();
    await tester.tap(playButton);
    await tester.pumpAndSettle();
    expect(find.byTooltip('Jeda video'), findsOneWidget);
    await tester.pumpWidget(const MaterialApp(home: SizedBox.shrink()));
    await tester.pumpAndSettle();
    expect(disposed, isTrue);
  });

  testWidgets(
    'forwards 401 through session callback and distinguishes API errors',
    (tester) async {
      var invalidated = false;
      final client = MockClient((_) async => http.Response('', 401));
      await tester.pumpWidget(
        _app(client: client, onSessionInvalid: () async => invalidated = true),
      );
      await tester.pumpAndSettle();
      expect(invalidated, isTrue);
      expect(
        find.text('Sesi Anda telah berakhir. Silakan masuk kembali.'),
        findsOneWidget,
      );
    },
  );

  for (final status in [403, 404, 409, 500]) {
    testWidgets('shows the correct safe state for HTTP $status', (
      tester,
    ) async {
      final client = MockClient((_) async => http.Response('', status));
      await tester.pumpWidget(_app(client: client));
      await tester.pumpAndSettle();
      final message = switch (status) {
        403 => 'Anda tidak memiliki akses ke materi ini.',
        404 => 'Materi tidak ditemukan atau tidak tersedia.',
        409 =>
          'Data kelas belum konsisten. Silakan hubungi administrator sekolah.',
        _ => 'Server sedang mengalami kendala. Coba lagi beberapa saat.',
      };
      expect(find.text(message), findsOneWidget);
    });
  }

  testWidgets('keeps session on network failure and retries successfully', (
    tester,
  ) async {
    var attempts = 0;
    final client = MockClient((request) async {
      if (request.url.path.endsWith('/student/ai-learning/availability')) {
        return http.Response(
          jsonEncode({
            'data': {'provider_configured': true},
          }),
          200,
        );
      }
      attempts++;
      if (attempts == 1) throw const SocketException('offline');
      return http.Response(jsonEncode(_payload()), 200);
    });
    await tester.pumpWidget(_app(client: client));
    await tester.pumpAndSettle();
    expect(find.textContaining('Token tetap tersimpan'), findsOneWidget);
    await tester.tap(find.text('Coba lagi'));
    await tester.pumpAndSettle();
    expect(find.text('Sistem Tata Surya'), findsOneWidget);
    expect(attempts, 2);
  });

  testWidgets('supports 360, 390, and 411 pixel phone widths', (tester) async {
    final client = MockClient(
      (_) async => http.Response(
        jsonEncode(_payload(body: 'Konten panjang\n' * 18)),
        200,
      ),
    );
    for (final size in [
      const Size(360, 800),
      const Size(390, 844),
      const Size(411, 914),
    ]) {
      tester.view.physicalSize = size;
      tester.view.devicePixelRatio = 1;
      await tester.pumpWidget(_app(client: client));
      await tester.pumpAndSettle();
      expect(tester.takeException(), isNull);
      expect(find.text('Sistem Tata Surya'), findsOneWidget);
    }
    addTearDown(tester.view.resetPhysicalSize);
  });
}
