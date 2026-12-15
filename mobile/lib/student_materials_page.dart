import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;
import 'package:material_ui/material_ui.dart';

import 'app_icon.dart';
import 'app_theme.dart';
import 'editorial_canvas.dart';
import 'student_api_cache.dart';
import 'student_navigation_bar.dart';
import 'student_subject_detail_page.dart';

/// Unified "Materi & Evaluasi" hub for Flutter mobile, matching the website's
/// subject-first progressive LMS flow:
/// - Tab 1: Mata Pelajaran (11 SMP subjects with progress, 10-meeting count,
///   UTS/UAS milestones, next meeting, and tap-through to Subject Detail).
/// - Tab 2: Evaluasi & Tugas (all published evaluations with status filters).
class StudentMaterialsPage extends StatefulWidget {
  const StudentMaterialsPage({
    super.key,
    required this.token,
    required this.materialsEndpoint,
    required this.myClassEndpoint,
    required this.onHome,
    required this.onClass,
    this.apiRoot,
    this.onOpenMaterial,
    this.onOpenSubject,
    this.onProgress,
    this.onAccessibility,
    this.onEvaluations,
    this.onOpenEvaluation,
    this.bottomBar,
    this.onSessionInvalid,
    this.onLogout,
    this.client,
  });

  final String token;
  final Uri materialsEndpoint;
  final Uri myClassEndpoint;
  final String? apiRoot;
  final VoidCallback onHome;
  final VoidCallback onClass;
  final void Function(
    Map<String, dynamic> material,
    Map<String, dynamic>? classroom,
  )?
  onOpenMaterial;
  final void Function(Map<String, dynamic> subject)? onOpenSubject;
  final VoidCallback? onProgress;
  final VoidCallback? onAccessibility;
  final VoidCallback? onEvaluations;
  final void Function(int evaluationId)? onOpenEvaluation;
  final Widget? bottomBar;
  final Future<void> Function()? onSessionInvalid;
  final Future<void> Function()? onLogout;
  final http.Client? client;

  @override
  State<StudentMaterialsPage> createState() => _StudentMaterialsPageState();
}

enum _HubTab { subjects, evaluations }

class _StudentMaterialsPageState extends State<StudentMaterialsPage> {
  static const _evalStatusLabels = <String, String>{
    '': 'Semua',
    'available': 'Bisa dikerjakan',
    'in_progress': 'Sedang dikerjakan',
    'submitted': 'Sudah dikirim',
    'upcoming': 'Akan datang',
  };

  late final http.Client _client = widget.client ?? http.Client();
  final TextEditingController _searchController = TextEditingController();

  _HubTab _activeTab = _HubTab.subjects;
  bool _loadingSubjects = true;
  bool _loadingEvaluations = false;
  bool _evaluationsLoadedOnce = false;
  String? _subjectsError;
  String? _evaluationsError;

  bool _hasClass = true;
  String _classLabel = 'Kelas Aktif';
  String _semesterLabel = 'Semester Berjalan';
  List<Map<String, dynamic>> _subjects = const [];
  List<Map<String, dynamic>> _evaluations = const [];
  String _searchQuery = '';
  String _evalFilter = '';

  String get _resolvedApiRoot {
    if (widget.apiRoot != null && widget.apiRoot!.trim().isNotEmpty) {
      return widget.apiRoot!.replaceFirst(RegExp(r'/+$'), '');
    }
    final raw = widget.materialsEndpoint.toString();
    final idx = raw.indexOf('/student/materials');
    if (idx > 0) return raw.substring(0, idx);
    return widget.materialsEndpoint.origin;
  }

  Map<String, String> get _headers => {
    'Accept': 'application/json',
    'Authorization': 'Bearer ${widget.token}',
  };

  @override
  void initState() {
    super.initState();
    _loadSubjectsCatalog();
  }

  @override
  void dispose() {
    _searchController.dispose();
    if (widget.client == null) _client.close();
    super.dispose();
  }

