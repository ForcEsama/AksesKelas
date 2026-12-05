import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';

import 'package:material_ui/material_ui.dart';
import 'package:http/http.dart' as http;
import 'package:pdfrx/pdfrx.dart';
import 'package:url_launcher/url_launcher.dart';

import 'app_icon.dart';
import 'student_material_video.dart';
import 'student_navigation_bar.dart';

const _mediumBlue = Color(0xff287f83);
const _darkBlue = Color(0xff25243f);
const _orange = Color(0xfff7ad19);
const _surface = Color(0xfff3f7fa);

enum _FailureKind {
  unauthorized,
  forbidden,
  notFound,
  conflict,
  server,
  network,
  invalid,
}

class _DetailFailure implements Exception {
  const _DetailFailure(this.kind);

  final _FailureKind kind;
}

class _SessionHandled implements Exception {
  const _SessionHandled();
}

class StudentMaterialDetailPage extends StatefulWidget {
  const StudentMaterialDetailPage({
    required this.token,
    required this.detailEndpoint,
    required this.classroom,
    required this.onHome,
    required this.onClass,
    required this.onMaterials,
    this.onLogout,
    this.onAccessibility,
    this.onSessionInvalid,
    this.client,
    this.openExternal,
    this.videoControllerFactory = _defaultVideoControllerFactory,
    super.key,
  });

  final String token;
  final Uri detailEndpoint;
  final Map<String, dynamic>? classroom;
  final VoidCallback onHome;
  final VoidCallback onClass;
  final VoidCallback onMaterials;
  final Future<void> Function()? onLogout;
  final VoidCallback? onAccessibility;
  final Future<void> Function()? onSessionInvalid;
  final http.Client? client;
  final Future<bool> Function(Uri uri)? openExternal;
  final MaterialVideoControllerFactory videoControllerFactory;

  static MaterialVideoController _defaultVideoControllerFactory(
    Uri uri,
    Map<String, String> headers,
  ) => PluginMaterialVideoController(uri, headers);

  @override
  State<StudentMaterialDetailPage> createState() =>
      _StudentMaterialDetailPageState();
}

class _StudentMaterialDetailPageState extends State<StudentMaterialDetailPage> {
  http.Client? _ownedClient;
  final Map<int, Future<Uint8List>> _attachmentBytes = {};
  final Map<int, Future<void>> _videoRangeChecks = {};
  Map<String, dynamic>? _material;
  _DetailFailure? _failure;
  bool _loading = true;
  int _detailRequestVersion = 0;

  http.Client get _client => widget.client ?? (_ownedClient ??= http.Client());

  Map<String, String> get _headers => {
    'Accept': 'application/json',
    'Authorization': 'Bearer ${widget.token}',
  };

  @override
  void initState() {
    super.initState();
    _loadDetail();
  }

  @override
  void didUpdateWidget(covariant StudentMaterialDetailPage oldWidget) {
    super.didUpdateWidget(oldWidget);

    if (oldWidget.detailEndpoint != widget.detailEndpoint ||
        oldWidget.token != widget.token ||
        oldWidget.client != widget.client) {
      _attachmentBytes.clear();
      _videoRangeChecks.clear();
      _material = null;
      _loadDetail();
    }
  }

  @override
  void dispose() {
    _detailRequestVersion++;
    _ownedClient?.close();
    super.dispose();
  }

  Uri _attachmentUri(Object? id) => widget.detailEndpoint.replace(
    path:
        '${widget.detailEndpoint.path.replaceFirst(RegExp(r'/+$'), '')}/attachments/${Uri.encodeComponent('$id')}',
    query: null,
    fragment: null,
  );

  Future<http.Response> _get(
    Uri uri, {
    Map<String, String>? extraHeaders,
  }) async {
    late final http.Response response;
    try {
      response = await _client
          .get(uri, headers: {..._headers, ...?extraHeaders})
          .timeout(const Duration(seconds: 20));
    } on TimeoutException {
      throw const _DetailFailure(_FailureKind.network);
    } on SocketException {
      throw const _DetailFailure(_FailureKind.network);
    } on http.ClientException {
      throw const _DetailFailure(_FailureKind.network);
    }

    if (response.statusCode == 401) {
      if (widget.onSessionInvalid != null) {
        await widget.onSessionInvalid!.call();
        throw const _SessionHandled();
      }
      throw const _DetailFailure(_FailureKind.unauthorized);
    }
    if (response.statusCode == 403) {
      throw const _DetailFailure(_FailureKind.forbidden);
    }
    if (response.statusCode == 404) {
      throw const _DetailFailure(_FailureKind.notFound);
    }
    if (response.statusCode == 409) {
      throw const _DetailFailure(_FailureKind.conflict);
    }
    if (response.statusCode >= 500) {
      throw const _DetailFailure(_FailureKind.server);
    }
    if (response.statusCode >= 400) {
      throw const _DetailFailure(_FailureKind.invalid);
    }

    return response;
  }

