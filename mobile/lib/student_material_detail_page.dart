import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:flutter/services.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:material_ui/material_ui.dart';
import 'package:http/http.dart' as http;
import 'package:pdfrx/pdfrx.dart';
import 'package:url_launcher/url_launcher.dart';

import 'accessibility_preferences.dart';
import 'app_icon.dart';
import 'app_theme.dart';
import 'student_api_cache.dart';
import 'student_material_editorial.dart';
import 'student_material_video.dart';
import 'student_navigation_bar.dart';
import 'student_accessibility_state.dart';
import 'student_offline_store.dart';

const _mediumBlue = AksesKelasColors.brand;
const _darkBlue = AksesKelasColors.navy;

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
    this.onProgress,
    this.onBookmarks,
    this.onNotifications,
    this.onProfile,
    this.onLogout,
    this.onAccessibility,
    this.onEvaluations,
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
  final VoidCallback? onProgress;
  final VoidCallback? onBookmarks;
  final VoidCallback? onNotifications;
  final VoidCallback? onProfile;
  final Future<void> Function()? onLogout;
  final VoidCallback? onAccessibility;
  final VoidCallback? onEvaluations;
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

enum _MaterialLearningMode { standard, simplified, audio, visual }

class _StudentMaterialDetailPageState extends State<StudentMaterialDetailPage> {
  static const _bookmarkStorageKey = 'akseskelas_student_bookmarks_v1';
  static const _secureStorage = FlutterSecureStorage();
  static final Set<String> _memoryBookmarks = <String>{};

  http.Client? _ownedClient;
  final Map<int, Future<Uint8List>> _attachmentBytes = {};
  final Map<int, Future<void>> _videoRangeChecks = {};
  Map<String, dynamic>? _material;
  ParsedMaterialBody? _parsedBody;
  _MaterialLearningMode _activeMode = _MaterialLearningMode.standard;
  bool _bookmarked = false;
  bool _completed = false;
  bool _savedOffline = false;
  bool _loadedFromOffline = false;
  _DetailFailure? _failure;
  bool _loading = true;
  int _detailRequestVersion = 0;
  String _selectedText = '';
  bool _explanationConsent = false;
  bool _explanationLoading = false;
  String? _explanationError;
  Map<String, dynamic>? _explanation;
  int _explanationRequestVersion = 0;
  bool _aiAvailabilityLoading = true;
  bool? _aiProviderConfigured;
  String? _aiAvailabilityError;
  int _aiAvailabilityRequestVersion = 0;

  http.Client get _client => widget.client ?? (_ownedClient ??= http.Client());

  Map<String, String> get _headers => {
    'Accept': 'application/json',
    'Authorization': 'Bearer ${widget.token}',
  };

  @override
  void initState() {
    super.initState();
    _loadDetail();
    _loadAiAvailability();
  }

  @override
  void didUpdateWidget(covariant StudentMaterialDetailPage oldWidget) {
    super.didUpdateWidget(oldWidget);

    if (oldWidget.detailEndpoint != widget.detailEndpoint ||
        oldWidget.token != widget.token ||
        oldWidget.client != widget.client) {
      _attachmentBytes.clear();
      _videoRangeChecks.clear();
      _explanationRequestVersion++;
      _explanation = null;
      _explanationConsent = false;
      _material = null;
      _loadDetail();
      _loadAiAvailability();
    }
  }