  Future<Map<String, dynamic>> _getJson(Uri uri) async {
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
        >= 500 => 'Server mengalami kendala. Coba beberapa saat lagi.',
        _ => 'Data belum dapat dimuat (HTTP ${response.statusCode}).',
      };
      throw HttpException(message);
    }
    final decoded = jsonDecode(response.body);
    if (decoded is! Map<String, dynamic>) {
      throw const FormatException('Format respons server tidak valid.');
    }
    return decoded;
  }

  Future<void> _loadSubjectsCatalog() async {
    final uri = Uri.parse('$_resolvedApiRoot/student/lms/subjects');
    final cached = StudentApiCache.get(widget.token, uri);
    if (cached != null) {
      _applySubjectsData(cached);
    } else {
      setState(() {
        _loadingSubjects = true;
        _subjectsError = null;
      });
    }
    try {
      final body = await _getJson(uri);
      final data = body['data'];
      if (data is! Map<String, dynamic>) {
        throw const FormatException('Data mata pelajaran tidak tersedia.');
      }
      StudentApiCache.set(widget.token, uri, data);
      if (!mounted) return;
      _applySubjectsData(data);
    } on _SessionHandled {
      // Handled by session callback
    } on TimeoutException {
      if (cached == null) {
        _setSubjectsError('Koneksi ke server terlalu lama. Coba lagi.');
      }
    } on SocketException {
      if (cached == null) {
        _setSubjectsError(
          'Tidak dapat menjangkau server. Periksa koneksi internet.',
        );
      }
    } on http.ClientException {
      if (cached == null) {
        _setSubjectsError(
          'Tidak dapat terhubung ke server. Periksa koneksi internet.',
        );
      }
    } on FormatException catch (e) {
      if (cached == null) _setSubjectsError(e.message);
    } on HttpException catch (e) {
      if (cached == null) _setSubjectsError(e.message);
    } catch (_) {
      if (cached == null) {
        _setSubjectsError('Gagal memuat daftar mata pelajaran.');
      }
    }
  }

  void _applySubjectsData(Map<String, dynamic> data) {
    final hasClass = data['has_class'] == true;
    final classroom = data['class'] as Map<String, dynamic>?;
    final semester = data['semester'] as Map<String, dynamic>?;
    final subjects = (data['subjects'] as List? ?? const [])
        .whereType<Map<String, dynamic>>()
        .toList();

    setState(() {
      _hasClass = hasClass;
      _classLabel = classroom != null
          ? 'Kelas ${classroom['name'] ?? 'Aktif'}'
          : 'Belum ada kelas aktif';
      _semesterLabel = semester != null
          ? '${semester['name'] ?? 'Semester Aktif'}'
          : (classroom?['academic_year'] != null
                ? 'Tahun ajaran ${classroom!['academic_year']}'
                : 'Kurikulum Merdeka Fase D');
      _subjects = subjects;
      _loadingSubjects = false;
      _subjectsError = null;
    });
  }

  Future<void> _loadEvaluations() async {
    final query = <String, String>{'per_page': '30'};
    if (_evalFilter.isNotEmpty) query['status'] = _evalFilter;
    final uri = Uri.parse(
      '$_resolvedApiRoot/student/evaluations',
    ).replace(queryParameters: query);

    final cached = StudentApiCache.get(widget.token, uri);
    if (cached != null && cached['items'] is List) {
      setState(() {
        _evaluations = (cached['items'] as List)
            .whereType<Map<String, dynamic>>()
            .toList();
        _evaluationsLoadedOnce = true;
        _loadingEvaluations = false;
        _evaluationsError = null;
      });
    } else {
      setState(() {
        _loadingEvaluations = true;
        _evaluationsError = null;
      });
    }

    try {
      final body = await _getJson(uri);
      final data = body['data'];
      List<Map<String, dynamic>> items = const [];
      if (data is Map<String, dynamic> && data['items'] is List) {
        items = (data['items'] as List)
            .whereType<Map<String, dynamic>>()
            .toList();
      } else if (data is Map<String, dynamic> && data['data'] is List) {
        items = (data['data'] as List)
            .whereType<Map<String, dynamic>>()
            .toList();
      } else if (data is List) {
        items = data.whereType<Map<String, dynamic>>().toList();
      }
      StudentApiCache.set(widget.token, uri, {'items': items});
      if (!mounted) return;
      setState(() {
        _evaluations = items;
        _evaluationsLoadedOnce = true;
        _loadingEvaluations = false;
        _evaluationsError = null;
      });
    } on _SessionHandled {
      // Handled by session callback
    } on TimeoutException {
      if (cached == null) {
        _setEvaluationsError('Koneksi ke server terlalu lama. Coba lagi.');
      }
    } on SocketException {
      if (cached == null) {
        _setEvaluationsError(
          'Tidak dapat menjangkau server. Periksa koneksi internet.',
        );
      }
    } on http.ClientException {
      if (cached == null) {
        _setEvaluationsError(
          'Tidak dapat terhubung ke server. Periksa koneksi internet.',
        );
      }
    } on FormatException catch (e) {
      if (cached == null) _setEvaluationsError(e.message);
    } on HttpException catch (e) {
      if (cached == null) _setEvaluationsError(e.message);
    } catch (_) {
      if (cached == null) {
        _setEvaluationsError('Gagal memuat daftar evaluasi.');
      }
    }
  }

  void _setSubjectsError(String msg) {
    if (!mounted) return;
    setState(() {
      _subjectsError = msg;
      _loadingSubjects = false;
    });
  }

  void _setEvaluationsError(String msg) {
    if (!mounted) return;
    setState(() {
      _evaluationsError = msg;
      _loadingEvaluations = false;
    });
  }

  void _switchTab(_HubTab tab) {
    if (_activeTab == tab) return;
    setState(() => _activeTab = tab);
    if (tab == _HubTab.evaluations && !_evaluationsLoadedOnce) {
      _loadEvaluations();
    }
  }

  void _openSubjectDetail(Map<String, dynamic> subject) {
    if (widget.onOpenSubject != null) {
      widget.onOpenSubject!(subject);
      return;
    }
    final subjectId = int.tryParse('${subject['id'] ?? 0}') ?? 0;
    if (subjectId <= 0) return;

    Navigator.of(context).push<void>(
      MaterialPageRoute(
        settings: RouteSettings(name: '/materi/mapel/$subjectId'),
        builder: (_) => StudentSubjectDetailPage(
          token: widget.token,
          apiRoot: _resolvedApiRoot,
          subjectId: subjectId,
          initialSubjectName: '${subject['name'] ?? ''}',
          initialSubjectCode: '${subject['code'] ?? ''}',
          onOpenMaterial: widget.onOpenMaterial,
          onOpenEvaluations: widget.onEvaluations,
          onOpenEvaluation: widget.onOpenEvaluation,
          onSessionInvalid: widget.onSessionInvalid,
          client: widget.client,
        ),
      ),
    );
  }

  List<Map<String, dynamic>> get _filteredSubjects {
    final q = _searchQuery.trim().toLowerCase();
    if (q.isEmpty) return _subjects;
    return _subjects.where((s) {
      final name = '${s['name'] ?? ''}'.toLowerCase();
      final code = '${s['code'] ?? ''}'.toLowerCase();
      return name.contains(q) || code.contains(q);
    }).toList();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AksesKelasColors.paperOf(context),
      appBar: AppBar(
        backgroundColor: AksesKelasColors.surfaceOf(context),
        surfaceTintColor: Colors.transparent,
        automaticallyImplyLeading: false,
        title: Text(
          'Materi & Evaluasi',
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w800,
            color: AksesKelasColors.navyOf(context),
          ),
        ),
        actions: [
          IconButton(
            tooltip: 'Muat ulang',
            onPressed: _activeTab == _HubTab.subjects
                ? _loadSubjectsCatalog
                : _loadEvaluations,
            icon: AppIcon(
              name: AppIconName.refresh,
              color: AksesKelasColors.navyOf(context),
            ),
          ),
        ],
      ),
      body: EditorialAnimatedCanvas(
        child: RefreshIndicator(
          onRefresh: _activeTab == _HubTab.subjects
              ? _loadSubjectsCatalog
              : _loadEvaluations,
          child: ListView(
            padding: const EdgeInsets.fromLTRB(18, 16, 18, 28),
            children: [
              _buildHeaderCard(context),
              const SizedBox(height: 14),
              _buildTabSwitcher(context),
              const SizedBox(height: 16),
              if (_activeTab == _HubTab.subjects)
                _buildSubjectsTab(context)
              else
                _buildEvaluationsTab(context),
            ],
          ),
        ),
      ),
      bottomNavigationBar:
          widget.bottomBar ??
          StudentNavigationBar(
            selectedSection: StudentNavigationSection.materials,
            onHome: widget.onHome,
            onClass: widget.onClass,
            onMaterials: () {},
            onProgress: widget.onProgress,
            onAccessibility: widget.onAccessibility,
            onEvaluations: widget.onEvaluations,
            onLogout: widget.onLogout,
          ),
    );
  }

  Widget _buildHeaderCard(BuildContext context) {
    return EditorialFadeSlide(
      child: Container(
        padding: const EdgeInsets.all(18),
        decoration: BoxDecoration(
          color: AksesKelasColors.surfaceOf(context),
          borderRadius: BorderRadius.circular(18),
          border: Border.all(color: AksesKelasColors.lineOf(context)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              '01 / RUANG BELAJAR PROGRESIF',
              style: TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w700,
                letterSpacing: 1.1,
                color: AksesKelasColors.tealDarkOf(context),
              ),
            ),
            const SizedBox(height: 6),
            Text(
              _classLabel,
              style: TextStyle(
                fontSize: 22,
                fontWeight: FontWeight.w800,
                letterSpacing: -0.4,
                color: AksesKelasColors.navyOf(context),
              ),
            ),
            const SizedBox(height: 4),
            Text(
              '$_semesterLabel · Pilih mata pelajaran untuk membuka alur 10 pertemuan hingga UTS & UAS.',
              style: TextStyle(
                fontSize: 13,
                height: 1.45,
                color: AksesKelasColors.mutedOf(context),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildTabSwitcher(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(4),
      decoration: BoxDecoration(
        color: AksesKelasColors.surfaceOf(context),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AksesKelasColors.lineOf(context)),
      ),
      child: Row(
        children: [
          Expanded(
            child: _TabButton(
              label: 'Mata Pelajaran (${_subjects.length})',
              selected: _activeTab == _HubTab.subjects,
              onTap: () => _switchTab(_HubTab.subjects),
            ),
          ),
          const SizedBox(width: 4),
          Expanded(
            child: _TabButton(
              label: 'Evaluasi & Tugas',
              selected: _activeTab == _HubTab.evaluations,
              onTap: () => _switchTab(_HubTab.evaluations),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSubjectsTab(BuildContext context) {
    if (_loadingSubjects) {
      return const Padding(
        padding: EdgeInsets.symmetric(vertical: 48),
        child: Center(child: CircularProgressIndicator()),
      );
    }
    if (_subjectsError != null) {
      return _buildErrorCard(context, _subjectsError!, _loadSubjectsCatalog);
    }
    if (!_hasClass || _subjects.isEmpty) {
      return _buildEmptyCard(
        context,
        'Belum ada mata pelajaran aktif',
        'Sekolah belum menetapkan mata pelajaran pada kelas aktif Anda.',
      );
    }

    final filtered = _filteredSubjects;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        TextField(
          controller: _searchController,
          onChanged: (value) => setState(() => _searchQuery = value),
          decoration: InputDecoration(
            hintText: 'Cari mata pelajaran (mis. Matematika, IPA)...',
            prefixIcon: Padding(
              padding: const EdgeInsets.all(12),
              child: AppIcon(
                name: AppIconName.library,
                size: 18,
                color: AksesKelasColors.mutedOf(context),
              ),
            ),
            suffixIcon: _searchQuery.isNotEmpty
                ? IconButton(
                    tooltip: 'Hapus pencarian',
                    onPressed: () {
                      _searchController.clear();
                      setState(() => _searchQuery = '');
                    },
                    icon: AppIcon(
                      name: AppIconName.close,
                      size: 16,
                      color: AksesKelasColors.mutedOf(context),
                    ),
                  )
                : null,
            filled: true,
            fillColor: AksesKelasColors.surfaceOf(context),
            contentPadding: const EdgeInsets.symmetric(
              horizontal: 14,
              vertical: 12,
            ),
            border: OutlineInputBorder(
              borderRadius: BorderRadius.circular(14),
              borderSide: BorderSide(color: AksesKelasColors.lineOf(context)),
            ),
            enabledBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(14),
              borderSide: BorderSide(color: AksesKelasColors.lineOf(context)),
            ),
          ),
        ),
        const SizedBox(height: 14),
        if (filtered.isEmpty)
          _buildEmptyCard(
            context,
            'Mata pelajaran tidak ditemukan',
            'Coba kata kunci lain atau hapus filter pencarian.',
          )
        else
          for (var i = 0; i < filtered.length; i++) ...[
            EditorialFadeSlide(
              delayMs: (i * 35).clamp(0, 220),
              child: _SubjectCatalogCard(
                subject: filtered[i],
                index: i + 1,
                onTap: () => _openSubjectDetail(filtered[i]),
              ),
            ),
            const SizedBox(height: 12),
          ],
      ],
    );
  }

  Widget _buildEvaluationsTab(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SizedBox(
          height: 40,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            itemCount: _evalStatusLabels.length,
            separatorBuilder: (_, _) => const SizedBox(width: 8),
            itemBuilder: (ctx, index) {
              final entry = _evalStatusLabels.entries.elementAt(index);
              final selected = _evalFilter == entry.key;
              return ChoiceChip(
                label: Text(entry.value),
                selected: selected,
                onSelected: (_) {
                  setState(() => _evalFilter = entry.key);
                  _loadEvaluations();
                },
                selectedColor: AksesKelasColors.brandSoftOf(ctx),
                labelStyle: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w700,
                  color: selected
                      ? AksesKelasColors.brandOf(ctx)
                      : AksesKelasColors.inkOf(ctx),
                ),
              );
            },
          ),
        ),
        const SizedBox(height: 14),
        if (_loadingEvaluations)
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 48),
            child: Center(child: CircularProgressIndicator()),
          )
        else if (_evaluationsError != null)
          _buildErrorCard(context, _evaluationsError!, _loadEvaluations)
        else if (_evaluations.isEmpty)
          _buildEmptyCard(
            context,
            'Belum ada evaluasi untuk filter ini',
            'Evaluasi, kuis, UTS, dan UAS akan muncul di sini saat guru menerbitkannya.',
          )
        else
          for (final ev in _evaluations) ...[
            _EvaluationHubCard(
              evaluation: ev,
              onTap: () {
                final evalId = int.tryParse('${ev['id'] ?? 0}') ?? 0;
                if (evalId > 0 && widget.onOpenEvaluation != null) {
                  widget.onOpenEvaluation!(evalId);
                } else {
                  widget.onEvaluations?.call();
                }
              },
            ),
            const SizedBox(height: 10),
          ],
      ],
    );
  }

  Widget _buildErrorCard(
    BuildContext context,
    String message,
    VoidCallback onRetry,
  ) {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: AksesKelasColors.surfaceOf(context),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AksesKelasColors.lineOf(context)),
      ),
      child: Column(
        children: [
          const AppIcon(
            name: AppIconName.alert,
            size: 28,
            color: AksesKelasColors.errorText,
          ),
          const SizedBox(height: 10),
          Text(
            message,
            textAlign: TextAlign.center,
            style: TextStyle(
              fontSize: 13.5,
              color: AksesKelasColors.inkOf(context),
            ),
          ),
          const SizedBox(height: 14),
          FilledButton(
            onPressed: onRetry,
            style: FilledButton.styleFrom(
              backgroundColor: AksesKelasColors.brandOf(context),
            ),
            child: const Text('Coba lagi'),
          ),
        ],
      ),
    );
  }

  Widget _buildEmptyCard(BuildContext context, String title, String subtitle) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(22),
      decoration: BoxDecoration(
        color: AksesKelasColors.surfaceOf(context),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AksesKelasColors.lineOf(context)),
      ),
      child: Column(
        children: [
          AppIcon(
            name: AppIconName.book,
            size: 28,
            color: AksesKelasColors.mutedOf(context),
          ),
          const SizedBox(height: 10),
          Text(
            title,
            textAlign: TextAlign.center,
            style: TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w700,
              color: AksesKelasColors.navyOf(context),
            ),
          ),
          const SizedBox(height: 4),
          Text(
            subtitle,
            textAlign: TextAlign.center,
            style: TextStyle(
              fontSize: 13,
              color: AksesKelasColors.mutedOf(context),
            ),
          ),
        ],
      ),
    );
  }
}

