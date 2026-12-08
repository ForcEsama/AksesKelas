import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:material_ui/material_ui.dart';
import 'package:http/http.dart' as http;

import 'app_icon.dart';
import 'app_theme.dart';
import 'student_navigation_bar.dart';

class StudentMaterialsPage extends StatefulWidget {
  const StudentMaterialsPage({
    super.key,
    required this.token,
    required this.materialsEndpoint,
    required this.myClassEndpoint,
    required this.onHome,
    required this.onClass,
    this.onOpenMaterial,
    this.onAccessibility,
    this.onEvaluations,
    this.onSessionInvalid,
    this.onLogout,
    this.client,
  });

  final String token;
  final Uri materialsEndpoint;
  final Uri myClassEndpoint;
  final VoidCallback onHome;
  final VoidCallback onClass;
  final void Function(
    Map<String, dynamic> material,
    Map<String, dynamic>? classroom,
  )?
  onOpenMaterial;
  final VoidCallback? onAccessibility;
  final VoidCallback? onEvaluations;
  final Future<void> Function()? onSessionInvalid;
  final Future<void> Function()? onLogout;
  final http.Client? client;

  @override
  State<StudentMaterialsPage> createState() => _StudentMaterialsPageState();
}

class _StudentMaterialsPageState extends State<StudentMaterialsPage> {
  static const _blue = AksesKelasColors.brand;
  late final http.Client _client = widget.client ?? http.Client();
  final List<Map<String, dynamic>> _materials = [];
  List<Map<String, dynamic>> _subjects = [];
  String? _selectedSubject;
  String? _error;
  String _classTitle = 'Materi Pembelajaran';
  String _classDescription = 'Materi yang diterbitkan untuk kelas aktif Anda.';
  int _page = 1;
  int _lastPage = 1;
  bool _loading = true;
  bool _loadingMore = false;
  bool _hasClass = true;
  Map<String, dynamic>? _classroom;

  @override
  void initState() {
    super.initState();
    _loadClassAndMaterials();
  }

  @override
  void dispose() {
    if (widget.client == null) _client.close();
    super.dispose();
  }

  Map<String, String> get _headers => {
    'Accept': 'application/json',
    'Authorization': 'Bearer ${widget.token}',
  };

  Future<Map<String, dynamic>> _get(Uri uri) async {
    final response = await _client
        .get(uri, headers: _headers)
        .timeout(const Duration(seconds: 15));
    if (response.statusCode == 401 || response.statusCode == 403) {
      if (widget.onSessionInvalid != null) {
        await widget.onSessionInvalid!();
        throw const _SessionHandled();
      }
      throw HttpException(
        response.statusCode == 401
            ? 'Sesi Anda telah berakhir. Silakan masuk kembali.'
            : 'Akun ini tidak memiliki akses siswa atau sedang tidak aktif.',
      );
    }
    if (response.statusCode != 200) {
      final message = switch (response.statusCode) {
        409 => 'Data kelas belum konsisten. Hubungi administrator sekolah.',
        >= 500 => 'Server mengalami kendala. Coba lagi beberapa saat.',
        _ => 'Materi belum dapat dimuat (HTTP ${response.statusCode}).',
      };
      throw HttpException(message);
    }
    final decoded = jsonDecode(response.body);
    if (decoded is! Map<String, dynamic>) {
      throw const FormatException('Format respons materi tidak valid.');
    }
    return decoded;
  }