  @override
  void dispose() {
    _detailRequestVersion++;
    _explanationRequestVersion++;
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
      final contentType = material['content_type']?.toString() ?? '';
      final parsedBody = contentType == 'text'
          ? ParsedMaterialBody.parse(material['body']?.toString())
          : null;
      final attachments = (material['attachments'] as List)
          .whereType<Map<String, dynamic>>()
          .toList();
      final preferences =
          StudentAccessibilityScope.maybeOf(context)?.preferences ??
          AccessibilityPreferences.defaults();
      final hasApprovedSimplification =
          material['simplified_body'] is String &&
          (material['simplified_body'] as String).trim().isNotEmpty;
      final hasSimplified =
          hasApprovedSimplification || (parsedBody?.hasSimplified ?? false);
      final hasVisual =
          parsedBody?.video != null ||
          (parsedBody?.hasVisualNotes ?? false) ||
          attachments.isNotEmpty;
      final readableBodyAvailable = parsedBody != null
          ? parsedBody.sections.entries.any(
              (entry) =>
                  entry.key != 'VIDEO PEMBELAJARAN' &&
                  entry.value.trim().isNotEmpty,
            )
          : (material['body']?.toString().trim().isNotEmpty ?? false);
      final audioSupported =
          readableBodyAvailable ||
          (material['description']?.toString().trim().isNotEmpty ?? false);
      final initialMode =
          preferences.preferredMaterialFormat == 'simplified' && hasSimplified
          ? _MaterialLearningMode.simplified
          : preferences.preferredMaterialFormat == 'visual' && hasVisual
          ? _MaterialLearningMode.visual
          : preferences.preferredMaterialFormat == 'audio' && audioSupported
          ? _MaterialLearningMode.audio
          : _MaterialLearningMode.standard;

      final bookmarkId =
          material['id']?.toString() ?? widget.detailEndpoint.path;
      final isBookmarked = material['is_bookmarked'] is bool
          ? material['is_bookmarked'] as bool
          : await _readBookmarkState(bookmarkId);
      final isCompleted = material['is_completed'] == true;
      final savedOffline = await StudentOfflineStore.isSaved(
        widget.token,
        bookmarkId,
      );
      if (savedOffline) {
        unawaited(
          StudentOfflineStore.saveMaterial(widget.token, bookmarkId, material),
        );
      }
      final rawUrl = widget.detailEndpoint.toString();
      final apiCut = rawUrl.indexOf('/student/materials/');
      if (apiCut > 0) {
        unawaited(
          StudentOfflineStore.flushQueue(
            token: widget.token,
            client: _client,
            apiRoot: rawUrl.substring(0, apiCut),
          ),
        );
      }
      if (!mounted || requestVersion != _detailRequestVersion) return;

      setState(() {
        _material = material;
        _parsedBody = parsedBody;
        _activeMode = initialMode;
        _bookmarked = isBookmarked;
        _completed = isCompleted;
        _savedOffline = savedOffline;
        _loadedFromOffline = false;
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
      if (failure.kind == _FailureKind.network) {
        final fallbackId = widget.detailEndpoint.pathSegments.isNotEmpty
            ? widget.detailEndpoint.pathSegments.last
            : widget.detailEndpoint.path;
        final offlineMat = await StudentOfflineStore.getMaterial(
          widget.token,
          fallbackId,
        );
        if (offlineMat != null &&
            mounted &&
            requestVersion == _detailRequestVersion) {
          final parsedBody =
              (offlineMat['content_type']?.toString() ?? '') == 'text'
              ? ParsedMaterialBody.parse(offlineMat['body']?.toString())
              : null;
          setState(() {
            _material = offlineMat;
            _parsedBody = parsedBody;
            _activeMode = _MaterialLearningMode.standard;
            _bookmarked = offlineMat['is_bookmarked'] == true;
            _completed = offlineMat['is_completed'] == true;
            _savedOffline = true;
            _loadedFromOffline = true;
            _failure = null;
            _loading = false;
          });
          return;
        }
      }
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

  Future<void> _loadAiAvailability() async {
    final requestVersion = ++_aiAvailabilityRequestVersion;
    if (mounted) {
      setState(() {
        _aiAvailabilityLoading = true;
        _aiAvailabilityError = null;
        _aiProviderConfigured = null;
      });
    }
    final endpoint = widget.detailEndpoint.replace(
      path: widget.detailEndpoint.path.replaceFirst(
        RegExp(r'/student/materials/\d+$'),
        '/student/ai-learning/availability',
      ),
      query: '',
    );
    try {
      final response = await _client
          .get(endpoint, headers: _headers)
          .timeout(const Duration(seconds: 15));
      if (requestVersion != _aiAvailabilityRequestVersion || !mounted) return;
      if (response.statusCode == 401) {
        setState(
          () => _aiAvailabilityError =
              'Sesi berakhir. Masuk kembali untuk melanjutkan.',
        );
        return;
      }
      if (response.statusCode != 200) {
        setState(
          () => _aiAvailabilityError =
              'Status bantuan AI belum dapat diperiksa (HTTP ${response.statusCode}).',
        );
        return;
      }
      final payload = jsonDecode(response.body) as Map<String, dynamic>;
      setState(
        () => _aiProviderConfigured =
            (payload['data']
                as Map<String, dynamic>?)?['provider_configured'] ==
            true,
      );
    } on TimeoutException {
      if (mounted && requestVersion == _aiAvailabilityRequestVersion) {
        setState(
          () =>
              _aiAvailabilityError = 'Status bantuan AI belum dapat diperiksa.',
        );
      }
    } on SocketException {
      if (mounted && requestVersion == _aiAvailabilityRequestVersion) {
        setState(
          () =>
              _aiAvailabilityError = 'Status bantuan AI belum dapat diperiksa.',
        );
      }
    } on FormatException {
      if (mounted && requestVersion == _aiAvailabilityRequestVersion) {
        setState(
          () => _aiAvailabilityError =
              'Respons status bantuan AI tidak dapat dibaca.',
        );
      }
    } on http.ClientException {
      if (mounted && requestVersion == _aiAvailabilityRequestVersion) {
        setState(
          () =>
              _aiAvailabilityError = 'Status bantuan AI belum dapat diperiksa.',
        );
      }
    } finally {
      if (mounted && requestVersion == _aiAvailabilityRequestVersion) {
        setState(() => _aiAvailabilityLoading = false);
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

  Future<bool> _readBookmarkState(String materialKey) async {
    try {
      final raw = await _secureStorage.read(key: _bookmarkStorageKey);
      if (raw != null && raw.isNotEmpty) {
        final decoded = jsonDecode(raw);
        if (decoded is List) {
          final keys = decoded.map((e) => '$e').toSet();
          _memoryBookmarks
            ..clear()
            ..addAll(keys);
          return keys.contains(materialKey);
        }
      }
    } on PlatformException {
      // Fallback to in-memory bookmark state in test or restricted environments
    } catch (_) {
      // Ignore malformed storage values and keep in-memory fallback
    }
    return _memoryBookmarks.contains(materialKey);
  }

  Uri _materialSubUri(String suffix) {
    final normalizedPath = widget.detailEndpoint.path.replaceFirst(
      RegExp(r'/+$'),
      '',
    );
    return widget.detailEndpoint.replace(path: '$normalizedPath/$suffix');
  }

  Future<void> _toggleBookmark(String materialKey) async {
    final nextValue = !_bookmarked;
    setState(() => _bookmarked = nextValue);
    try {
      final res = await _client
          .post(_materialSubUri('bookmark'), headers: _headers)
          .timeout(const Duration(seconds: 15));
      if (res.statusCode == 200) {
        final body = jsonDecode(res.body) as Map<String, dynamic>;
        final serverValue = body['data']?['bookmarked'] == true;
        if (mounted) setState(() => _bookmarked = serverValue);
      }
    } catch (_) {
      // Keep optimistic value + local cache when offline
    }
    if (_bookmarked) {
      _memoryBookmarks.add(materialKey);
    } else {
      _memoryBookmarks.remove(materialKey);
    }
    try {
      await _secureStorage.write(
        key: _bookmarkStorageKey,
        value: jsonEncode(_memoryBookmarks.toList()),
      );
    } on PlatformException {
      // Keep in-memory state when platform storage is unavailable
    } catch (_) {
      // Keep in-memory state
    }
  }

  Future<void> _toggleCompleted() async {
    final nextValue = !_completed;
    setState(() => _completed = nextValue);
    try {
      final res = await _client
          .post(
            _materialSubUri('progress'),
            headers: {..._headers, 'Content-Type': 'application/json'},
            body: jsonEncode({'is_completed': nextValue}),
          )
          .timeout(const Duration(seconds: 15));
      if (res.statusCode == 200) {
        final body = jsonDecode(res.body) as Map<String, dynamic>;
        final serverValue = body['data']?['is_completed'] == true;
        StudentApiCache.invalidateMatching(widget.token, '/student/lms/');
        StudentApiCache.invalidateMatching(widget.token, '/student/progress');
        if (mounted) setState(() => _completed = serverValue);
      }
    } catch (_) {
      final matId = _material?['id'];
      if (matId != null) {
        await StudentOfflineStore.enqueueAction(
          widget.token,
          path: '/student/materials/$matId/progress',
          payload: {'is_completed': nextValue},
        );
        if (mounted) {
          ScaffoldMessenger.of(context)
            ..hideCurrentSnackBar()
            ..showSnackBar(
              const SnackBar(
                content: Text(
                  'Status selesai disimpan ke antrean sinkronisasi offline.',
                ),
              ),
            );
        }
      } else if (mounted) {
        setState(() => _completed = !nextValue);
      }
    }
  }

  Future<void> _toggleSaveOffline() async {
    final material = _material;
    if (material == null) return;
    final idKey = material['id']?.toString() ?? widget.detailEndpoint.path;
    if (_savedOffline) {
      await StudentOfflineStore.removeMaterial(widget.token, idKey);
      if (!mounted) return;
      setState(() {
        _savedOffline = false;
        _loadedFromOffline = false;
      });
      ScaffoldMessenger.of(context)
        ..hideCurrentSnackBar()
        ..showSnackBar(
          const SnackBar(content: Text('Materi dihapus dari simpanan offline.')),
        );
    } else {
      await StudentOfflineStore.saveMaterial(widget.token, idKey, material);
      if (!mounted) return;
      setState(() => _savedOffline = true);
      ScaffoldMessenger.of(context)
        ..hideCurrentSnackBar()
        ..showSnackBar(
          const SnackBar(
            content: Text('Materi tersimpan untuk dibaca offline.'),
          ),
        );
    }
  }

  Widget _metadataBlock(String label, String value) => Column(
    crossAxisAlignment: CrossAxisAlignment.start,
    children: [
      Text(
        label,
        style: TextStyle(
          color: AksesKelasColors.mutedOf(context),
          fontSize: 11,
          fontWeight: FontWeight.w500,
        ),
      ),
      const SizedBox(height: 2),
      Text(
        value,
        style: TextStyle(
          color: AksesKelasColors.navyOf(context),
          fontSize: 13,
          fontWeight: FontWeight.w600,
        ),
      ),
    ],
  );

  Widget _modeButton({
    required _MaterialLearningMode mode,
    required String label,
    required bool available,
  }) {
    final selected = _activeMode == mode;
    final brandSolid = AksesKelasColors.brandSolidOf(context);
    return Material(
      color: selected
          ? brandSolid
          : available
          ? AksesKelasColors.surfaceOf(context)
          : AksesKelasColors.paperOf(context),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(9),
        side: BorderSide(
          color: selected ? brandSolid : AksesKelasColors.lineOf(context),
        ),
      ),
      child: InkWell(
        onTap: available ? () => setState(() => _activeMode = mode) : null,
        borderRadius: BorderRadius.circular(9),
        child: ConstrainedBox(
          constraints: const BoxConstraints(minHeight: 44),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 10),
            child: Center(
              widthFactor: 1,
              child: Text(
                label,
                style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                  color: selected
                      ? Colors.white
                      : available
                      ? AksesKelasColors.navyOf(context)
                      : AksesKelasColors.mutedOf(context)
                            .withValues(alpha: 0.6),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }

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
    final subjectName =
        (subject is Map<String, dynamic>
            ? subject['name']?.toString()
            : null) ??
        'Mata pelajaran belum tersedia';
    final currentClass = _classLabel() ?? 'Kelas aktif';
    final published = _formatDate(material['published_at']) ?? 'Belum tersedia';
    final description = material['description']?.toString() ?? '';
    final body = material['body']?.toString() ?? '';
    final contentType = material['content_type']?.toString() ?? '';
    final attachments = (material['attachments'] as List)
        .whereType<Map<String, dynamic>>()
        .toList();
    final parsed = _parsedBody;
    final video = parsed?.video;
    final approvedSimplification = material['simplified_body'] is String
        ? (material['simplified_body'] as String).trim()
        : '';
    final hasSimplified =
        approvedSimplification.isNotEmpty || (parsed?.hasSimplified ?? false);
    final hasVisual =
        video != null ||
        (parsed?.hasVisualNotes ?? false) ||
        attachments.isNotEmpty;
    final audioSupported =
        contentType == 'text' || description.trim().isNotEmpty;
    final bookmarkId = material['id']?.toString() ?? widget.detailEndpoint.path;
    final preferences =
        StudentAccessibilityScope.maybeOf(context)?.preferences ??
        AccessibilityPreferences.defaults();
    final completedButton = OutlinedButton.icon(
      onPressed: _toggleCompleted,
      style: OutlinedButton.styleFrom(
        backgroundColor: _completed
            ? AksesKelasColors.successSoftOf(context)
            : AksesKelasColors.surfaceOf(context),
        foregroundColor: _completed
            ? AksesKelasColors.successOf(context)
            : AksesKelasColors.navyOf(context),
        side: BorderSide(
          color: _completed
              ? AksesKelasColors.successOf(context)
              : AksesKelasColors.lineOf(context),
        ),
        minimumSize: const Size(44, 40),
        padding: const EdgeInsets.symmetric(horizontal: 10),
      ),
      icon: AppIcon(
        name: AppIconName.check,
        size: 15,
        color: _completed
            ? AksesKelasColors.successOf(context)
            : AksesKelasColors.navyOf(context),
      ),
      label: Text(
        _completed ? 'Selesai' : 'Tandai selesai',
        style: const TextStyle(fontSize: 12),
      ),
    );
    final bookmarkButton = OutlinedButton.icon(
      onPressed: () => _toggleBookmark(bookmarkId),
      style: OutlinedButton.styleFrom(
        backgroundColor: _bookmarked
            ? AksesKelasColors.brandSoftOf(context)
            : AksesKelasColors.surfaceOf(context),
        foregroundColor: _bookmarked
            ? AksesKelasColors.brandOf(context)
            : AksesKelasColors.navyOf(context),
        side: BorderSide(
          color: _bookmarked
              ? AksesKelasColors.brandOf(context)
              : AksesKelasColors.lineOf(context),
        ),
        minimumSize: const Size(44, 40),
        padding: const EdgeInsets.symmetric(horizontal: 12),
      ),
      icon: AppIcon(
        name: AppIconName.bookmark,
        size: 16,
        color: _bookmarked
            ? AksesKelasColors.brandOf(context)
            : AksesKelasColors.navyOf(context),
      ),
      label: Text(
        _bookmarked ? 'Tersimpan' : 'Simpan penanda',
        style: const TextStyle(fontSize: 12),
      ),
    );
    final contentLabel = Row(
      children: [
        Container(
          width: 22,
          height: 2,
          color: AksesKelasColors.tealDarkOf(context),
        ),
        const SizedBox(width: 8),
        Expanded(
          child: Text(
            _contentLabel(contentType).toUpperCase(),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              color: AksesKelasColors.tealDarkOf(context),
              fontSize: 11,
              fontWeight: FontWeight.w700,
              letterSpacing: 1.2,
            ),
          ),
        ),
      ],
    );
    final actions = Wrap(
      spacing: 6,
      runSpacing: 6,
      children: [completedButton, bookmarkButton],
    );

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Container(
          padding: const EdgeInsets.fromLTRB(16, 18, 16, 18),
          decoration: BoxDecoration(
            color: AksesKelasColors.paperOf(context),
            border: Border(
              bottom: BorderSide(color: AksesKelasColors.lineOf(context)),
            ),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              LayoutBuilder(
                builder: (context, constraints) => constraints.maxWidth < 560
                    ? Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          contentLabel,
                          const SizedBox(height: 10),
                          actions,
                        ],
                      )
                    : Row(
                        children: [
                          Expanded(child: contentLabel),
                          completedButton,
                          const SizedBox(width: 6),
                          bookmarkButton,
                        ],
                      ),
              ),
              const SizedBox(height: 12),
              Text(
                material['title']?.toString() ?? 'Materi Pembelajaran',
                style: TextStyle(
                  color: AksesKelasColors.navyOf(context),
                  fontSize: 25,
                  height: 1.14,
                  fontWeight: FontWeight.w700,
                  letterSpacing: -0.5,
                ),
              ),
              const SizedBox(height: 16),
              const Divider(height: 1),
              const SizedBox(height: 14),
              Wrap(
                spacing: 20,
                runSpacing: 12,
                children: [
                  _metadataBlock('Mata pelajaran', subjectName),
                  _metadataBlock('Kelas', currentClass),
                  _metadataBlock('Diterbitkan', published),
                ],
              ),
              const SizedBox(height: 16),
              const Divider(height: 1),
              const SizedBox(height: 14),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  _modeButton(
                    mode: _MaterialLearningMode.standard,
                    label: 'Mode Standar',
                    available: true,
                  ),
                  _modeButton(
                    mode: _MaterialLearningMode.simplified,
                    label: 'Mode Sederhana',
                    available: hasSimplified,
                  ),
                  _modeButton(
                    mode: _MaterialLearningMode.audio,
                    label: 'Audio (TTS)',
                    available: audioSupported,
                  ),
                  _modeButton(
                    mode: _MaterialLearningMode.visual,
                    label: 'Visual & Video',
                    available: hasVisual,
                  ),
                ],
              ),
              if (widget.onEvaluations != null) ...[
                const SizedBox(height: 12),
                TextButton.icon(
                  onPressed: widget.onEvaluations,
                  style: TextButton.styleFrom(
                    padding: const EdgeInsets.symmetric(horizontal: 8),
                    minimumSize: const Size(44, 42),
                  ),
                  icon: const AppIcon(
                    name: AppIconName.arrowRight,
                    size: 16,
                    color: AksesKelasColors.brand,
                  ),
                  label: const Text('Lihat tugas & evaluasi'),
                ),
              ],
            ],
          ),
        ),
        ..._buildModeSections(
          material: material,
          parsed: parsed,
          video: video,
          description: description,
          body: body,
          contentType: contentType,
          attachments: attachments,
          audioSpeed: preferences.audioPlaybackSpeed,
          simplifiedBody: approvedSimplification,
        ),
        if (body.trim().isNotEmpty || approvedSimplification.isNotEmpty)
          _explanationPanel(),
        const SizedBox(height: 24),
      ],
    );
  }