class _TabButton extends StatelessWidget {
  const _TabButton({
    required this.label,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      borderRadius: BorderRadius.circular(10),
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 160),
        height: 42,
        alignment: Alignment.center,
        padding: const EdgeInsets.symmetric(horizontal: 10),
        decoration: BoxDecoration(
          color: selected
              ? AksesKelasColors.brandOf(context)
              : Colors.transparent,
          borderRadius: BorderRadius.circular(10),
        ),
        child: Text(
          label,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: TextStyle(
            fontSize: 13,
            fontWeight: FontWeight.w700,
            color: selected ? Colors.white : AksesKelasColors.navyOf(context),
          ),
        ),
      ),
    );
  }
}

class _SubjectCatalogCard extends StatelessWidget {
  const _SubjectCatalogCard({
    required this.subject,
    required this.index,
    required this.onTap,
  });

  final Map<String, dynamic> subject;
  final int index;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final code = '${subject['code'] ?? 'MAPEL'}';
    final name = '${subject['name'] ?? 'Mata Pelajaran'}';
    final meetingsTotal = int.tryParse('${subject['meetings_total'] ?? 0}') ?? 0;
    final materialsTotal =
        int.tryParse('${subject['materials_total'] ?? 0}') ?? 0;
    final progressPercent =
        int.tryParse('${subject['progress_percent'] ?? 0}') ?? 0;
    final hasUts = subject['has_uts'] == true;
    final hasUas = subject['has_uas'] == true;
    final nextMeeting = subject['next_meeting'] as Map<String, dynamic>?;