  Future<void> _loadDetail() async {
    final requestVersion = ++_detailRequestVersion;
    setState(() {
      _loading = true;
      _failure = null;
    });

    try {
      final response = await _get(widget.detailEndpoint);
      final decoded = jsonDecode(response.body);
      if (decoded is! Map<String, dynamic> ||
          decoded['data'] is! Map<String, dynamic>) {
        throw const _DetailFailure(_FailureKind.invalid);
      }
      final material = decoded['data'] as Map<String, dynamic>;
      if (material['attachments'] is! List) {
        throw const _DetailFailure(_FailureKind.invalid);
      }
      if (!mounted || requestVersion != _detailRequestVersion) return;
      setState(() {
        _material = material;
        _loading = false;
      });
    } on _SessionHandled {
      if (mounted && requestVersion == _detailRequestVersion) {
        setState(() {
          _failure = const _DetailFailure(_FailureKind.unauthorized);
          _loading = false;
        });
      }
    } on _DetailFailure catch (failure) {
      if (mounted && requestVersion == _detailRequestVersion) {
        setState(() {
          _failure = failure;
          _loading = false;
        });
      }
    } on FormatException {
      if (mounted && requestVersion == _detailRequestVersion) {
        setState(() {
          _failure = const _DetailFailure(_FailureKind.invalid);
          _loading = false;
        });
      }
    }
  }

  Future<Uint8List> _loadAttachment(int id) =>
      _attachmentBytes.putIfAbsent(id, () async {
        final response = await _get(_attachmentUri(id));
        if (response.statusCode != 200) {
          throw const _DetailFailure(_FailureKind.invalid);
        }
        if (response.bodyBytes.isEmpty) {
          throw const _DetailFailure(_FailureKind.invalid);
        }
        return response.bodyBytes;
      });

  void _retryAttachment(int id, {bool video = false}) {
    setState(() {
      _attachmentBytes.remove(id);
      if (video) _videoRangeChecks.remove(id);
    });
  }

  String _failureMessage(_DetailFailure failure) => switch (failure.kind) {
    _FailureKind.unauthorized =>
      'Sesi Anda telah berakhir. Silakan masuk kembali.',
    _FailureKind.forbidden => 'Anda tidak memiliki akses ke materi ini.',
    _FailureKind.notFound => 'Materi tidak ditemukan atau tidak tersedia.',
    _FailureKind.conflict =>
      'Data kelas belum konsisten. Silakan hubungi administrator sekolah.',
    _FailureKind.server =>
      'Server sedang mengalami kendala. Coba lagi beberapa saat.',
    _FailureKind.network => 'Koneksi terputus. Token tetap tersimpan; periksa jaringan lalu coba lagi.',
    _FailureKind.invalid => 'Data materi atau lampiran tidak dapat dibaca.',
  };

  String? _formatDate(Object? value) {
    if (value is! String) return null;
    final date = DateTime.tryParse(value)?.toLocal();
    if (date == null) return null;
    return MaterialLocalizations.of(context).formatMediumDate(date);
  }

  String? _classLabel() {
    final classroom = widget.classroom;
    if (classroom == null) return null;
    final school = classroom['school'];
    final schoolName = school is Map<String, dynamic> ? school['name'] : null;
    return [
      classroom['name'] == null ? null : 'Kelas ${classroom['name']}',
      schoolName?.toString(),
      classroom['academic_year'] == null
          ? null
          : 'Tahun ajaran ${classroom['academic_year']}',
    ].whereType<String>().where((value) => value.isNotEmpty).join(' · ');
  }

