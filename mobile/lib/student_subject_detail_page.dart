import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;
import 'package:material_ui/material_ui.dart';

import 'app_icon.dart';
import 'app_theme.dart';
import 'editorial_canvas.dart';
import 'student_api_cache.dart';

/// Subject-first progressive 10-meeting learning page for Flutter mobile,
/// aligned with the AksesKelas website (`/materi/mapel/{subject}`).
///
/// Features:
/// - Horizontal Pertemuan rail (P01–P10) + full-list bottom sheet
/// - Preview-only locked mode for future meetings (P02–P10) with lock banner
///   and jump-to-active CTA
/// - Interactive learning objective checkboxes (server-enforced 423 lock)
/// - Direct access to full 8-section Material Detail, Evaluations (UTS/UAS),
///   and Homework / Final Project submission sheet.
class StudentSubjectDetailPage extends StatefulWidget {
  const StudentSubjectDetailPage({
    super.key,
    required this.token,
    required this.apiRoot,
    required this.subjectId,
    this.initialSubjectName,
    this.initialSubjectCode,
    this.onOpenMaterial,
    this.onOpenEvaluations,
    this.onOpenEvaluation,
    this.onSessionInvalid,
    this.client,
  });

  final String token;
  final String apiRoot;
  final int subjectId;
  final String? initialSubjectName;
  final String? initialSubjectCode;
  final void Function(
    Map<String, dynamic> material,
    Map<String, dynamic>? classroom,
  )?
  onOpenMaterial;
  final VoidCallback? onOpenEvaluations;
  final void Function(int evaluationId)? onOpenEvaluation;
  final Future<void> Function()? onSessionInvalid;
  final http.Client? client;

  @override
  State<StudentSubjectDetailPage> createState() =>
      _StudentSubjectDetailPageState();
}

class _StudentSubjectDetailPageState extends State<StudentSubjectDetailPage> {
  late final http.Client _client = widget.client ?? http.Client();
  bool _loading = true;
  String? _error;
  Map<String, dynamic>? _classroom;
  Map<String, dynamic>? _semester;
  Map<String, dynamic>? _subject;
  Map<String, dynamic> _progress = const {};
  List<Map<String, dynamic>> _meetings = const [];
  List<Map<String, dynamic>> _unscheduledMaterials = const [];
  List<Map<String, dynamic>> _unscheduledEvaluations = const [];
  int _selectedMeetingIndex = 0;
  final Set<String> _togglingObjectives = {};

  String get _normalizedApiRoot =>
      widget.apiRoot.replaceFirst(RegExp(r'/+$'), '');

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
  void dispose() {
    if (widget.client == null) _client.close();
    super.dispose();
  }

  Future<void> _loadDetail({bool preserveSelectedIndex = false}) async {
    final uri = Uri.parse(
      '$_normalizedApiRoot/student/lms/subjects/${widget.subjectId}',
    );
    final cached = StudentApiCache.get(widget.token, uri);
    if (cached != null) {
      _applyDetailData(cached, preserveSelectedIndex: preserveSelectedIndex);
    } else {
      setState(() {
        _loading = true;
        _error = null;
      });
    }
    try {
      final response = await _client
          .get(uri, headers: _headers)
          .timeout(const Duration(seconds: 15));

      if (response.statusCode == 401 || response.statusCode == 403) {
        if (widget.onSessionInvalid != null) {
          await widget.onSessionInvalid!();
          return;
        }
        throw HttpException(
          response.statusCode == 401
              ? 'Sesi Anda telah berakhir. Silakan masuk kembali.'
              : 'Anda tidak memiliki akses ke mata pelajaran ini.',
        );
      }
      if (response.statusCode != 200) {
        throw HttpException(
          response.statusCode >= 500
              ? 'Server mengalami kendala. Coba beberapa saat lagi.'
              : 'Detail mata pelajaran belum dapat dimuat (HTTP ${response.statusCode}).',
        );
      }

      final decoded = jsonDecode(response.body);
      if (decoded is! Map<String, dynamic> ||
          decoded['data'] is! Map<String, dynamic>) {
        throw const FormatException('Format data mata pelajaran tidak valid.');
      }

      final data = decoded['data'] as Map<String, dynamic>;
      StudentApiCache.set(widget.token, uri, data);
      if (!mounted) return;
      _applyDetailData(data, preserveSelectedIndex: preserveSelectedIndex);
    } on TimeoutException {
      if (cached == null) {
        _setError('Koneksi ke server terlalu lama. Coba lagi.');
      }
    } on SocketException {
      if (cached == null) {
        _setError('Tidak dapat menjangkau server. Periksa koneksi internet.');
      }
    } on http.ClientException {
      if (cached == null) {
        _setError('Koneksi HTTP gagal. Periksa koneksi internet.');
      }
    } on FormatException catch (e) {
      if (cached == null) _setError(e.message);
    } on HttpException catch (e) {
      if (cached == null) _setError(e.message);
    } catch (_) {
      if (cached == null) {
        _setError('Terjadi kendala saat memuat detail mata pelajaran.');
      }
    }
  }