  Future<void> _loadClassAndMaterials() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final body = await _get(widget.myClassEndpoint);
      final data = body['data'];
      if (data is! Map<String, dynamic>) {
        throw const FormatException('Data kelas tidak tersedia.');
      }
      final classroom = data['class'];
      if (classroom is Map<String, dynamic>) {
        _classroom = classroom;
        final school = classroom['school'];
        final schoolName = school is Map<String, dynamic>
            ? school['name']
            : null;
        _classTitle = 'Kelas ${classroom['name'] ?? 'aktif'}';
        _classDescription =
            '${schoolName ?? 'Sekolah belum tersedia'} · Tahun ajaran ${classroom['academic_year'] ?? 'Belum tersedia'}';
        final subjects = classroom['subjects'];
        _subjects = subjects is List
            ? subjects.whereType<Map<String, dynamic>>().toList()
            : [];
        _hasClass = true;
      } else {
        _classroom = null;
        _classTitle = 'Belum ada kelas aktif';
        _classDescription = 'Sekolah belum menetapkan kelas aktif.';
        _subjects = [];
        _hasClass = false;
      }
      await _loadPage(reset: true);
    } on _SessionHandled {
      // The session callback already moved the app to its signed-out state.
    } on TimeoutException {
      _setError('Koneksi ke server terlalu lama. Coba lagi.');
    } on SocketException {
      _setError('Tidak dapat menjangkau server. Periksa koneksi internet.');
    } on http.ClientException {
      _setError('Tidak dapat terhubung ke server. Periksa koneksi internet.');
    } on FormatException catch (error) {
      _setError(error.message);
    } on HttpException catch (error) {
      _setError(error.message);
    }
  }

  Future<void> _loadPage({bool reset = false, bool append = false}) async {
    if (reset) {
      _materials.clear();
      _page = 1;
      _lastPage = 1;
      _loading = true;
    } else if (append) {
      setState(() => _loadingMore = true);
    }
    try {
      final query = <String, String>{'per_page': '15', 'page': '$_page'};
      if (_selectedSubject != null) query['subject_id'] = _selectedSubject!;
      final response = await _get(
        widget.materialsEndpoint.replace(queryParameters: query),
      );
      final paginator = response['data'];
      if (paginator is! Map<String, dynamic> || paginator['data'] is! List) {
        throw const FormatException(
          'Daftar materi tidak memiliki format yang valid.',
        );
      }
      final items = (paginator['data'] as List)
          .whereType<Map<String, dynamic>>()
          .toList();
      setState(() {
        if (append) {
          _materials.addAll(items);
        } else {
          _materials
            ..clear()
            ..addAll(items);
        }
        _page = int.tryParse('${paginator['current_page']}') ?? _page;
        _lastPage = int.tryParse('${paginator['last_page']}') ?? _page;
        _loading = false;
        _loadingMore = false;
        _error = null;
      });
    } on _SessionHandled {
      if (mounted) {
        setState(() {
          _loading = false;
          _loadingMore = false;
        });
      }
    } on TimeoutException {
      _setError('Koneksi ke server terlalu lama. Coba lagi.');
    } on SocketException {
      _setError('Tidak dapat menjangkau server. Periksa koneksi internet.');
    } on http.ClientException {
      _setError('Tidak dapat terhubung ke server. Periksa koneksi internet.');
    } on FormatException catch (error) {
      _setError(error.message);
    } on HttpException catch (error) {
      _setError(error.message);
    }
  }

  void _setError(String message) {
    if (!mounted) return;
    setState(() {
      _error = message;
      _loading = false;
      _loadingMore = false;
    });
  }

  String _contentLabel(Object? type) => switch (type) {
    'text' => 'Bacaan',
    'link' => 'Tautan',
    'pdf' => 'PDF',
    'image' => 'Gambar',
    'video' => 'Video',
    'file' => 'Berkas',
    _ => 'Materi',
  };

  @override
  Widget build(BuildContext context) => Scaffold(
    backgroundColor: AksesKelasColors.paperOf(context),
    appBar: AppBar(
      title: const Text('Materi Pembelajaran'),
      backgroundColor: AksesKelasColors.surfaceOf(context),
      foregroundColor: AksesKelasColors.navyOf(context),
      elevation: 0,
    ),
    body: RefreshIndicator(
      onRefresh: _loadClassAndMaterials,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
        children: [
          _ClassHeader(title: _classTitle, description: _classDescription),
          if (_subjects.isNotEmpty) ...[
            const SizedBox(height: 14),
            DropdownButtonFormField<String>(
              initialValue: _selectedSubject,
              decoration: InputDecoration(
                labelText: 'Mata pelajaran',
                filled: true,
                fillColor: AksesKelasColors.surfaceOf(context),
                border: const OutlineInputBorder(),
              ),
              items: [
                const DropdownMenuItem(
                  value: null,
                  child: Text('Semua mata pelajaran'),
                ),
                for (final subject in _subjects)
                  DropdownMenuItem(
                    value: '${subject['id']}',
                    child: Text('${subject['name'] ?? 'Mata pelajaran'}'),
                  ),
              ],
              onChanged: (value) {
                setState(() {
                  _selectedSubject = value;
                  _page = 1;
                  _loading = true;
                  _error = null;
                });
                _loadPage(reset: true);
              },
            ),
          ],
          const SizedBox(height: 16),
          if (_loading)
            const Padding(
              padding: EdgeInsets.all(36),
              child: Center(child: CircularProgressIndicator(color: _blue)),
            )
          else if (_error != null && _materials.isEmpty)
            _ErrorPanel(message: _error!, onRetry: _loadClassAndMaterials)
          else if (_materials.isEmpty)
            _EmptyPanel(hasClass: _hasClass)
          else ...[
            for (final material in _materials)
              _MaterialCard(
                material: material,
                contentLabel: _contentLabel(material['content_type']),
                onTap: widget.onOpenMaterial == null
                    ? null
                    : () => widget.onOpenMaterial!(material, _classroom),
              ),
            if (_error != null)
              Padding(
                padding: const EdgeInsets.all(12),
                child: Text(_error!, textAlign: TextAlign.center),
              ),
            if (_page < _lastPage)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 12),
                child: OutlinedButton(
                  onPressed: _loadingMore
                      ? null
                      : () {
                          _page++;
                          _loadPage(append: true);
                        },
                  child: _loadingMore
                      ? const SizedBox.square(
                          dimension: 18,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Text('Muat materi berikutnya'),
                ),
              ),
          ],
        ],
      ),
    ),
    bottomNavigationBar: StudentNavigationBar(
      selectedSection: StudentNavigationSection.materials,
      onHome: widget.onHome,
      onClass: widget.onClass,
      onMaterials: () {},
      onAccessibility: widget.onAccessibility,
      onEvaluations: widget.onEvaluations,
      onLogout: widget.onLogout,
    ),
  );
}