  Widget _metadataChip(String label, AppIconName icon) => Container(
    constraints: const BoxConstraints(maxWidth: 330),
    padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
    decoration: BoxDecoration(
      color: const Color(0xffeaf7fa),
      borderRadius: BorderRadius.circular(9),
      border: Border.all(color: const Color(0xffcce7ed)),
    ),
    child: Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        AppIcon(name: icon, size: 16, color: _darkBlue),
        const SizedBox(width: 7),
        Flexible(
          child: Text(
            label,
            style: const TextStyle(color: _darkBlue, fontSize: 12),
          ),
        ),
      ],
    ),
  );

  Widget _section({required String title, required Widget child}) => Padding(
    padding: const EdgeInsets.only(top: 20),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Container(
              width: 3,
              height: 20,
              decoration: BoxDecoration(
                color: _orange,
                borderRadius: BorderRadius.circular(2),
              ),
            ),
            const SizedBox(width: 9),
            Expanded(
              child: Text(
                title,
                style: const TextStyle(
                  color: _darkBlue,
                  fontSize: 17,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 12),
        child,
      ],
    ),
  );

  Widget _failurePanel(_DetailFailure failure) => _DetailMessage(
    icon: AppIconName.alert,
    title: 'Detail materi belum dapat dimuat',
    message: _failureMessage(failure),
    actionLabel: 'Coba lagi',
    onAction: _loadDetail,
  );

  Widget _attachmentCard(Map<String, dynamic> attachment, String contentType) {
    final idValue = attachment['id'];
    final id = idValue is int ? idValue : int.tryParse('$idValue');
    if (id == null) {
      return const _DetailMessage(
        icon: AppIconName.alert,
        title: 'Lampiran tidak valid',
        message: 'ID lampiran tidak tersedia.',
      );
    }

    final mime = attachment['mime_type']?.toString() ?? '';
    final name = attachment['original_name']?.toString() ?? 'Lampiran materi';
    final type = contentType == 'pdf' || mime == 'application/pdf'
        ? 'pdf'
        : contentType == 'image' || mime.startsWith('image/')
        ? 'image'
        : contentType == 'video' || mime.startsWith('video/')
        ? 'video'
        : 'file';
    final size = int.tryParse('${attachment['file_size']}');
    final details = size == null || size <= 0
        ? null
        : '${(size / 1024).toStringAsFixed(1)} KB';

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: const Color(0xfffbfdfe),
        border: Border.all(color: const Color(0xffdce9ef)),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            name,
            style: const TextStyle(
              color: _darkBlue,
              fontSize: 14,
              fontWeight: FontWeight.w700,
            ),
          ),
          if (details != null) ...[
            const SizedBox(height: 3),
            Text(
              details,
              style: const TextStyle(color: Color(0xff496978), fontSize: 12),
            ),
          ],
          const SizedBox(height: 10),
          if (type == 'pdf') _pdfAttachment(id, name, _loadAttachment(id)),
          if (type == 'image') _imageAttachment(id, name, _loadAttachment(id)),
          if (type == 'video') _videoAttachment(id),
          if (type == 'file')
            const Text('Format lampiran ini belum didukung di aplikasi.'),
        ],
      ),
    );
  }

  Widget _attachmentError(int id, {bool video = false}) => _DetailMessage(
    icon: AppIconName.alert,
    title: 'Lampiran tidak dapat dibuka',
    message: 'Periksa koneksi Anda, lalu coba lagi.',
    actionLabel: 'Coba lagi',
    onAction: () => _retryAttachment(id, video: video),
  );

  Widget _pdfAttachment(
    int id,
    String name,
    Future<Uint8List> bytes,
  ) => FutureBuilder<Uint8List>(
    future: bytes,
    builder: (context, snapshot) {
      if (snapshot.hasError) return _attachmentError(id);
      if (!snapshot.hasData) return const _AttachmentLoading();
      return SizedBox(
        height: 520,
        child: ClipRRect(
          borderRadius: BorderRadius.circular(9),
          child: PdfViewer.data(
            snapshot.data!,
            sourceName: name,
            params: PdfViewerParams(
              errorBannerBuilder: (context, error, stackTrace, documentRef) =>
                  const _DetailMessage(
                    icon: AppIconName.alert,
                    title: 'PDF tidak dapat dibaca',
                    message:
                        'Dokumen mungkin rusak atau formatnya tidak valid.',
                  ),
            ),
          ),
        ),
      );
    },
  );

  Widget _imageAttachment(int id, String name, Future<Uint8List> bytes) =>
      FutureBuilder<Uint8List>(
        future: bytes,
        builder: (context, snapshot) {
          if (snapshot.hasError) return _attachmentError(id);
          if (!snapshot.hasData) return const _AttachmentLoading();
          final image = snapshot.data!;
          return Semantics(
            button: true,
            label: 'Perbesar gambar $name',
            child: GestureDetector(
              behavior: HitTestBehavior.opaque,
              onTap: () => showDialog<void>(
                context: context,
                builder: (dialogContext) => Dialog.fullscreen(
                  backgroundColor: _darkBlue,
                  child: SafeArea(
                    child: Stack(
                      children: [
                        Positioned.fill(
                          child: InteractiveViewer(
                            minScale: 0.8,
                            maxScale: 4,
                            child: Center(
                              child: Image.memory(image, fit: BoxFit.contain),
                            ),
                          ),
                        ),
                        Positioned(
                          top: 8,
                          right: 8,
                          child: IconButton(
                            tooltip: 'Tutup gambar',
                            onPressed: () => Navigator.pop(dialogContext),
                            icon: const AppIcon(
                              name: AppIconName.close,
                              color: Colors.white,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxHeight: 520),
                child: Center(
                  child: Image.memory(
                    image,
                    width: double.infinity,
                    fit: BoxFit.contain,
                    semanticLabel: name,
                  ),
                ),
              ),
            ),
          );
        },
      );

  Widget _videoAttachment(int id) => FutureBuilder<void>(
    future: _videoRangeChecks.putIfAbsent(id, () async {
      final response = await _get(
        _attachmentUri(id),
        extraHeaders: const {'Accept': '*/*', 'Range': 'bytes=0-0'},
      );
      if (response.statusCode != 206 || response.bodyBytes.length != 1) {
        throw const _DetailFailure(_FailureKind.invalid);
      }
    }),
    builder: (context, snapshot) {
      if (snapshot.hasError) return _attachmentError(id, video: true);
      if (snapshot.connectionState != ConnectionState.done) {
        return const _AttachmentLoading();
      }
      return StudentMaterialVideoPlayer(
        key: ValueKey('video-$id'),
        controllerFactory: widget.videoControllerFactory,
        uri: _attachmentUri(id),
        headers: {..._headers, 'Accept': '*/*'},
        onRetry: () => _retryAttachment(id, video: true),
      );
    },
  );

  Widget _renderMaterial(Map<String, dynamic> material) {
    final subject = material['subject'];
    final subjectName = subject is Map<String, dynamic>
        ? subject['name']?.toString()
        : null;
    final published = _formatDate(material['published_at']);
    final metadata = <Widget>[
      if (subjectName != null && subjectName.isNotEmpty)
        _metadataChip(subjectName, AppIconName.book),
      if (_classLabel() case final label? when label.isNotEmpty)
        _metadataChip(label, AppIconName.school),
      if (published != null)
        _metadataChip('Diterbitkan $published', AppIconName.calendar),
    ];
    final description = material['description']?.toString();
    final body = material['body']?.toString() ?? '';
    final contentType = material['content_type']?.toString() ?? '';
    final attachments = (material['attachments'] as List)
        .whereType<Map<String, dynamic>>()
        .toList();

    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: Colors.white,
        border: Border.all(color: const Color(0xffdce9ef)),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            _contentLabel(contentType),
            style: const TextStyle(
              color: _mediumBlue,
              fontSize: 12,
              fontWeight: FontWeight.w700,
            ),
          ),
          const SizedBox(height: 6),
          Text(
            material['title']?.toString() ?? 'Materi Pembelajaran',
            style: const TextStyle(
              color: _darkBlue,
              fontSize: 24,
              height: 1.2,
              fontWeight: FontWeight.w800,
            ),
          ),
          if (metadata.isNotEmpty) ...[
            const SizedBox(height: 14),
            Wrap(spacing: 8, runSpacing: 8, children: metadata),
          ],
          if (description != null && description.trim().isNotEmpty)
            _section(
              title: 'Deskripsi',
              child: SelectableText(
                description,
                style: const TextStyle(color: _darkBlue, height: 1.55),
              ),
            ),
          if (contentType == 'text')
            _section(
              title: 'Isi materi',
              child: SelectableText(
                body.isEmpty ? 'Konten materi belum tersedia.' : body,
                style: const TextStyle(
                  color: _darkBlue,
                  fontSize: 15,
                  height: 1.65,
                ),
              ),
            ),
          if (contentType == 'link') _linkContent(material['external_url']),
          _section(
            title: attachments.isEmpty
                ? 'Lampiran'
                : 'Lampiran (${attachments.length})',
            child: attachments.isEmpty
                ? const Text(
                    'Materi ini tidak memiliki lampiran.',
                    style: TextStyle(color: Color(0xff496978)),
                  )
                : Column(
                    children: [
                      for (final attachment in attachments)
                        _attachmentCard(attachment, contentType),
                    ],
                  ),
          ),
        ],
      ),
    );
  }

  String _contentLabel(String type) => switch (type) {
    'pdf' => 'PDF',
    'image' => 'Gambar',
    'video' => 'Video',
    'link' => 'Tautan',
    'text' => 'Bacaan',
    _ => 'Materi',
  };

  Widget _linkContent(Object? value) {
    final uri = _safeHttpUri(value);
    return _section(
      title: 'Tautan materi',
      child: uri != null
          ? Wrap(
              crossAxisAlignment: WrapCrossAlignment.center,
              spacing: 8,
              children: [
                SelectableText(
                  uri.toString(),
                  style: const TextStyle(color: _darkBlue, height: 1.5),
                ),
                OutlinedButton.icon(
                  onPressed: () => _openExternal(uri),
                  icon: const AppIcon(name: AppIconName.externalLink),
                  label: const Text('Buka tautan'),
                ),
              ],
            )
          : const Text(
              'Tautan tidak tersedia atau tidak menggunakan HTTP/HTTPS.',
              style: TextStyle(color: _darkBlue),
            ),
    );
  }

  Uri? _safeHttpUri(Object? value) {
    if (value is! String || value.trim().isEmpty) return null;

    final uri = Uri.tryParse(value.trim());
    if (uri == null ||
        !uri.hasAuthority ||
        uri.host.isEmpty ||
        uri.userInfo.isNotEmpty ||
        !const {'http', 'https'}.contains(uri.scheme.toLowerCase())) {
      return null;
    }

    return uri;
  }

  Future<void> _openExternal(Uri uri) async {
    try {
      final opened =
          await (widget.openExternal?.call(uri) ??
              launchUrl(uri, mode: LaunchMode.externalApplication));
      if (!opened && mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Browser tidak dapat membuka tautan ini.'),
          ),
        );
      }
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Browser tidak dapat membuka tautan ini.'),
          ),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    backgroundColor: _surface,
    appBar: AppBar(
      title: const Text('Detail Materi'),
      backgroundColor: Colors.white,
      foregroundColor: _darkBlue,
      elevation: 0,
      leading: IconButton(
        tooltip: 'Kembali ke daftar materi',
        icon: const AppIcon(name: AppIconName.arrowLeft),
        onPressed: () => Navigator.maybePop(context),
      ),
    ),
    body: _loading
        ? const Center(child: CircularProgressIndicator(color: _mediumBlue))
        : _failure != null
        ? Center(
            child: SingleChildScrollView(
              padding: const EdgeInsets.all(20),
              child: _failurePanel(_failure!),
            ),
          )
        : RefreshIndicator(
            onRefresh: _loadDetail,
            child: ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
              children: [_renderMaterial(_material!)],
            ),
          ),
    bottomNavigationBar: StudentNavigationBar(
      selectedSection: StudentNavigationSection.materials,
      onHome: widget.onHome,
      onClass: widget.onClass,
      onMaterials: widget.onMaterials,
      onAccessibility: widget.onAccessibility,
      onLogout: widget.onLogout,
    ),
  );
}