  void _applyDetailData(
    Map<String, dynamic> data, {
    bool preserveSelectedIndex = false,
  }) {
    final meetings = (data['meetings'] as List? ?? const [])
        .whereType<Map<String, dynamic>>()
        .toList();
    final unscheduledMaterials =
        (data['unscheduled_materials'] as List? ?? const [])
            .whereType<Map<String, dynamic>>()
            .toList();
    final unscheduledEvaluations =
        (data['unscheduled_evaluations'] as List? ?? const [])
            .whereType<Map<String, dynamic>>()
            .toList();

    int targetIndex = _selectedMeetingIndex;
    if (!preserveSelectedIndex ||
        targetIndex < 0 ||
        targetIndex >= meetings.length) {
      final activeIdx = _findActiveMeetingIndex(meetings);
      targetIndex = activeIdx >= 0 ? activeIdx : 0;
    }

    setState(() {
      _classroom = data['class'] as Map<String, dynamic>?;
      _semester = data['semester'] as Map<String, dynamic>?;
      _subject = data['subject'] as Map<String, dynamic>?;
      _progress = (data['progress'] as Map<String, dynamic>?) ?? const {};
      _meetings = meetings;
      _unscheduledMaterials = unscheduledMaterials;
      _unscheduledEvaluations = unscheduledEvaluations;
      _selectedMeetingIndex = targetIndex;
      _loading = false;
      _error = null;
    });
  }

  void _setError(String message) {
    if (!mounted) return;
    setState(() {
      _error = message;
      _loading = false;
    });
  }

  int _findActiveMeetingIndex(List<Map<String, dynamic>> meetings) {
    for (var i = 0; i < meetings.length; i++) {
      final m = meetings[i];
      final locked = m['is_locked'] == true;
      final status = '${m['timeline_status'] ?? ''}';
      if (!locked && status != 'completed') {
        return i;
      }
    }
    for (var i = 0; i < meetings.length; i++) {
      if (meetings[i]['is_locked'] != true) return i;
    }
    return 0;
  }

  Future<void> _toggleObjective(int weekId, int objectiveIndex) async {
    final key = '$weekId:$objectiveIndex';
    if (_togglingObjectives.contains(key)) return;

    // Optimistic UI: flip objective completion immediately for instant feedback.
    bool? previousState;
    Map<String, dynamic>? targetObj;
    for (final m in _meetings) {
      if (int.tryParse('${m['id'] ?? 0}') == weekId) {
        final objs = (m['objectives'] as List? ?? const []);
        for (final raw in objs) {
          if (raw is Map<String, dynamic> &&
              int.tryParse('${raw['index'] ?? -1}') == objectiveIndex) {
            targetObj = raw;
            previousState = raw['completed'] == true;
            break;
          }
        }
        break;
      }
    }

    setState(() {
      _togglingObjectives.add(key);
      if (targetObj != null && previousState != null) {
        targetObj['completed'] = !previousState;
      }
    });

    try {
      final uri = Uri.parse(
        '$_normalizedApiRoot/student/lms/weeks/$weekId/objectives/$objectiveIndex/toggle',
      );
      final response = await _client
          .post(uri, headers: _headers)
          .timeout(const Duration(seconds: 15));

      if (response.statusCode == 423) {
        if (targetObj != null && previousState != null && mounted) {
          setState(() => targetObj!['completed'] = previousState);
        }
        _showSnack(
          _extractMessage(
            response.body,
            'Pertemuan ini masih terkunci. Selesaikan pertemuan sebelumnya terlebih dahulu.',
          ),
        );
        return;
      }
      if (response.statusCode == 401 || response.statusCode == 403) {
        if (widget.onSessionInvalid != null) await widget.onSessionInvalid!();
        return;
      }
      if (response.statusCode != 200) {
        if (targetObj != null && previousState != null && mounted) {
          setState(() => targetObj!['completed'] = previousState);
        }
        _showSnack(
          _extractMessage(
            response.body,
            'Gagal memperbarui tujuan pembelajaran.',
          ),
        );
        return;
      }

      // Invalidate cached LMS progress & silently re-sync unlock state.
      StudentApiCache.invalidateMatching(widget.token, '/student/lms/');
      StudentApiCache.invalidateMatching(widget.token, '/student/progress');
      unawaited(_loadDetail(preserveSelectedIndex: true));
    } catch (_) {
      if (targetObj != null && previousState != null && mounted) {
        setState(() => targetObj!['completed'] = previousState);
      }
      _showSnack('Gagal terhubung ke server. Coba lagi.');
    } finally {
      if (mounted) {
        setState(() => _togglingObjectives.remove(key));
      }
    }
  }