class _ClassHeader extends StatelessWidget {
  const _ClassHeader({required this.title, required this.description});
  final String title;
  final String description;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.all(18),
    decoration: BoxDecoration(
      color: AksesKelasColors.surfaceOf(context),
      borderRadius: BorderRadius.circular(16),
      border: Border.all(color: AksesKelasColors.lineOf(context)),
    ),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'KELAS AKTIF',
          style: TextStyle(
            color: AksesKelasColors.tealDarkOf(context),
            fontSize: 11,
            fontWeight: FontWeight.w700,
            letterSpacing: 1,
          ),
        ),
        const SizedBox(height: 5),
        Text(
          title,
          style: TextStyle(
            color: AksesKelasColors.navyOf(context),
            fontSize: 20,
            fontWeight: FontWeight.w700,
          ),
        ),
        const SizedBox(height: 4),
        Text(
          description,
          style: TextStyle(color: AksesKelasColors.mutedOf(context), fontSize: 13),
        ),
      ],
    ),
  );
}

class _MaterialCard extends StatelessWidget {
  const _MaterialCard({
    required this.material,
    required this.contentLabel,
    this.onTap,
  });
  final Map<String, dynamic> material;
  final String contentLabel;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final subject = material['subject'];
    final subjectName = subject is Map<String, dynamic>
        ? subject['name']?.toString() ?? 'Mata pelajaran belum tersedia'
        : 'Mata pelajaran belum tersedia';
    return Card(
      margin: const EdgeInsets.only(bottom: 11),
      color: AksesKelasColors.surfaceOf(context),
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(14),
        side: BorderSide(color: AksesKelasColors.lineOf(context)),
      ),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(14),
        child: Padding(
          padding: const EdgeInsets.all(15),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              CircleAvatar(
                radius: 21,
                backgroundColor: AksesKelasColors.tealSoftOf(context),
                child: AppIcon(
                  name: AppIconName.library,
                  color: AksesKelasColors.navyOf(context),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      '$subjectName · $contentLabel',
                      style: TextStyle(
                        color: AksesKelasColors.tealDarkOf(context),
                        fontSize: 11,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    const SizedBox(height: 5),
                    Text(
                      '${material['title'] ?? 'Materi'}',
                      style: TextStyle(
                        color: AksesKelasColors.navyOf(context),
                        fontSize: 16,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    if (material['description'] != null &&
                        '${material['description']}'.isNotEmpty) ...[
                      const SizedBox(height: 5),
                      Text(
                        '${material['description']}',
                        maxLines: 3,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          color: AksesKelasColors.mutedOf(context),
                          height: 1.4,
                        ),
                      ),
                    ],
                  ],
                ),
              ),
              if (onTap != null) ...[
                const SizedBox(width: 8),
                AppIcon(
                  name: AppIconName.arrowRight,
                  color: AksesKelasColors.navyOf(context),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}

class _EmptyPanel extends StatelessWidget {
  const _EmptyPanel({required this.hasClass});
  final bool hasClass;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.all(28),
    decoration: BoxDecoration(
      color: AksesKelasColors.surfaceOf(context),
      borderRadius: BorderRadius.circular(14),
      border: Border.all(color: AksesKelasColors.lineOf(context)),
    ),
    child: Column(
      children: [
        AppIcon(
          name: AppIconName.library,
          size: 28,
          color: AksesKelasColors.tealDarkOf(context),
        ),
        const SizedBox(height: 10),
        Text(
          hasClass ? 'Belum ada materi' : 'Materi belum tersedia',
          style: TextStyle(
            color: AksesKelasColors.navyOf(context),
            fontSize: 17,
            fontWeight: FontWeight.w700,
          ),
        ),
        const SizedBox(height: 5),
        Text(
          hasClass
              ? 'Belum ada materi yang diterbitkan untuk mata pelajaran kelas Anda.'
              : 'Materi akan tersedia setelah sekolah menetapkan kelas Anda.',
          textAlign: TextAlign.center,
          style: TextStyle(color: AksesKelasColors.mutedOf(context)),
        ),
      ],
    ),
  );
}

class _ErrorPanel extends StatelessWidget {
  const _ErrorPanel({required this.message, required this.onRetry});
  final String message;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.all(24),
    decoration: BoxDecoration(
      color: AksesKelasColors.errorSurfaceOf(context),
      borderRadius: BorderRadius.circular(14),
      border: Border.all(color: AksesKelasColors.errorBorderOf(context)),
    ),
    child: Column(
      children: [
        AppIcon(
          name: AppIconName.alert,
          size: 26,
          color: AksesKelasColors.errorTextOf(context),
        ),
        const SizedBox(height: 8),
        Text(
          'Materi belum dapat dimuat',
          style: TextStyle(
            color: AksesKelasColors.navyOf(context),
            fontSize: 17,
            fontWeight: FontWeight.w700,
          ),
        ),
        const SizedBox(height: 5),
        Text(message, textAlign: TextAlign.center),
        const SizedBox(height: 12),
        OutlinedButton.icon(
          onPressed: onRetry,
          icon: const AppIcon(name: AppIconName.refresh),
          label: const Text('Coba lagi'),
        ),
      ],
    ),
  );
}

class _SessionHandled implements Exception {
  const _SessionHandled();
}