class _AttachmentLoading extends StatelessWidget {
  const _AttachmentLoading();

  @override
  Widget build(BuildContext context) => const SizedBox(
    height: 140,
    child: Center(child: CircularProgressIndicator(color: _mediumBlue)),
  );
}

class _DetailMessage extends StatelessWidget {
  const _DetailMessage({
    required this.icon,
    required this.title,
    required this.message,
    this.actionLabel,
    this.onAction,
  });

  final AppIconName icon;
  final String title;
  final String message;
  final String? actionLabel;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) => Container(
    width: double.infinity,
    padding: const EdgeInsets.all(18),
    decoration: BoxDecoration(
      color: Colors.white,
      borderRadius: BorderRadius.circular(14),
      border: Border.all(color: const Color(0xffdce9ef)),
    ),
    child: Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        AppIcon(name: icon, size: 26, color: _darkBlue),
        const SizedBox(height: 8),
        Text(
          title,
          textAlign: TextAlign.center,
          style: const TextStyle(
            color: _darkBlue,
            fontSize: 16,
            fontWeight: FontWeight.w700,
          ),
        ),
        const SizedBox(height: 5),
        Text(message, textAlign: TextAlign.center),
        if (actionLabel != null && onAction != null) ...[
          const SizedBox(height: 10),
          OutlinedButton(onPressed: onAction, child: Text(actionLabel!)),
        ],
      ],
    ),
  );
}