    return InkWell(
      borderRadius: BorderRadius.circular(16),
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: AksesKelasColors.surfaceOf(context),
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: AksesKelasColors.lineOf(context)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Text(
                  '${index.toString().padLeft(2, '0')} / $code',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 1.0,
                    color: AksesKelasColors.tealDarkOf(context),
                  ),
                ),
                const Spacer(),
                Text(
                  '$progressPercent%',
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w800,
                    color: AksesKelasColors.brandOf(context),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Text(
              name,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                fontSize: 16.5,
                fontWeight: FontWeight.w800,
                color: AksesKelasColors.navyOf(context),
              ),
            ),
            const SizedBox(height: 10),
            ClipRRect(
              borderRadius: BorderRadius.circular(999),
              child: LinearProgressIndicator(
                value: (progressPercent.clamp(0, 100)) / 100,
                minHeight: 5,
                backgroundColor: AksesKelasColors.lineOf(context),
                color: AksesKelasColors.brandOf(context),
              ),
            ),
            const SizedBox(height: 10),
            Wrap(
              spacing: 6,
              runSpacing: 6,
              children: [
                _MetaChip(label: '$meetingsTotal Pertemuan'),
                _MetaChip(label: '$materialsTotal Materi'),
                if (hasUts) const _MetaChip(label: 'UTS', accent: true),
                if (hasUas) const _MetaChip(label: 'UAS', accent: true),
              ],
            ),
            if (nextMeeting != null) ...[
              const SizedBox(height: 10),
              Row(
                children: [
                  Expanded(
                    child: Text(
                      'Aktif: P${'${nextMeeting['week_number'] ?? 1}'.padLeft(2, '0')} · ${nextMeeting['title'] ?? ''}',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: AksesKelasColors.mutedOf(context),
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  AppIcon(
                    name: AppIconName.arrowRight,
                    size: 16,
                    color: AksesKelasColors.brandOf(context),
                  ),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _EvaluationHubCard extends StatelessWidget {
  const _EvaluationHubCard({required this.evaluation, this.onTap});

  final Map<String, dynamic> evaluation;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final subject = evaluation['subject'] as Map<String, dynamic>?;
    final status = '${evaluation['student_status'] ?? evaluation['status'] ?? ''}';
    final statusLabel = switch (status) {
      'available' => 'Bisa dikerjakan',
      'in_progress' => 'Sedang dikerjakan',
      'submitted' => 'Sudah dikirim',
      'upcoming' => 'Akan datang',
      'closed' => 'Waktu berakhir',
      _ => 'Evaluasi',
    };

    return InkWell(
      borderRadius: BorderRadius.circular(14),
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: AksesKelasColors.surfaceOf(context),
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: AksesKelasColors.lineOf(context)),
        ),
        child: Row(
          children: [
            Container(
              width: 40,
              height: 40,
              alignment: Alignment.center,
              decoration: BoxDecoration(
                color: AksesKelasColors.brandSoftOf(context),
                borderRadius: BorderRadius.circular(11),
              ),
              child: AppIcon(
                name: AppIconName.assignments,
                size: 19,
                color: AksesKelasColors.brandOf(context),
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      if (subject != null) ...[
                        Flexible(
                          child: Text(
                            '${subject['name'] ?? ''}'.toUpperCase(),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 10.5,
                              fontWeight: FontWeight.w700,
                              color: AksesKelasColors.tealDarkOf(context),
                            ),
                          ),
                        ),
                        const SizedBox(width: 6),
                      ],
                      _MetaChip(
                        label: statusLabel,
                        accent: status == 'available' || status == 'in_progress',
                      ),
                    ],
                  ),
                  const SizedBox(height: 4),
                  Text(
                    '${evaluation['title'] ?? 'Evaluasi Pembelajaran'}',
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontSize: 14.5,
                      fontWeight: FontWeight.w700,
                      color: AksesKelasColors.navyOf(context),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 8),
            AppIcon(
              name: AppIconName.arrowRight,
              size: 16,
              color: AksesKelasColors.mutedOf(context),
            ),
          ],
        ),
      ),
    );
  }
}

class _MetaChip extends StatelessWidget {
  const _MetaChip({required this.label, this.accent = false});

  final String label;
  final bool accent;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: accent
            ? AksesKelasColors.brandSoftOf(context)
            : AksesKelasColors.paperOf(context),
        borderRadius: BorderRadius.circular(7),
        border: Border.all(
          color: accent
              ? AksesKelasColors.brandOf(context).withValues(alpha: 0.3)
              : AksesKelasColors.lineOf(context),
        ),
      ),
      child: Text(
        label,
        style: TextStyle(
          fontSize: 11,
          fontWeight: FontWeight.w700,
          color: accent
              ? AksesKelasColors.brandOf(context)
              : AksesKelasColors.mutedOf(context),
        ),
      ),
    );
  }
}

class _SessionHandled implements Exception {
  const _SessionHandled();
}