  Future<void> _openSubmissionSheet(Map<String, dynamic> assignment) async {
    final existing = assignment['submission'] as Map<String, dynamic>?;
    final controller = TextEditingController(
      text: '${existing?['submission_text'] ?? ''}',
    );
    String? sheetError;
    bool submitting = false;

    final submitted = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      showDragHandle: true,
      backgroundColor: AksesKelasColors.surfaceOf(context),
      builder: (sheetCtx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          final bottomInset = MediaQuery.viewInsetsOf(ctx).bottom;
          return Padding(
            padding: EdgeInsets.fromLTRB(20, 4, 20, 20 + bottomInset),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'KUMPULKAN TUGAS',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 1.1,
                    color: AksesKelasColors.tealDarkOf(ctx),
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  '${assignment['title'] ?? 'Tugas Pertemuan'}',
                  style: TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                    color: AksesKelasColors.navyOf(ctx),
                  ),
                ),
                if ('${assignment['instructions'] ?? ''}'.trim().isNotEmpty) ...[
                  const SizedBox(height: 8),
                  Text(
                    '${assignment['instructions']}',
                    style: TextStyle(
                      fontSize: 13,
                      height: 1.5,
                      color: AksesKelasColors.mutedOf(ctx),
                    ),
                  ),
                ],
                const SizedBox(height: 14),
                TextField(
                  controller: controller,
                  minLines: 4,
                  maxLines: 7,
                  textInputAction: TextInputAction.newline,
                  decoration: InputDecoration(
                    labelText: 'Jawaban Anda',
                    hintText:
                        'Tuliskan jawaban, langkah pengerjaan, atau catatan tugas...',
                    alignLabelWithHint: true,
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                ),
                if (sheetError != null) ...[
                  const SizedBox(height: 8),
                  Text(
                    sheetError!,
                    style: const TextStyle(
                      fontSize: 12,
                      color: AksesKelasColors.errorText,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ],
                const SizedBox(height: 16),
                SizedBox(
                  width: double.infinity,
                  height: 48,
                  child: FilledButton(
                    onPressed: submitting
                        ? null
                        : () async {
                            final text = controller.text.trim();
                            if (text.isEmpty) {
                              setSheetState(() {
                                sheetError =
                                    'Tuliskan jawaban terlebih dahulu sebelum mengumpulkan.';
                              });
                              return;
                            }
                            setSheetState(() {
                              submitting = true;
                              sheetError = null;
                            });
                            try {
                              final uri = Uri.parse(
                                '$_normalizedApiRoot/student/lms/assignments/${assignment['id']}/submit',
                              );
                              final res = await _client
                                  .post(
                                    uri,
                                    headers: {
                                      ..._headers,
                                      'Content-Type': 'application/json',
                                    },
                                    body: jsonEncode({'submission_text': text}),
                                  )
                                  .timeout(const Duration(seconds: 15));

                              if (res.statusCode == 201 ||
                                  res.statusCode == 200) {
                                if (ctx.mounted) Navigator.of(ctx).pop(true);
                                return;
                              }
                              setSheetState(() {
                                submitting = false;
                                sheetError = _extractMessage(
                                  res.body,
                                  'Gagal mengumpulkan tugas (HTTP ${res.statusCode}).',
                                );
                              });
                            } catch (_) {
                              setSheetState(() {
                                submitting = false;
                                sheetError =
                                    'Koneksi gagal. Periksa internet Anda dan coba lagi.';
                              });
                            }
                          },
                    style: FilledButton.styleFrom(
                      backgroundColor: AksesKelasColors.brandOf(ctx),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                    ),
                    child: Text(
                      submitting ? 'Mengirim jawaban...' : 'Kirim Jawaban',
                      style: const TextStyle(fontWeight: FontWeight.w600),
                    ),
                  ),
                ),
              ],
            ),
          );
        },
      ),
    );
    controller.dispose();

    if (submitted == true) {
      _showSnack('Tugas berhasil dikumpulkan.');
      await _loadDetail(preserveSelectedIndex: true);
    }
  }

  void _openAllMeetingsSheet() {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      showDragHandle: true,
      backgroundColor: AksesKelasColors.surfaceOf(context),
      builder: (sheetCtx) => FractionallySizedBox(
        heightFactor: 0.78,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 4, 20, 12),
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'ALUR PERTEMUAN SEMESTER',
                          style: TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w700,
                            letterSpacing: 1.1,
                            color: AksesKelasColors.tealDarkOf(sheetCtx),
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          '${_meetings.length} Pertemuan · ${_subject?['name'] ?? widget.initialSubjectName ?? 'Mata Pelajaran'}',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.w700,
                            color: AksesKelasColors.navyOf(sheetCtx),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            Divider(height: 1, color: AksesKelasColors.lineOf(sheetCtx)),
            Expanded(
              child: ListView.separated(
                padding: const EdgeInsets.all(16),
                itemCount: _meetings.length,
                separatorBuilder: (_, _) => const SizedBox(height: 8),
                itemBuilder: (ctx, index) {
                  final m = _meetings[index];
                  final selected = index == _selectedMeetingIndex;
                  final locked = m['is_locked'] == true;
                  final completed = m['timeline_status'] == 'completed';
                  final weekNum = '${m['week_number'] ?? index + 1}'.padLeft(
                    2,
                    '0',
                  );
                  final weekType = '${m['week_type'] ?? 'regular'}';
                  return InkWell(
                    borderRadius: BorderRadius.circular(12),
                    onTap: () {
                      Navigator.of(sheetCtx).pop();
                      setState(() => _selectedMeetingIndex = index);
                    },
                    child: Container(
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: selected
                            ? AksesKelasColors.brandSoftOf(ctx)
                            : AksesKelasColors.paperOf(ctx),
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(
                          color: selected
                              ? AksesKelasColors.brandOf(ctx)
                              : AksesKelasColors.lineOf(ctx),
                        ),
                      ),
                      child: Row(
                        children: [
                          Container(
                            width: 38,
                            height: 38,
                            alignment: Alignment.center,
                            decoration: BoxDecoration(
                              color: locked
                                  ? AksesKelasColors.surfaceOf(ctx)
                                  : completed
                                  ? const Color(0x1f15803d)
                                  : AksesKelasColors.brandSoftOf(ctx),
                              borderRadius: BorderRadius.circular(10),
                              border: Border.all(
                                color: AksesKelasColors.lineOf(ctx),
                              ),
                            ),
                            child: locked
                                ? AppIcon(
                                    name: AppIconName.lock,
                                    size: 16,
                                    color: AksesKelasColors.mutedOf(ctx),
                                  )
                                : completed
                                ? const AppIcon(
                                    name: AppIconName.check,
                                    size: 16,
                                    color: Color(0xff15803d),
                                  )
                                : Text(
                                    weekNum,
                                    style: TextStyle(
                                      fontSize: 13,
                                      fontWeight: FontWeight.w700,
                                      color: AksesKelasColors.brandOf(ctx),
                                    ),
                                  ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: [
                                    Text(
                                      'Pertemuan $weekNum',
                                      style: TextStyle(
                                        fontSize: 11,
                                        fontWeight: FontWeight.w700,
                                        color: AksesKelasColors.tealDarkOf(ctx),
                                      ),
                                    ),
                                    if (weekType == 'uts_pts' ||
                                        weekType == 'uas_pas') ...[
                                      const SizedBox(width: 6),
                                      _PillTag(
                                        label: weekType == 'uts_pts'
                                            ? 'UTS/PTS'
                                            : 'UAS/PAS',
                                        accent: true,
                                      ),
                                    ] else if (locked) ...[
                                      const SizedBox(width: 6),
                                      const _PillTag(label: 'Pratinjau'),
                                    ],
                                  ],
                                ),
                                const SizedBox(height: 2),
                                Text(
                                  '${m['title'] ?? 'Pertemuan'}',
                                  maxLines: 2,
                                  overflow: TextOverflow.ellipsis,
                                  style: TextStyle(
                                    fontSize: 14,
                                    fontWeight: FontWeight.w600,
                                    color: AksesKelasColors.navyOf(ctx),
                                  ),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(width: 8),
                          AppIcon(
                            name: AppIconName.arrowRight,
                            size: 16,
                            color: AksesKelasColors.mutedOf(ctx),
                          ),
                        ],
                      ),
                    ),
                  );
                },
              ),
            ),
          ],
        ),
      ),
    );
  }

  String _extractMessage(String body, String fallback) {
    try {
      final decoded = jsonDecode(body);
      if (decoded is Map<String, dynamic> && decoded['message'] is String) {
        return decoded['message'] as String;
      }
    } catch (_) {}
    return fallback;
  }

  void _showSnack(String message) {
    if (!mounted) return;
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(SnackBar(content: Text(message)));
  }

  @override
  Widget build(BuildContext context) {
    final subjectName =
        '${_subject?['name'] ?? widget.initialSubjectName ?? 'Detail Mata Pelajaran'}';
    final subjectCode =
        '${_subject?['code'] ?? widget.initialSubjectCode ?? ''}'.trim();
    final className = '${_classroom?['name'] ?? ''}'.trim();
    final semesterName = '${_semester?['name'] ?? ''}'.trim();
    final progressPercent =
        int.tryParse('${_progress['progress_percent'] ?? 0}') ?? 0;

    return Scaffold(
      backgroundColor: AksesKelasColors.paperOf(context),
      appBar: AppBar(
        backgroundColor: AksesKelasColors.surfaceOf(context),
        surfaceTintColor: Colors.transparent,
        leading: IconButton(
          tooltip: 'Kembali',
          onPressed: () => Navigator.maybePop(context),
          icon: AppIcon(
            name: AppIconName.arrowLeft,
            color: AksesKelasColors.navyOf(context),
          ),
        ),
        title: Text(
          subjectName,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: TextStyle(
            fontSize: 17,
            fontWeight: FontWeight.w700,
            color: AksesKelasColors.navyOf(context),
          ),
        ),
        actions: [
          if (_meetings.isNotEmpty)
            IconButton(
              tooltip: 'Daftar semua pertemuan',
              onPressed: _openAllMeetingsSheet,
              icon: AppIcon(
                name: AppIconName.activity,
                color: AksesKelasColors.navyOf(context),
              ),
            ),
          IconButton(
            tooltip: 'Muat ulang',
            onPressed: () => _loadDetail(preserveSelectedIndex: true),
            icon: AppIcon(
              name: AppIconName.refresh,
              color: AksesKelasColors.navyOf(context),
            ),
          ),
        ],
      ),
      body: EditorialAnimatedCanvas(
        child: _loading
            ? const Center(child: CircularProgressIndicator())
            : _error != null
            ? _buildErrorState(context)
            : RefreshIndicator(
                onRefresh: () => _loadDetail(preserveSelectedIndex: true),
                child: ListView(
                  padding: const EdgeInsets.fromLTRB(18, 16, 18, 32),
                  children: [
                    _buildSubjectHeroCard(
                      context: context,
                      className: className,
                      subjectCode: subjectCode,
                      subjectName: subjectName,
                      semesterName: semesterName,
                      progressPercent: progressPercent,
                    ),
                    const SizedBox(height: 18),
                    if (_meetings.isNotEmpty) ...[
                      _buildMeetingsRailHeader(context),
                      const SizedBox(height: 10),
                      _buildMeetingsRail(context),
                      const SizedBox(height: 18),
                      _buildSelectedMeetingBody(
                        context,
                        _meetings[_selectedMeetingIndex],
                      ),
                    ] else
                      _buildUnscheduledEmptyNotice(context),
                    if (_unscheduledMaterials.isNotEmpty ||
                        _unscheduledEvaluations.isNotEmpty) ...[
                      const SizedBox(height: 20),
                      _buildUnscheduledSection(context),
                    ],
                  ],
                ),
              ),
      ),
    );
  }

  Widget _buildErrorState(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Container(
          padding: const EdgeInsets.all(20),
          decoration: BoxDecoration(
            color: AksesKelasColors.surfaceOf(context),
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: AksesKelasColors.lineOf(context)),
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const AppIcon(
                name: AppIconName.alert,
                size: 32,
                color: AksesKelasColors.errorText,
              ),
              const SizedBox(height: 12),
              Text(
                'Detail mata pelajaran belum dapat dimuat',
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.w700,
                  color: AksesKelasColors.navyOf(context),
                ),
              ),
              const SizedBox(height: 6),
              Text(
                _error ?? '',
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: 13,
                  color: AksesKelasColors.mutedOf(context),
                ),
              ),
              const SizedBox(height: 16),
              FilledButton(
                onPressed: _loadDetail,
                style: FilledButton.styleFrom(
                  backgroundColor: AksesKelasColors.brandOf(context),
                ),
                child: const Text('Coba lagi'),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildSubjectHeroCard({
    required BuildContext context,
    required String className,
    required String subjectCode,
    required String subjectName,
    required String semesterName,
    required int progressPercent,
  }) {
    final kicker = [
      if (className.isNotEmpty) className,
      if (subjectCode.isNotEmpty) subjectCode,
    ].join(' · ');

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
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      if (kicker.isNotEmpty)
                        Text(
                          kicker.toUpperCase(),
                          style: TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w700,
                            letterSpacing: 1.1,
                            color: AksesKelasColors.tealDarkOf(context),
                          ),
                        ),
                      const SizedBox(height: 4),
                      Text(
                        subjectName,
                        style: TextStyle(
                          fontSize: 22,
                          height: 1.15,
                          fontWeight: FontWeight.w800,
                          letterSpacing: -0.4,
                          color: AksesKelasColors.navyOf(context),
                        ),
                      ),
                      if (semesterName.isNotEmpty) ...[
                        const SizedBox(height: 4),
                        Text(
                          semesterName,
                          style: TextStyle(
                            fontSize: 12,
                            color: AksesKelasColors.mutedOf(context),
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
                const SizedBox(width: 12),
                Column(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    Text(
                      'Progres',
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                        color: AksesKelasColors.mutedOf(context),
                      ),
                    ),
                    Text(
                      '$progressPercent%',
                      style: TextStyle(
                        fontSize: 24,
                        fontWeight: FontWeight.w800,
                        color: AksesKelasColors.brandOf(context),
                      ),
                    ),
                  ],
                ),
              ],
            ),
            const SizedBox(height: 14),
            ClipRRect(
              borderRadius: BorderRadius.circular(999),
              child: LinearProgressIndicator(
                value: (progressPercent.clamp(0, 100)) / 100,
                minHeight: 7,
                backgroundColor: AksesKelasColors.lineOf(context),
                color: AksesKelasColors.brandOf(context),
              ),
            ),
            const SizedBox(height: 12),
            Wrap(
              spacing: 8,
              runSpacing: 6,
              children: [
                _PillTag(label: '${_meetings.length} Pertemuan'),
                _PillTag(
                  label:
                      '${_progress['materials_completed'] ?? 0}/${_progress['materials_total'] ?? 0} Materi',
                ),
                if (_meetings.any((m) => m['week_type'] == 'uts_pts'))
                  const _PillTag(label: 'UTS Tengah Semester', accent: true),
                if (_meetings.any((m) => m['week_type'] == 'uas_pas'))
                  const _PillTag(label: 'UAS Akhir Semester', accent: true),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildMeetingsRailHeader(BuildContext context) {
    return Row(
      children: [
        Expanded(
          child: Text(
            'ALUR PERTEMUAN (${_meetings.length})',
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w700,
              letterSpacing: 1.1,
              color: AksesKelasColors.tealDarkOf(context),
            ),
          ),
        ),
        TextButton(
          onPressed: _openAllMeetingsSheet,
          style: TextButton.styleFrom(
            visualDensity: VisualDensity.compact,
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
          ),
          child: Text(
            'Lihat semua',
            style: TextStyle(
              fontSize: 12,
              fontWeight: FontWeight.w700,
              color: AksesKelasColors.brandOf(context),
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildMeetingsRail(BuildContext context) {
    return SizedBox(
      height: 68,
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        itemCount: _meetings.length,
        separatorBuilder: (_, _) => const SizedBox(width: 8),
        itemBuilder: (ctx, index) {
          final m = _meetings[index];
          final selected = index == _selectedMeetingIndex;
          final locked = m['is_locked'] == true;
          final completed = m['timeline_status'] == 'completed';
          final weekNum = '${m['week_number'] ?? index + 1}'.padLeft(2, '0');
          final weekType = '${m['week_type'] ?? 'regular'}';
          final shortLabel = weekType == 'uts_pts'
              ? 'UTS'
              : weekType == 'uas_pas'
              ? 'UAS'
              : 'P$weekNum';

          return InkWell(
            borderRadius: BorderRadius.circular(14),
            onTap: () => setState(() => _selectedMeetingIndex = index),
            child: AnimatedContainer(
              duration: const Duration(milliseconds: 180),
              width: 72,
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 8),
              decoration: BoxDecoration(
                color: selected
                    ? AksesKelasColors.brandOf(ctx)
                    : AksesKelasColors.surfaceOf(ctx),
                borderRadius: BorderRadius.circular(14),
                border: Border.all(
                  color: selected
                      ? AksesKelasColors.brandOf(ctx)
                      : AksesKelasColors.lineOf(ctx),
                ),
              ),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      if (locked)
                        AppIcon(
                          name: AppIconName.lock,
                          size: 13,
                          color: selected
                              ? Colors.white
                              : AksesKelasColors.mutedOf(ctx),
                        )
                      else if (completed)
                        AppIcon(
                          name: AppIconName.check,
                          size: 13,
                          color: selected
                              ? Colors.white
                              : const Color(0xff15803d),
                        ),
                      if (locked || completed) const SizedBox(width: 3),
                      Text(
                        shortLabel,
                        style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w800,
                          color: selected
                              ? Colors.white
                              : AksesKelasColors.navyOf(ctx),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 3),
                  Text(
                    locked
                        ? 'Terkunci'
                        : completed
                        ? 'Selesai'
                        : 'Aktif',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontSize: 10,
                      fontWeight: FontWeight.w600,
                      color: selected
                          ? Colors.white.withValues(alpha: 0.9)
                          : AksesKelasColors.mutedOf(ctx),
                    ),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }

  Widget _buildSelectedMeetingBody(
    BuildContext context,
    Map<String, dynamic> meeting,
  ) {
    final locked = meeting['is_locked'] == true;
    final weekId = int.tryParse('${meeting['id'] ?? 0}') ?? 0;
    final weekNum = '${meeting['week_number'] ?? 1}'.padLeft(2, '0');
    final weekType = '${meeting['week_type'] ?? 'regular'}';
    final objectives = (meeting['objectives'] as List? ?? const [])
        .whereType<Map<String, dynamic>>()
        .toList();
    final materials = (meeting['materials'] as List? ?? const [])
        .whereType<Map<String, dynamic>>()
        .toList();
    final evaluations = (meeting['evaluations'] as List? ?? const [])
        .whereType<Map<String, dynamic>>()
        .toList();
    final assignments = (meeting['assignments'] as List? ?? const [])
        .whereType<Map<String, dynamic>>()
        .toList();

    final typeLabel = switch (weekType) {
      'uts_pts' => 'UJIAN TENGAH SEMESTER (UTS/PTS)',
      'uas_pas' => 'UJIAN AKHIR SEMESTER (UAS/PAS)',
      'remedial_enrichment' => 'REVIEW, REMEDIAL & PENGAYAAN',
      _ => 'PERTEMUAN $weekNum',
    };

    return Container(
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
            typeLabel,
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w700,
              letterSpacing: 1.1,
              color: AksesKelasColors.tealDarkOf(context),
            ),
          ),
          const SizedBox(height: 6),
          Text(
            '${meeting['title'] ?? 'Pertemuan $weekNum'}',
            style: TextStyle(
              fontSize: 19,
              height: 1.2,
              fontWeight: FontWeight.w800,
              color: AksesKelasColors.navyOf(context),
            ),
          ),
          if ('${meeting['summary'] ?? ''}'.trim().isNotEmpty) ...[
            const SizedBox(height: 6),
            Text(
              '${meeting['summary']}',
              style: TextStyle(
                fontSize: 13.5,
                height: 1.5,
                color: AksesKelasColors.mutedOf(context),
              ),
            ),
          ],
          if (locked) ...[
            const SizedBox(height: 14),
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: AksesKelasColors.isDark(context)
                    ? const Color(0x26f59e0b)
                    : const Color(0xfffffbeb),
                borderRadius: BorderRadius.circular(14),
                border: Border.all(
                  color: AksesKelasColors.isDark(context)
                      ? const Color(0x66f59e0b)
                      : const Color(0xfffcd34d),
                ),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      const AppIcon(
                        name: AppIconName.lock,
                        size: 16,
                        color: Color(0xffb45309),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          'Mode Pratinjau Terkunci',
                          style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.w700,
                            color: AksesKelasColors.isDark(context)
                                ? const Color(0xfffde68a)
                                : const Color(0xff92400e),
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 6),
                  Text(
                    '${meeting['lock_reason'] ?? 'Selesaikan pertemuan sebelumnya untuk membuka akses materi, tugas, dan evaluasi pada pertemuan ini.'}',
                    style: TextStyle(
                      fontSize: 12.5,
                      height: 1.45,
                      color: AksesKelasColors.isDark(context)
                          ? const Color(0xfffef3c7)
                          : const Color(0xff78350f),
                    ),
                  ),
                  const SizedBox(height: 10),
                  OutlinedButton(
                    onPressed: () {
                      final activeIdx = _findActiveMeetingIndex(_meetings);
                      setState(() => _selectedMeetingIndex = activeIdx);
                    },
                    style: OutlinedButton.styleFrom(
                      visualDensity: VisualDensity.compact,
                      side: const BorderSide(color: Color(0xffd97706)),
                      foregroundColor: AksesKelasColors.isDark(context)
                          ? const Color(0xfffde68a)
                          : const Color(0xff92400e),
                    ),
                    child: const Text('Ke Pertemuan Aktif →'),
                  ),
                ],
              ),
            ),
          ],
          if (objectives.isNotEmpty) ...[
            const SizedBox(height: 18),
            _sectionLabel(context, '01 / TUJUAN PEMBELAJARAN'),
            const SizedBox(height: 8),
            for (final obj in objectives)
              _buildObjectiveTile(
                context: context,
                weekId: weekId,
                obj: obj,
                locked: locked,
              ),
          ],
          if (materials.isNotEmpty) ...[
            const SizedBox(height: 18),
            _sectionLabel(context, '02 / MATERI PEMBELAJARAN'),
            const SizedBox(height: 8),
            for (final mat in materials)
              _buildMaterialTile(context: context, mat: mat, locked: locked),
          ],
          if (evaluations.isNotEmpty) ...[
            const SizedBox(height: 18),
            _sectionLabel(context, '03 / EVALUASI & ASESMEN'),
            const SizedBox(height: 8),
            for (final ev in evaluations)
              _buildEvaluationTile(context: context, ev: ev, locked: locked),
          ],
          if (assignments.isNotEmpty) ...[
            const SizedBox(height: 18),
            _sectionLabel(context, '04 / PEKERJAAN RUMAH & TUGAS'),
            const SizedBox(height: 8),
            for (final asg in assignments)
              _buildAssignmentTile(context: context, asg: asg, locked: locked),
          ],
        ],
      ),
    );
  }

  Widget _sectionLabel(BuildContext context, String text) {
    return Text(
      text,
      style: TextStyle(
        fontSize: 11,
        fontWeight: FontWeight.w700,
        letterSpacing: 1.05,
        color: AksesKelasColors.tealDarkOf(context),
      ),
    );
  }

  Widget _buildObjectiveTile({
    required BuildContext context,
    required int weekId,
    required Map<String, dynamic> obj,
    required bool locked,
  }) {
    final idx = int.tryParse('${obj['index'] ?? 0}') ?? 0;
    final completed = obj['completed'] == true;
    final busy = _togglingObjectives.contains('$weekId:$idx');

    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: locked || busy ? null : () => _toggleObjective(weekId, idx),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
          decoration: BoxDecoration(
            color: AksesKelasColors.paperOf(context),
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: AksesKelasColors.lineOf(context)),
          ),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Padding(
                padding: const EdgeInsets.only(top: 1),
                child: busy
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    : AppIcon(
                        name: locked
                            ? AppIconName.lock
                            : completed
                            ? AppIconName.check
                            : AppIconName.activity,
                        size: 18,
                        color: locked
                            ? AksesKelasColors.mutedOf(context)
                            : completed
                            ? const Color(0xff15803d)
                            : AksesKelasColors.brandOf(context),
                      ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  '${obj['text'] ?? ''}',
                  style: TextStyle(
                    fontSize: 13.5,
                    height: 1.45,
                    decoration: completed ? TextDecoration.lineThrough : null,
                    color: locked
                        ? AksesKelasColors.mutedOf(context)
                        : AksesKelasColors.inkOf(context),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildMaterialTile({
    required BuildContext context,
    required Map<String, dynamic> mat,
    required bool locked,
  }) {
    final completed = mat['is_completed'] == true;
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: InkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: locked
            ? () => _showSnack(
                'Selesaikan pertemuan sebelumnya untuk membuka materi ini.',
              )
            : () => widget.onOpenMaterial?.call(mat, _classroom),
        child: Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: AksesKelasColors.paperOf(context),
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
                  color: locked
                      ? AksesKelasColors.surfaceOf(context)
                      : AksesKelasColors.brandSoftOf(context),
                  borderRadius: BorderRadius.circular(11),
                ),
                child: AppIcon(
                  name: locked ? AppIconName.lock : AppIconName.book,
                  size: 19,
                  color: locked
                      ? AksesKelasColors.mutedOf(context)
                      : AksesKelasColors.brandOf(context),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      '${mat['title'] ?? 'Materi Pembelajaran'}',
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 14.5,
                        fontWeight: FontWeight.w700,
                        color: locked
                            ? AksesKelasColors.mutedOf(context)
                            : AksesKelasColors.navyOf(context),
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      locked
                          ? 'Pratinjau terkunci · Materi + Video'
                          : completed
                          ? 'Selesai dibaca · Ketuk untuk mengulas'
                          : 'Bacaan lengkap, Mode Sederhana, Audio & Video',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 12,
                        color: completed
                            ? const Color(0xff15803d)
                            : AksesKelasColors.mutedOf(context),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              AppIcon(
                name: locked ? AppIconName.lock : AppIconName.arrowRight,
                size: 17,
                color: AksesKelasColors.mutedOf(context),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildEvaluationTile({
    required BuildContext context,
    required Map<String, dynamic> ev,
    required bool locked,
  }) {
    final category = '${ev['assessment_category'] ?? 'practice'}';
    final catLabel = switch (category) {
      'uts_pts' => 'UTS / PTS',
      'uas_pas' => 'UAS / PAS',
      'quiz' => 'Kuis',
      'remedial' => 'Remedial',
      _ => 'Latihan Mandiri',
    };
    final score = ev['score'];

    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: InkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: locked
            ? () => _showSnack(
                'Selesaikan pertemuan sebelumnya untuk mengerjakan evaluasi ini.',
              )
            : () {
                final evalId = int.tryParse('${ev['id'] ?? 0}') ?? 0;
                if (evalId > 0 && widget.onOpenEvaluation != null) {
                  widget.onOpenEvaluation!(evalId);
                } else {
                  widget.onOpenEvaluations?.call();
                }
              },
        child: Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: AksesKelasColors.paperOf(context),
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
                  color: locked
                      ? AksesKelasColors.surfaceOf(context)
                      : AksesKelasColors.brandSoftOf(context),
                  borderRadius: BorderRadius.circular(11),
                ),
                child: AppIcon(
                  name: locked ? AppIconName.lock : AppIconName.assignments,
                  size: 19,
                  color: locked
                      ? AksesKelasColors.mutedOf(context)
                      : AksesKelasColors.brandOf(context),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    _PillTag(
                      label: catLabel,
                      accent: category == 'uts_pts' || category == 'uas_pas',
                    ),
                    const SizedBox(height: 4),
                    Text(
                      '${ev['title'] ?? 'Evaluasi'}',
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w700,
                        color: locked
                            ? AksesKelasColors.mutedOf(context)
                            : AksesKelasColors.navyOf(context),
                      ),
                    ),
                    if (score != null) ...[
                      const SizedBox(height: 2),
                      Text(
                        'Nilai: $score',
                        style: const TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w700,
                          color: Color(0xff15803d),
                        ),
                      ),
                    ],
                  ],
                ),
              ),
              const SizedBox(width: 8),
              AppIcon(
                name: locked ? AppIconName.lock : AppIconName.arrowRight,
                size: 17,
                color: AksesKelasColors.mutedOf(context),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildAssignmentTile({
    required BuildContext context,
    required Map<String, dynamic> asg,
    required bool locked,
  }) {
    final submission = asg['submission'] as Map<String, dynamic>?;
    final submitted = submission != null;
    final score = submission?['score'];
    final feedback = '${submission?['teacher_feedback'] ?? ''}'.trim();

    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: AksesKelasColors.paperOf(context),
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: AksesKelasColors.lineOf(context)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    '${asg['title'] ?? 'Tugas Pertemuan'}',
                    style: TextStyle(
                      fontSize: 14.5,
                      fontWeight: FontWeight.w700,
                      color: locked
                          ? AksesKelasColors.mutedOf(context)
                          : AksesKelasColors.navyOf(context),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                _PillTag(
                  label: submitted
                      ? (score != null ? 'Nilai: $score' : 'Dikumpulkan')
                      : (locked ? 'Terkunci' : 'Belum dikumpulkan'),
                  accent: submitted,
                ),
              ],
            ),
            if ('${asg['instructions'] ?? ''}'.trim().isNotEmpty) ...[
              const SizedBox(height: 6),
              Text(
                '${asg['instructions']}',
                style: TextStyle(
                  fontSize: 12.5,
                  height: 1.45,
                  color: AksesKelasColors.mutedOf(context),
                ),
              ),
            ],
            if (feedback.isNotEmpty) ...[
              const SizedBox(height: 8),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: AksesKelasColors.surfaceOf(context),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: AksesKelasColors.lineOf(context)),
                ),
                child: Text(
                  'Catatan Guru: $feedback',
                  style: TextStyle(
                    fontSize: 12,
                    color: AksesKelasColors.inkOf(context),
                  ),
                ),
              ),
            ],
            if (!locked) ...[
              const SizedBox(height: 10),
              SizedBox(
                height: 40,
                child: OutlinedButton(
                  onPressed: () => _openSubmissionSheet(asg),
                  style: OutlinedButton.styleFrom(
                    side: BorderSide(color: AksesKelasColors.brandOf(context)),
                    foregroundColor: AksesKelasColors.brandOf(context),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                  ),
                  child: Text(
                    submitted ? 'Perbarui Jawaban' : 'Kumpulkan Tugas',
                    style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildUnscheduledEmptyNotice(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: AksesKelasColors.surfaceOf(context),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AksesKelasColors.lineOf(context)),
      ),
      child: Text(
        'Alur pertemuan mingguan belum dijadwalkan untuk mata pelajaran ini. Materi yang sudah terbit tetap dapat diakses di bawah.',
        style: TextStyle(
          fontSize: 13.5,
          height: 1.5,
          color: AksesKelasColors.mutedOf(context),
        ),
      ),
    );
  }

  Widget _buildUnscheduledSection(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: AksesKelasColors.surfaceOf(context),
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: AksesKelasColors.lineOf(context)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _sectionLabel(context, 'MATERI & EVALUASI TAMBAHAN'),
          const SizedBox(height: 10),
          for (final mat in _unscheduledMaterials)
            _buildMaterialTile(context: context, mat: mat, locked: false),
          for (final ev in _unscheduledEvaluations)
            _buildEvaluationTile(context: context, ev: ev, locked: false),
        ],
      ),
    );
  }
}

class _PillTag extends StatelessWidget {
  const _PillTag({required this.label, this.accent = false});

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