  List<Widget> _buildModeSections({
    required Map<String, dynamic> material,
    required ParsedMaterialBody? parsed,
    required ParsedMaterialVideo? video,
    required String description,
    required String body,
    required String contentType,
    required List<Map<String, dynamic>> attachments,
    required double audioSpeed,
    required String simplifiedBody,
  }) {
    final approvedSimplification = simplifiedBody;
    final sections = parsed?.sections;

    if (_activeMode == _MaterialLearningMode.simplified) {
      if (approvedSimplification.isNotEmpty) {
        return [
          EditorialSectionBlock(
            index: '01',
            kicker: 'Versi disetujui Guru',
            title: 'Mode Sederhana',
            child: EditorialProseBlocks(
              text: approvedSimplification,
              onSelectedText: _captureSelectedText,
            ),
          ),
        ];
      }
      if (sections == null || !(parsed?.hasSimplified ?? false)) {
        return const [
          Padding(
            padding: EdgeInsets.all(20),
            child: Text(
              'Versi ringkas (Mode Sederhana) belum tersedia untuk materi ini.',
              style: TextStyle(color: AksesKelasColors.muted),
            ),
          ),
        ];
      }
      var idx = 1;
      String next() => (idx++).toString().padLeft(2, '0');
      return [
        EditorialSectionBlock(
          index: next(),
          kicker: 'Mode sederhana',
          title: 'Penjelasan ringkas & bertahap',
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: double.infinity,
                margin: const EdgeInsets.only(bottom: 16),
                padding: const EdgeInsets.fromLTRB(14, 12, 14, 12),
                decoration: const BoxDecoration(
                  color: AksesKelasColors.paper,
                  border: Border(
                    left: BorderSide(color: AksesKelasColors.brand, width: 3),
                  ),
                ),
                child: const Text(
                  'Mode Sederhana memakai kalimat pendek dan satu ide per langkah. Konsep inti dan tujuan belajarnya tetap setara dengan Mode Standar.',
                  style: TextStyle(
                    fontSize: 13,
                    height: 1.55,
                    color: AksesKelasColors.ink,
                  ),
                ),
              ),
              EditorialProseBlocks(
                text: sections['MODE SEDERHANA']!,
                onSelectedText: _captureSelectedText,
              ),
            ],
          ),
        ),
        if (sections.containsKey('TUJUAN PEMBELAJARAN'))
          EditorialSectionBlock(
            index: next(),
            kicker: 'Capaian',
            title: 'Tujuan pembelajaran',
            child: EditorialProseBlocks(
              text: sections['TUJUAN PEMBELAJARAN']!,
              onSelectedText: _captureSelectedText,
            ),
          ),
        if (sections.containsKey('KONSEP KUNCI & GLOSARIUM'))
          EditorialSectionBlock(
            index: next(),
            kicker: 'Istilah',
            title: 'Konsep kunci & glosarium',
            child: EditorialProseBlocks(
              text: sections['KONSEP KUNCI & GLOSARIUM']!,
              onSelectedText: _captureSelectedText,
            ),
          ),
        if (video != null)
          EditorialSectionBlock(
            index: next(),
            kicker: 'Video belajar',
            title: 'Video pendukung',
            child: EditorialVideoCard(video: video, onOpenUrl: _openExternal),
          ),
      ];
    }

    if (_activeMode == _MaterialLearningMode.audio) {
      final readableSections = approvedSimplification.isNotEmpty
          ? <String, String>{'Versi sederhana': approvedSimplification}
          : <String, String>{
              if (sections != null)
                for (final entry in sections.entries)
                  if (entry.key != 'VIDEO PEMBELAJARAN' &&
                      entry.value.trim().isNotEmpty)
                    entry.key.replaceAll('&', 'dan'): entry.value,
              if (sections == null && body.trim().isNotEmpty)
                'Isi materi': body,
            };
      final readableBody = approvedSimplification.isNotEmpty
          ? approvedSimplification
          : sections == null
          ? body
          : readableSections.entries
                .map((entry) => '${entry.key}. ${entry.value}')
                .join('\n\n');
      final spokenBody = approvedSimplification.isNotEmpty
          ? approvedSimplification
          : readableBody;
      final fullText = [material['title']?.toString(), description, spokenBody]
          .whereType<String>()
          .where((part) => part.trim().isNotEmpty)
          .join('\n\n');
      return [
        EditorialSectionBlock(
          index: '01',
          kicker: 'Smart Reading',
          title: 'Pembaca suara Bahasa Indonesia',
          child: EditorialLocalSpeechPanel(
            key: ValueKey('local-speech-${material['id']}'),
            text: fullText,
            sections: readableSections,
            selectedText: _selectedText,
            initialSpeed: audioSpeed,
            audioEndpoint: _materialSubUri('audio'),
            token: widget.token,
            client: _client,
            onSessionInvalid: widget.onSessionInvalid,
          ),
        ),
      ];
    }

    if (_activeMode == _MaterialLearningMode.visual) {
      var idx = 1;
      String next() => (idx++).toString().padLeft(2, '0');
      return [
        EditorialSectionBlock(
          index: next(),
          kicker: 'Video belajar',
          title: 'Video pembelajaran',
          child: EditorialVideoCard(video: video, onOpenUrl: _openExternal),
        ),
        if (sections != null && (parsed?.hasVisualNotes ?? false))
          EditorialSectionBlock(
            index: next(),
            kicker: 'Panduan visual',
            title: 'Deskripsi visual & diagram',
            child: EditorialProseBlocks(
              text: sections['SARAN VISUAL & MEDIA']!,
              onSelectedText: _captureSelectedText,
            ),
          ),
        if (attachments.isNotEmpty)
          EditorialSectionBlock(
            index: next(),
            kicker: 'Lampiran visual',
            title: 'Media materi (${attachments.length})',
            child: Column(
              children: [
                for (final attachment in attachments)
                  _attachmentCard(attachment, contentType),
              ],
            ),
          ),
      ];
    }

    // Mode Standar: exact 8-section website order + attachments
    var idx = 1;
    String next() => (idx++).toString().padLeft(2, '0');
    final blocks = <Widget>[];

    if (description.trim().isNotEmpty) {
      blocks.add(
        EditorialSectionBlock(
          index: next(),
          kicker: 'Ringkasan',
          title: 'Deskripsi',
          child: Container(
            width: double.infinity,
            padding: const EdgeInsets.only(left: 12),
            decoration: const BoxDecoration(
              border: Border(
                left: BorderSide(color: AksesKelasColors.brand, width: 3),
              ),
            ),
            child: StudentAccessibleParagraphs(text: description),
          ),
        ),
      );
    }

    if (contentType == 'text') {
      if (sections != null) {
        const structuredOrder = <(String, String, String)>[
          ('INFORMASI MATERI', 'Identitas', 'Informasi materi'),
          ('TUJUAN PEMBELAJARAN', 'Capaian', 'Tujuan pembelajaran'),
          ('PENJELASAN MATERI', 'Mode standar', 'Pembahasan mendalam & contoh'),
          ('KONSEP KUNCI & GLOSARIUM', 'Istilah', 'Konsep kunci & glosarium'),
          (
            'RANGKUMAN & PERTANYAAN ULASAN',
            'Refleksi',
            'Rangkuman & pertanyaan ulasan',
          ),
          ('REFERENSI KURIKULUM', 'Sumber resmi', 'Referensi buku & CP Fase D'),
        ];

        for (final (key, kicker, heading) in structuredOrder) {
          final content = sections[key];
          if (content == null || content.isEmpty) continue;
          blocks.add(
            EditorialSectionBlock(
              index: next(),
              kicker: kicker,
              title: heading,
              child: EditorialProseBlocks(
                text: content,
                onSelectedText: _captureSelectedText,
              ),
            ),
          );
          if (key == 'PENJELASAN MATERI' && video != null) {
            blocks.add(
              EditorialSectionBlock(
                index: next(),
                kicker: 'Video belajar',
                title: 'Video pembelajaran terkait',
                child: EditorialVideoCard(
                  video: video,
                  onOpenUrl: _openExternal,
                ),
              ),
            );
          }
        }
      } else {
        blocks.add(
          EditorialSectionBlock(
            index: next(),
            kicker: 'Bacaan',
            title: 'Isi materi',
            child: body.trim().isEmpty
                ? const Text(
                    'Konten materi belum tersedia.',
                    style: TextStyle(color: AksesKelasColors.muted),
                  )
                : EditorialProseBlocks(
                    text: body,
                    onSelectedText: _captureSelectedText,
                  ),
          ),
        );
      }
    } else if (contentType == 'link') {
      blocks.add(_linkContent(material['external_url'], index: next()));
    }

    if (attachments.isNotEmpty) {
      blocks.add(
        EditorialSectionBlock(
          index: next(),
          kicker: 'Berkas pendukung',
          title: attachments.length > 1
              ? 'Lampiran (${attachments.length})'
              : 'Lampiran',
          child: Column(
            children: [
              for (final attachment in attachments)
                _attachmentCard(attachment, contentType),
            ],
          ),
        ),
      );
    } else if (const {'pdf', 'image', 'video'}.contains(contentType) ||
        sections == null) {
      blocks.add(
        EditorialSectionBlock(
          index: next(),
          kicker: 'Berkas pendukung',
          title: 'Lampiran',
          child: const Text(
            'Materi ini tidak memiliki lampiran.',
            style: TextStyle(color: AksesKelasColors.muted, fontSize: 13),
          ),
        ),
      );
    }

    return blocks;
  }

  String _contentLabel(String type) => switch (type) {
    'pdf' => 'PDF',
    'image' => 'Gambar',
    'video' => 'Video',
    'link' => 'Tautan',
    'text' => 'Bacaan',
    _ => 'Materi',
  };

  Widget _linkContent(Object? value, {required String index}) {
    final uri = _safeHttpUri(value);
    return EditorialSectionBlock(
      index: index,
      kicker: 'Sumber eksternal',
      title: 'Tautan materi',
      child: uri != null
          ? Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SelectableText(
                  uri.toString(),
                  style: const TextStyle(
                    color: AksesKelasColors.ink,
                    height: 1.5,
                  ),
                ),
                const SizedBox(height: 12),
                OutlinedButton.icon(
                  onPressed: () => _openExternal(uri),
                  icon: const AppIcon(name: AppIconName.externalLink),
                  label: const Text('Buka tautan'),
                ),
              ],
            )
          : const Text(
              'Tautan tidak tersedia atau tidak menggunakan HTTP/HTTPS.',
              style: TextStyle(color: AksesKelasColors.muted),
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

  void _captureSelectedText(String value) {
    final selected = value.trim();
    if (selected == _selectedText) return;
    setState(() {
      _selectedText = selected;
      _explanationConsent = false;
      _explanation = null;
      _explanationError = null;
      _explanationRequestVersion++;
    });
  }

  Future<void> _requestExplanation(String mode) async {
    if (_selectedText.isEmpty || _selectedText.length > 500) {
      setState(
        () =>
            _explanationError = 'Pilih teks dari materi maksimal 500 karakter.',
      );
      return;
    }
    if (!_explanationConsent) {
      setState(
        () => _explanationError =
            'Setujui pemrosesan eksternal sebelum meminta penjelasan.',
      );
      return;
    }

    final requestVersion = ++_explanationRequestVersion;
    setState(() {
      _explanationLoading = true;
      _explanationError = null;
      _explanation = null;
    });
    try {
      final endpoint = widget.detailEndpoint.replace(
        path:
            '${widget.detailEndpoint.path.replaceFirst(RegExp(r'/+$'), '')}/explain',
      );
      final response = await _client
          .post(
            endpoint,
            headers: {..._headers, 'Content-Type': 'application/json'},
            body: jsonEncode({
              'selected_text': _selectedText,
              'mode': mode,
              'external_processing_approved': true,
            }),
          )
          .timeout(const Duration(seconds: 30));
      if (requestVersion != _explanationRequestVersion || !mounted) return;
      if (response.statusCode == 401) {
        await widget.onSessionInvalid?.call();
        if (widget.onSessionInvalid != null) return;
      }
      if (response.statusCode != 200) {
        final message = switch (response.statusCode) {
          403 =>
            'Pemrosesan eksternal belum diizinkan untuk revisi materi ini.',
          422 => 'Teks pilihan tidak ditemukan pada materi. Pilih ulang dari isi materi.',
          429 => 'Batas permintaan tercapai. Coba lagi nanti.',
          503 =>
            'Layanan penjelasan belum tersedia. Materi tetap dapat dibaca.',
          >= 500 => 'Layanan penjelasan mengalami kendala.',
          _ => 'Penjelasan belum dapat dibuat (HTTP ${response.statusCode}).',
        };
        setState(() => _explanationError = message);
        return;
      }
      final decoded = jsonDecode(response.body) as Map<String, dynamic>;
      setState(() => _explanation = decoded['data'] as Map<String, dynamic>?);
    } on TimeoutException {
      if (mounted && requestVersion == _explanationRequestVersion) {
        setState(
          () => _explanationError =
              'Permintaan penjelasan terlalu lama. Coba lagi.',
        );
      }
    } on SocketException {
      if (mounted && requestVersion == _explanationRequestVersion) {
        setState(
          () => _explanationError =
              'Server tidak dapat dijangkau. Periksa koneksi.',
        );
      }
    } on FormatException {
      if (mounted && requestVersion == _explanationRequestVersion) {
        setState(
          () => _explanationError = 'Respons penjelasan tidak dapat dibaca.',
        );
      }
    } on http.ClientException {
      if (mounted && requestVersion == _explanationRequestVersion) {
        setState(
          () => _explanationError =
              'Koneksi gagal. Periksa jaringan lalu coba lagi.',
        );
      }
    } finally {
      if (mounted && requestVersion == _explanationRequestVersion) {
        setState(() => _explanationLoading = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    backgroundColor: AksesKelasColors.surfaceOf(context),
    appBar: AppBar(
      title: const Text('Detail Materi'),
      backgroundColor: AksesKelasColors.surfaceOf(context),
      foregroundColor: AksesKelasColors.navyOf(context),
      elevation: 0,
      leading: IconButton(
        tooltip: 'Kembali ke daftar materi',
        icon: const AppIcon(name: AppIconName.arrowLeft),
        onPressed: () => Navigator.maybePop(context),
      ),
      actions: [
        if (_material != null)
          IconButton(
            tooltip: _savedOffline
                ? 'Tersimpan offline (ketuk untuk hapus)'
                : 'Simpan materi untuk dibaca offline',
            onPressed: _toggleSaveOffline,
            icon: AppIcon(
              name: _savedOffline ? AppIconName.check : AppIconName.arrowDown,
              color: _savedOffline
                  ? AksesKelasColors.successOf(context)
                  : AksesKelasColors.brandOf(context),
            ),
          ),
      ],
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
              padding: EdgeInsets.zero,
              children: [
                if (_loadedFromOffline)
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 16,
                      vertical: 10,
                    ),
                    color: AksesKelasColors.warningSoftOf(context),
                    child: Row(
                      children: [
                        AppIcon(
                          name: AppIconName.cloudOff,
                          size: 16,
                          color: AksesKelasColors.warningOf(context),
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            'Mode Offline · Menampilkan salinan materi tersimpan di perangkat.',
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w600,
                              color: AksesKelasColors.warningOf(context),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                _renderMaterial(_material!),
              ],
            ),
          ),
    bottomNavigationBar: StudentNavigationBar(
      selectedSection: StudentNavigationSection.materials,
      onHome: widget.onHome,
      onClass: widget.onClass,
      onMaterials: widget.onMaterials,
      onProgress: widget.onProgress,
      onBookmarks: widget.onBookmarks,
      onNotifications: widget.onNotifications,
      onProfile: widget.onProfile,
      onAccessibility: widget.onAccessibility,
      onEvaluations: widget.onEvaluations,
      onLogout: widget.onLogout,
    ),
  );

  Widget _explanationPanel() => Container(
    margin: const EdgeInsets.fromLTRB(16, 20, 16, 8),
    padding: const EdgeInsets.only(top: 18),
    decoration: BoxDecoration(
      border: Border(top: BorderSide(color: AksesKelasColors.lineOf(context))),
    ),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Bantuan memahami materi',
          style: TextStyle(
            color: AksesKelasColors.tealDarkOf(context),
            fontSize: 11,
            fontWeight: FontWeight.w700,
            letterSpacing: 1.1,
          ),
        ),
        const SizedBox(height: 6),
        Text(
          'Jelaskan pilihan teks',
          style: Theme.of(context).textTheme.titleMedium
              ?.copyWith(fontWeight: FontWeight.w700),
        ),
        const SizedBox(height: 6),
        const Text(
          'Pilih kata atau kutipan dari isi materi. Teks hanya dikirim setelah Anda memberi persetujuan dan mengirim permintaan.',
          style: TextStyle(fontSize: 13, height: 1.5),
        ),
        const SizedBox(height: 8),
        Semantics(
          liveRegion: true,
          child: Text(
            _aiAvailabilityLoading
                ? 'Memeriksa ketersediaan bantuan AI…'
                : _aiAvailabilityError ??
                      (_aiProviderConfigured == true
                          ? 'Konfigurasi provider tersedia. Koneksi dan izin revisi diperiksa saat permintaan.'
                          : 'Provider AI belum dikonfigurasi. Materi tetap dapat dibaca dan TTS lokal tetap tersedia.'),
            style: TextStyle(
              color: AksesKelasColors.mutedOf(context),
              fontSize: 12,
            ),
          ),
        ),
        const SizedBox(height: 12),
        Container(
          width: double.infinity,
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: AksesKelasColors.paperOf(context),
            borderRadius: BorderRadius.circular(10),
          ),
          child: SelectableText(
            _selectedText.isEmpty
                ? 'Belum ada teks yang dipilih.'
                : _selectedText,
          ),
        ),
        CheckboxListTile(
          contentPadding: EdgeInsets.zero,
          controlAffinity: ListTileControlAffinity.leading,
          value: _explanationConsent,
          onChanged: _aiAvailabilityLoading || _aiProviderConfigured == false
              ? null
              : (value) => setState(() {
                  _explanationConsent = value ?? false;
                  _explanationError = null;
                }),
          title: const Text(
            'Saya menyetujui pengiriman teks pilihan dan konteks seperlunya dari revisi materi ini ke penyedia AI eksternal.',
            style: TextStyle(fontSize: 13, height: 1.45),
          ),
        ),
        Wrap(
          spacing: 8,
          runSpacing: 8,
          children: [
            FilledButton(
              onPressed:
                  _explanationLoading ||
                      _aiAvailabilityLoading ||
                      _aiProviderConfigured == false
                  ? null
                  : () => _requestExplanation('term'),
              child: const Text('Jelaskan istilah'),
            ),
            OutlinedButton(
              onPressed:
                  _explanationLoading ||
                      _aiAvailabilityLoading ||
                      _aiProviderConfigured == false
                  ? null
                  : () => _requestExplanation('passage'),
              child: const Text('Jelaskan kutipan'),
            ),
          ],
        ),
        if (_explanationLoading)
          const Padding(
            padding: EdgeInsets.only(top: 12),
            child: LinearProgressIndicator(),
          ),
        if (_explanationError != null)
          Padding(
            padding: const EdgeInsets.only(top: 12),
            child: Semantics(
              liveRegion: true,
              child: Text(
                _explanationError!,
                style: TextStyle(color: AksesKelasColors.errorTextOf(context)),
              ),
            ),
          ),
        if (_explanation case final result?) ...[
          const SizedBox(height: 14),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: AksesKelasColors.paperOf(context),
              border: Border(
                left: BorderSide(
                  color: AksesKelasColors.brandOf(context),
                  width: 3,
                ),
              ),
              borderRadius: BorderRadius.circular(8),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  '${result['label'] ?? 'Penjelasan berbantuan AI'}',
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 8),
                SelectableText('${result['explanation'] ?? ''}'),
                const SizedBox(height: 8),
                Text(
                  '${result['notice'] ?? 'Penjelasan AI dapat keliru. Gunakan materi asli sebagai rujukan.'}',
                  style: TextStyle(
                    color: AksesKelasColors.mutedOf(context),
                    fontSize: 12,
                  ),
                ),
              ],
            ),
          ),
        ],
      ],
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
