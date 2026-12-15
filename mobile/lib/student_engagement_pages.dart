import 'dart:async';
import 'dart:convert';
import 'dart:math' as math;

import 'package:http/http.dart' as http;
import 'package:material_ui/material_ui.dart';

import 'app_icon.dart';
import 'app_theme.dart';
import 'editorial_canvas.dart';
import 'student_api_cache.dart';

class StudentProgressPage extends StatefulWidget {
  const StudentProgressPage({
    required this.token,
    required this.endpoint,
    required this.bottomBar,
    this.onOpenMaterial,
    this.onSessionInvalid,
    this.client,
    super.key,
  });

  final String token;
  final Uri endpoint;
  final Widget bottomBar;
  final void Function(Map<String, dynamic>, Map<String, dynamic>?)?
  onOpenMaterial;
  final Future<void> Function()? onSessionInvalid;
  final http.Client? client;

  @override
  State<StudentProgressPage> createState() => _StudentProgressPageState();
}

class _StudentProgressPageState extends State<StudentProgressPage> {
  late final http.Client _client = widget.client ?? http.Client();
  Map<String, dynamic>? _data;
  Map<String, dynamic>? _semesterData;
  String? _error;
  bool _loading = true;
  int _requestVersion = 0;

  Uri? get _semesterSummaryUri {
    final raw = widget.endpoint.toString();
    final idx = raw.indexOf('/student/progress');
    if (idx <= 0) return null;
    return Uri.parse('${raw.substring(0, idx)}/student/lms/semester-summary');
  }

  String _formatAccessDate(Map<String, dynamic> item) {
    final accessed = DateTime.tryParse(
      item['last_accessed_at']?.toString() ?? '',
    )?.toLocal();
    return accessed == null
        ? 'Waktu akses tidak tersedia'
        : '${accessed.day.toString().padLeft(2, '0')}/${accessed.month.toString().padLeft(2, '0')}/${accessed.year} · ${accessed.hour.toString().padLeft(2, '0')}:${accessed.minute.toString().padLeft(2, '0')}';
  }

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _requestVersion++;
    if (widget.client == null) _client.close();
    super.dispose();
  }

  @override
  void didUpdateWidget(covariant StudentProgressPage oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.token != widget.token ||
        oldWidget.endpoint != widget.endpoint) {
      _data = null;
      _load();
    }
  }

  Future<void> _load() async {
    final requestVersion = ++_requestVersion;
    final cachedProgress = StudentApiCache.get(widget.token, widget.endpoint);
    final semUri = _semesterSummaryUri;
    final cachedSem = semUri != null
        ? StudentApiCache.get(widget.token, semUri)
        : null;
    if (cachedProgress != null) {
      setState(() {
        _data = cachedProgress;
        _semesterData = cachedSem ?? _semesterData;
        _loading = false;
        _error = null;
      });
    } else {
      setState(() {
        _loading = true;
        _error = null;
      });
    }
    try {
      final res = await _client
          .get(
            widget.endpoint,
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer ${widget.token}',
            },
          )
          .timeout(const Duration(seconds: 15));
      if (res.statusCode == 401 || res.statusCode == 403) {
        if (widget.onSessionInvalid != null) await widget.onSessionInvalid!();
        return;
      }
      if (res.statusCode != 200) {
        throw Exception('Progres belajar belum dapat dimuat.');
      }
      final body = jsonDecode(res.body) as Map<String, dynamic>;
      final progressData = body['data'] as Map<String, dynamic>? ?? {};
      StudentApiCache.set(widget.token, widget.endpoint, progressData);
      Map<String, dynamic>? semData = cachedSem;
      if (semUri != null) {
        try {
          final semRes = await _client
              .get(
                semUri,
                headers: {
                  'Accept': 'application/json',
                  'Authorization': 'Bearer ${widget.token}',
                },
              )
              .timeout(const Duration(seconds: 10));
          if (semRes.statusCode == 200) {
            final semBody = jsonDecode(semRes.body);
            if (semBody is Map<String, dynamic> &&
                semBody['data'] is Map<String, dynamic>) {
              semData = semBody['data'] as Map<String, dynamic>;
              StudentApiCache.set(widget.token, semUri, semData);
            }
          }
        } catch (_) {
          // Optional semester summary card fails silently while primary progress renders.
        }
      }
      if (!mounted || requestVersion != _requestVersion) return;
      setState(() {
        _data = progressData;
        _semesterData = semData;
        _loading = false;
        _error = null;
      });
    } catch (e) {
      if (!mounted || requestVersion != _requestVersion) return;
      if (cachedProgress == null) {
        setState(() {
          _error =
              'Progres belajar belum dapat dimuat. Periksa koneksi lalu coba lagi.';
          _loading = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final summary = _data?['summary'] as Map<String, dynamic>? ?? {};
    final subjects = (_data?['subjects'] as List? ?? [])
        .whereType<Map<String, dynamic>>()
        .toList();
    final results = (_data?['evaluation_results'] as List? ?? [])
        .whereType<Map<String, dynamic>>()
        .toList();
    final history = (_data?['material_history'] as List? ?? [])
        .whereType<Map<String, dynamic>>()
        .toList();

    final isDark = AksesKelasColors.isDark(context);
    final surface = AksesKelasColors.surfaceOf(context);
    final paper = AksesKelasColors.paperOf(context);
    final line = AksesKelasColors.lineOf(context);
    final navy = AksesKelasColors.navyOf(context);
    final muted = AksesKelasColors.mutedOf(context);
    final brand = AksesKelasColors.brandOf(context);
    final brandSolid = AksesKelasColors.brandSolidOf(context);
    final brandSoft = AksesKelasColors.brandSoftOf(context);
    final tealDark = AksesKelasColors.tealDarkOf(context);
    final tealSoft = AksesKelasColors.tealSoftOf(context);
    final overallPercent = ((summary['overall_percent'] as num?) ?? 0).clamp(
      0,
      100,
    );
    final progressBadge = overallPercent >= 100
        ? 'Tuntas'
        : overallPercent > 0
        ? 'Berjalan'
        : 'Baru mulai';

    return Scaffold(
      backgroundColor: paper,
      appBar: AppBar(
        backgroundColor: surface,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        scrolledUnderElevation: 0,
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1),
          child: Divider(height: 1, thickness: 1, color: line),
        ),
        title: Text(
          'Progres Belajar',
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w700,
            letterSpacing: -0.35,
            color: navy,
          ),
        ),
      ),
      body: EditorialAnimatedCanvas(
        child: RefreshIndicator(
          onRefresh: _load,
          child: ListView(
          padding: const EdgeInsets.fromLTRB(18, 20, 18, 30),
          children: [
            Row(
              children: [
                Container(width: 18, height: 1.5, color: tealDark),
                const SizedBox(width: 8),
                Text(
                  '01 / RINGKASAN PROGRES',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 1.2,
                    color: tealDark,
                    fontFeatures: const [FontFeature.tabularFigures()],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Text(
              'Rekam jejak belajar Anda',
              style: TextStyle(
                fontSize: 24,
                fontWeight: FontWeight.w700,
                height: 1.15,
                letterSpacing: -0.55,
                color: navy,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              'Pantau capaian materi, evaluasi terkirim, dan riwayat akses kelas aktif.',
              style: TextStyle(fontSize: 13, height: 1.45, color: muted),
            ),
            const SizedBox(height: 18),
            if (_loading)
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 20,
                  vertical: 28,
                ),
                decoration: BoxDecoration(
                  color: surface,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: line),
                ),
                child: Row(
                  children: [
                    SizedBox(
                      width: 20,
                      height: 20,
                      child: CircularProgressIndicator(
                        strokeWidth: 2.2,
                        color: brand,
                      ),
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Text(
                        'Memuat progres belajar…',
                        style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w500,
                          color: muted,
                        ),
                      ),
                    ),
                  ],
                ),
              )
            else if (_error != null)
              _EditorialErrorState(message: _error!, onRetry: _load)
            else if (_data?['has_class'] != true)
              const _EditorialEmptyState(
                title: 'Belum ada kelas aktif',
                message:
                    'Progres belajar akan tercatat setelah kelas aktif ditetapkan.',
              )
            else ...[
              Container(
                clipBehavior: Clip.antiAlias,
                decoration: BoxDecoration(
                  color: surface,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: line),
                  boxShadow: isDark
                      ? const []
                      : [
                          BoxShadow(
                            color: AksesKelasColors.navy.withValues(
                              alpha: 0.06,
                            ),
                            blurRadius: 22,
                            offset: const Offset(0, 8),
                          ),
                        ],
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Padding(
                      padding: const EdgeInsets.fromLTRB(18, 18, 18, 18),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Text(
                                'PROGRES KESELURUHAN',
                                style: TextStyle(
                                  fontSize: 10.5,
                                  fontWeight: FontWeight.w700,
                                  letterSpacing: 1.1,
                                  color: tealDark,
                                ),
                              ),
                              const Spacer(),
                              Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 9,
                                  vertical: 4,
                                ),
                                decoration: BoxDecoration(
                                  color: tealSoft,
                                  borderRadius: BorderRadius.circular(99),
                                ),
                                child: Text(
                                  progressBadge,
                                  style: TextStyle(
                                    fontSize: 11,
                                    fontWeight: FontWeight.w700,
                                    color: tealDark,
                                  ),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 16),
                          _OverallProgressPieChart(
                            overallPercent:
                                int.tryParse(
                                  '${summary['overall_percent'] ?? 0}',
                                ) ??
                                0,
                            materialsCompleted:
                                int.tryParse(
                                  '${summary['materials_completed'] ?? 0}',
                                ) ??
                                0,
                            materialsTotal:
                                int.tryParse(
                                  '${summary['materials_total'] ?? 0}',
                                ) ??
                                0,
                            evaluationsCompleted:
                                int.tryParse(
                                  '${summary['evaluations_completed'] ?? 0}',
                                ) ??
                                0,
                            evaluationsTotal:
                                int.tryParse(
                                  '${summary['evaluations_total'] ?? 0}',
                                ) ??
                                0,
                            brandColor: brandSolid,
                            tealColor: isDark
                                ? AksesKelasColors.darkTeal
                                : AksesKelasColors.teal,
                            trackColor: line,
                            navy: navy,
                            muted: muted,
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              if (_semesterData?['semester'] is Map<String, dynamic>) ...[
                const SizedBox(height: 14),
                _SemesterSummaryCard(semesterData: _semesterData!),
              ],
              const SizedBox(height: 26),
              _ProgressSectionHeader(
                number: '02',
                title: 'Per Mata Pelajaran',
                trailing: subjects.isEmpty ? null : '${subjects.length} mapel',
              ),
              const SizedBox(height: 12),
              if (subjects.isEmpty)
                const _EditorialEmptyState(
                  title: 'Belum ada mata pelajaran',
                  message:
                      'Mata pelajaran aktif pada kelas Anda akan tampil di sini.',
                )
              else
                Container(
                  clipBehavior: Clip.antiAlias,
                  decoration: BoxDecoration(
                    color: surface,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: line),
                  ),
                  child: Column(
                    children: [
                      for (var i = 0; i < subjects.length; i++) ...[
                        Padding(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 16,
                            vertical: 14,
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  Text(
                                    (i + 1).toString().padLeft(2, '0'),
                                    style: TextStyle(
                                      fontSize: 11.5,
                                      fontWeight: FontWeight.w700,
                                      color: tealDark,
                                      fontFeatures: const [
                                        FontFeature.tabularFigures(),
                                      ],
                                    ),
                                  ),
                                  const SizedBox(width: 10),
                                  Expanded(
                                    child: Text(
                                      subjects[i]['name']?.toString() ??
                                          'Mapel',
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: TextStyle(
                                        fontSize: 14,
                                        fontWeight: FontWeight.w700,
                                        color: navy,
                                      ),
                                    ),
                                  ),
                                  const SizedBox(width: 10),
                                  Text(
                                    '${subjects[i]['percent'] ?? 0}%',
                                    style: TextStyle(
                                      fontSize: 13.5,
                                      fontWeight: FontWeight.w700,
                                      color: brand,
                                      fontFeatures: const [
                                        FontFeature.tabularFigures(),
                                      ],
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 8),
                              ClipRRect(
                                borderRadius: BorderRadius.circular(99),
                                child: LinearProgressIndicator(
                                  value:
                                      (((subjects[i]['percent'] as num?) ?? 0) /
                                              100)
                                          .clamp(0.0, 1.0),
                                  minHeight: 6,
                                  backgroundColor: brandSoft,
                                  color: brandSolid,
                                ),
                              ),
                              const SizedBox(height: 6),
                              Text(
                                '${subjects[i]['materials_completed'] ?? 0} dari ${subjects[i]['materials_total'] ?? 0} materi selesai',
                                style: TextStyle(
                                  fontSize: 11.5,
                                  fontWeight: FontWeight.w500,
                                  color: muted,
                                  fontFeatures: const [
                                    FontFeature.tabularFigures(),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),
                        if (i < subjects.length - 1)
                          Divider(height: 1, thickness: 1, color: line),
                      ],
                    ],
                  ),
                ),
              const SizedBox(height: 26),
              _ProgressSectionHeader(
                number: '03',
                title: 'Riwayat Evaluasi',
                trailing: results.isEmpty
                    ? 'Belum ada'
                    : '${results.length} evaluasi',
              ),
              const SizedBox(height: 12),
              if (results.isEmpty)
                const _EditorialEmptyState(
                  title: 'Belum ada evaluasi dikirim',
                  message:
                      'Evaluasi yang telah Anda kerjakan akan muncul di sini.',
                )
              else
                Container(
                  clipBehavior: Clip.antiAlias,
                  decoration: BoxDecoration(
                    color: surface,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: line),
                  ),
                  child: Column(
                    children: [
                      for (var i = 0; i < results.length; i++) ...[
                        Padding(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 16,
                            vertical: 14,
                          ),
                          child: Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Padding(
                                padding: const EdgeInsets.only(top: 1),
                                child: Text(
                                  (i + 1).toString().padLeft(2, '0'),
                                  style: TextStyle(
                                    fontSize: 11.5,
                                    fontWeight: FontWeight.w700,
                                    color: tealDark,
                                    fontFeatures: const [
                                      FontFeature.tabularFigures(),
                                    ],
                                  ),
                                ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    if ((results[i]['subject_name']
                                                ?.toString() ??
                                            '')
                                        .isNotEmpty) ...[
                                      Text(
                                        (results[i]['subject_name']
                                                    ?.toString() ??
                                                '')
                                            .toUpperCase(),
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: TextStyle(
                                          fontSize: 10,
                                          fontWeight: FontWeight.w700,
                                          letterSpacing: 0.8,
                                          color: muted,
                                        ),
                                      ),
                                      const SizedBox(height: 3),
                                    ],
                                    Text(
                                      results[i]['title']?.toString() ??
                                          'Evaluasi',
                                      maxLines: 2,
                                      overflow: TextOverflow.ellipsis,
                                      style: TextStyle(
                                        fontSize: 14,
                                        fontWeight: FontWeight.w600,
                                        height: 1.3,
                                        color: navy,
                                      ),
                                    ),
                                    const SizedBox(height: 8),
                                    Container(
                                      padding: const EdgeInsets.symmetric(
                                        horizontal: 8,
                                        vertical: 3,
                                      ),
                                      decoration: BoxDecoration(
                                        color:
                                            results[i]['results_published'] ==
                                                true
                                            ? AksesKelasColors.successSoftOf(
                                                context,
                                              )
                                            : AksesKelasColors.warningSoftOf(
                                                context,
                                              ),
                                        borderRadius: BorderRadius.circular(6),
                                      ),
                                      child: Text(
                                        results[i]['results_published'] == true
                                            ? 'Hasil terbit'
                                            : 'Menunggu nilai',
                                        style: TextStyle(
                                          fontSize: 10.5,
                                          fontWeight: FontWeight.w600,
                                          color:
                                              results[i]['results_published'] ==
                                                  true
                                              ? AksesKelasColors.successOf(
                                                  context,
                                                )
                                              : AksesKelasColors.warningOf(
                                                  context,
                                                ),
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),
                        if (i < results.length - 1)
                          Divider(height: 1, thickness: 1, color: line),
                      ],
                    ],
                  ),
                ),
              const SizedBox(height: 26),
              _ProgressSectionHeader(
                number: '04',
                title: 'Riwayat Materi',
                trailing: history.isEmpty
                    ? 'Belum ada'
                    : '${history.length} materi',
              ),
              const SizedBox(height: 12),
              if (history.isEmpty)
                const _EditorialEmptyState(
                  title: 'Belum ada riwayat materi',
                  message: 'Materi yang dibuka akan tampil di sini.',
                )
              else
                Container(
                  clipBehavior: Clip.antiAlias,
                  decoration: BoxDecoration(
                    color: surface,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: line),
                  ),
                  child: Material(
                    color: Colors.transparent,
                    child: Column(
                      children: [
                        for (var i = 0; i < history.length; i++) ...[
                          InkWell(
                            onTap: widget.onOpenMaterial == null
                                ? null
                                : () => widget.onOpenMaterial!(
                                    {
                                      'id': history[i]['material_id'],
                                      'title': history[i]['title'],
                                    },
                                    {'name': history[i]['class_name']},
                                  ),
                            child: Padding(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 16,
                                vertical: 14,
                              ),
                              child: Row(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Padding(
                                    padding: const EdgeInsets.only(top: 1),
                                    child: Text(
                                      (i + 1).toString().padLeft(2, '0'),
                                      style: TextStyle(
                                        fontSize: 11.5,
                                        fontWeight: FontWeight.w700,
                                        color: tealDark,
                                        fontFeatures: const [
                                          FontFeature.tabularFigures(),
                                        ],
                                      ),
                                    ),
                                  ),
                                  const SizedBox(width: 12),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                          '${history[i]['subject_name'] ?? 'Mata pelajaran'} · ${history[i]['class_name'] ?? 'Kelas'}',
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: TextStyle(
                                            fontSize: 11,
                                            fontWeight: FontWeight.w600,
                                            color: tealDark,
                                          ),
                                        ),
                                        const SizedBox(height: 3),
                                        Text(
                                          history[i]['title']?.toString() ??
                                              'Materi',
                                          maxLines: 2,
                                          overflow: TextOverflow.ellipsis,
                                          style: TextStyle(
                                            fontSize: 14,
                                            fontWeight: FontWeight.w600,
                                            height: 1.3,
                                            color: navy,
                                          ),
                                        ),
                                        const SizedBox(height: 8),
                                        Wrap(
                                          spacing: 8,
                                          runSpacing: 6,
                                          crossAxisAlignment:
                                              WrapCrossAlignment.center,
                                          children: [
                                            Container(
                                              padding:
                                                  const EdgeInsets.symmetric(
                                                    horizontal: 8,
                                                    vertical: 3,
                                                  ),
                                              decoration: BoxDecoration(
                                                color:
                                                    history[i]['is_completed'] ==
                                                        true
                                                    ? tealSoft
                                                    : brandSoft,
                                                borderRadius:
                                                    BorderRadius.circular(6),
                                              ),
                                              child: Text(
                                                history[i]['is_completed'] ==
                                                        true
                                                    ? 'Selesai'
                                                    : 'Belum selesai',
                                                style: TextStyle(
                                                  fontSize: 10.5,
                                                  fontWeight: FontWeight.w600,
                                                  color:
                                                      history[i]['is_completed'] ==
                                                          true
                                                      ? tealDark
                                                      : brand,
                                                ),
                                              ),
                                            ),
                                            Text(
                                              _formatAccessDate(history[i]),
                                              style: TextStyle(
                                                fontSize: 11,
                                                color: muted,
                                                fontFeatures: const [
                                                  FontFeature.tabularFigures(),
                                                ],
                                              ),
                                            ),
                                          ],
                                        ),
                                      ],
                                    ),
                                  ),
                                  if (widget.onOpenMaterial != null) ...[
                                    const SizedBox(width: 8),
                                    Padding(
                                      padding: const EdgeInsets.only(top: 10),
                                      child: AppIcon(
                                        name: AppIconName.arrowRight,
                                        size: 16,
                                        color: muted,
                                      ),
                                    ),
                                  ],
                                ],
                              ),
                            ),
                          ),
                          if (i < history.length - 1)
                            Divider(height: 1, thickness: 1, color: line),
                        ],
                      ],
                    ),
                  ),
                ),
            ],
          ],
        ),
        ),
      ),
      bottomNavigationBar: widget.bottomBar,
    );
  }
}

class _OverallProgressPieChart extends StatelessWidget {
  const _OverallProgressPieChart({
    required this.overallPercent,
    required this.materialsCompleted,
    required this.materialsTotal,
    required this.evaluationsCompleted,
    required this.evaluationsTotal,
    required this.brandColor,
    required this.tealColor,
    required this.trackColor,
    required this.navy,
    required this.muted,
  });

  final int overallPercent;
  final int materialsCompleted;
  final int materialsTotal;
  final int evaluationsCompleted;
  final int evaluationsTotal;
  final Color brandColor;
  final Color tealColor;
  final Color trackColor;
  final Color navy;
  final Color muted;

  @override
  Widget build(BuildContext context) {
    final totalUnits = materialsTotal + evaluationsTotal;
    final matRatio = totalUnits > 0
        ? (materialsCompleted / totalUnits).clamp(0.0, 1.0)
        : 0.0;
    final evalRatio = totalUnits > 0
        ? (evaluationsCompleted / totalUnits).clamp(0.0, 1.0 - matRatio)
        : 0.0;
    final remaining = math.max(
      0,
      totalUnits - (materialsCompleted + evaluationsCompleted),
    );
    final reduceMotion = MediaQuery.disableAnimationsOf(context);

    return Row(
      children: [
        SizedBox(
          width: 112,
          height: 112,
          child: TweenAnimationBuilder<double>(
            tween: Tween(begin: reduceMotion ? 1.0 : 0.0, end: 1.0),
            duration: Duration(milliseconds: reduceMotion ? 1 : 480),
            curve: Curves.easeOutCubic,
            builder: (context, anim, _) => Stack(
              alignment: Alignment.center,
              children: [
                CustomPaint(
                  size: const Size(112, 112),
                  painter: _PieChartPainter(
                    materialSweep: matRatio * anim,
                    evaluationSweep: evalRatio * anim,
                    materialColor: brandColor,
                    evaluationColor: tealColor,
                    trackColor: trackColor,
                  ),
                ),
                Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      '$overallPercent%',
                      style: TextStyle(
                        fontSize: 22,
                        fontWeight: FontWeight.w800,
                        height: 1.05,
                        color: navy,
                        fontFeatures: const [FontFeature.tabularFigures()],
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      'Selesai',
                      style: TextStyle(
                        fontSize: 10,
                        fontWeight: FontWeight.w600,
                        color: muted,
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
        const SizedBox(width: 18),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              _PieLegendRow(
                color: brandColor,
                label: 'Materi selesai',
                value: '$materialsCompleted / $materialsTotal',
                navy: navy,
                muted: muted,
              ),
              const SizedBox(height: 10),
              _PieLegendRow(
                color: tealColor,
                label: 'Evaluasi dikirim',
                value: '$evaluationsCompleted / $evaluationsTotal',
                navy: navy,
                muted: muted,
              ),
              const SizedBox(height: 10),
              _PieLegendRow(
                color: trackColor,
                label: 'Belum selesai',
                value: '$remaining item',
                navy: navy,
                muted: muted,
              ),
            ],
          ),
        ),
      ],
    );
  }
}

class _PieLegendRow extends StatelessWidget {
  const _PieLegendRow({
    required this.color,
    required this.label,
    required this.value,
    required this.navy,
    required this.muted,
  });

  final Color color;
  final String label;
  final String value;
  final Color navy;
  final Color muted;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Container(
          width: 10,
          height: 10,
          decoration: BoxDecoration(
            color: color,
            borderRadius: BorderRadius.circular(3),
          ),
        ),
        const SizedBox(width: 8),
        Expanded(
          child: Text(
            label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              fontSize: 12,
              fontWeight: FontWeight.w500,
              color: muted,
            ),
          ),
        ),
        const SizedBox(width: 6),
        Text(
          value,
          style: TextStyle(
            fontSize: 12.5,
            fontWeight: FontWeight.w700,
            color: navy,
            fontFeatures: const [FontFeature.tabularFigures()],
          ),
        ),
      ],
    );
  }
}

class _PieChartPainter extends CustomPainter {
  const _PieChartPainter({
    required this.materialSweep,
    required this.evaluationSweep,
    required this.materialColor,
    required this.evaluationColor,
    required this.trackColor,
  });

  final double materialSweep;
  final double evaluationSweep;
  final Color materialColor;
  final Color evaluationColor;
  final Color trackColor;

  @override
  void paint(Canvas canvas, Size size) {
    const strokeWidth = 14.0;
    final center = Offset(size.width / 2, size.height / 2);
    final radius = (math.min(size.width, size.height) - strokeWidth) / 2;
    final rect = Rect.fromCircle(center: center, radius: radius);

    final trackPaint = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = strokeWidth
      ..color = trackColor;
    canvas.drawCircle(center, radius, trackPaint);

    var startAngle = -math.pi / 2;
    if (materialSweep > 0) {
      final sweep = materialSweep * 2 * math.pi;
      final matPaint = Paint()
        ..style = PaintingStyle.stroke
        ..strokeWidth = strokeWidth
        ..strokeCap = StrokeCap.butt
        ..color = materialColor;
      canvas.drawArc(rect, startAngle, sweep, false, matPaint);
      startAngle += sweep;
    }

    if (evaluationSweep > 0) {
      final sweep = evaluationSweep * 2 * math.pi;
      final evalPaint = Paint()
        ..style = PaintingStyle.stroke
        ..strokeWidth = strokeWidth
        ..strokeCap = StrokeCap.butt
        ..color = evaluationColor;
      canvas.drawArc(rect, startAngle, sweep, false, evalPaint);
    }
  }

  @override
  bool shouldRepaint(covariant _PieChartPainter old) =>
      old.materialSweep != materialSweep ||
      old.evaluationSweep != evaluationSweep ||
      old.materialColor != materialColor ||
      old.evaluationColor != evaluationColor ||
      old.trackColor != trackColor;
}

class _SemesterSummaryCard extends StatelessWidget {
  const _SemesterSummaryCard({required this.semesterData});

  final Map<String, dynamic> semesterData;

  @override
  Widget build(BuildContext context) {
    final semester = semesterData['semester'] as Map<String, dynamic>? ?? {};
    final summary =
        semesterData['semester_summary'] as Map<String, dynamic>? ?? {};
    final outstanding =
        (semesterData['outstanding_tasks'] as List? ?? const []).length;
    final nextActivity = semesterData['next_activity'] as Map<String, dynamic>?;
    final weeksDone = int.tryParse('${summary['weeks_completed'] ?? 0}') ?? 0;
    final weeksTotal = int.tryParse('${summary['weeks_total'] ?? 0}') ?? 0;
    final avgScore = summary['average_score'];
    final statusRaw = '${summary['completion_status'] ?? 'in_progress'}';
    final statusLabel = switch (statusRaw) {
      'completed' => 'Semester Tuntas',
      'at_risk' => 'Perlu Perhatian',
      _ => 'Sedang Berjalan',
    };

    final surface = AksesKelasColors.surfaceOf(context);
    final paper = AksesKelasColors.paperOf(context);
    final line = AksesKelasColors.lineOf(context);
    final navy = AksesKelasColors.navyOf(context);
    final muted = AksesKelasColors.mutedOf(context);
    final tealDark = AksesKelasColors.tealDarkOf(context);
    final brand = AksesKelasColors.brandOf(context);
    final brandSoft = AksesKelasColors.brandSoftOf(context);

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: surface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: line),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  'RINGKASAN SEMESTER AKTIF',
                  style: TextStyle(
                    fontSize: 10.5,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 1.05,
                    color: tealDark,
                  ),
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: brandSoft,
                  borderRadius: BorderRadius.circular(7),
                ),
                child: Text(
                  statusLabel,
                  style: TextStyle(
                    fontSize: 10.5,
                    fontWeight: FontWeight.w700,
                    color: brand,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 4),
          Text(
            '${semester['name'] ?? 'Semester Aktif'}',
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w800,
              color: navy,
            ),
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: _SemesterMetricTile(
                  label: 'Pertemuan',
                  value: '$weeksDone/$weeksTotal',
                  paper: paper,
                  line: line,
                  navy: navy,
                  muted: muted,
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: _SemesterMetricTile(
                  label: 'Tugas Aktif',
                  value: '$outstanding',
                  paper: paper,
                  line: line,
                  navy: navy,
                  muted: muted,
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: _SemesterMetricTile(
                  label: 'Rata-rata',
                  value: avgScore == null ? '—' : '$avgScore',
                  paper: paper,
                  line: line,
                  navy: navy,
                  muted: muted,
                ),
              ),
            ],
          ),
          if (nextActivity != null) ...[
            const SizedBox(height: 10),
            Text(
              'Langkah berikutnya: ${nextActivity['title'] ?? nextActivity['label'] ?? ''}',
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w600,
                color: muted,
              ),
            ),
          ],
        ],
      ),
    );
  }
}

class _SemesterMetricTile extends StatelessWidget {
  const _SemesterMetricTile({
    required this.label,
    required this.value,
    required this.paper,
    required this.line,
    required this.navy,
    required this.muted,
  });

  final String label;
  final String value;
  final Color paper;
  final Color line;
  final Color navy;
  final Color muted;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 9),
      decoration: BoxDecoration(
        color: paper,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: line),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              fontSize: 10.5,
              fontWeight: FontWeight.w600,
              color: muted,
            ),
          ),
          const SizedBox(height: 2),
          Text(
            value,
            style: TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w800,
              color: navy,
              fontFeatures: const [FontFeature.tabularFigures()],
            ),
          ),
        ],
      ),
    );
  }
}

class _ProgressSectionHeader extends StatelessWidget {
  const _ProgressSectionHeader({
    required this.number,
    required this.title,
    this.trailing,
  });

  final String number;
  final String title;
  final String? trailing;

  @override
  Widget build(BuildContext context) {
    final tealDark = AksesKelasColors.tealDarkOf(context);
    final navy = AksesKelasColors.navyOf(context);
    final muted = AksesKelasColors.mutedOf(context);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Container(width: 14, height: 1.5, color: tealDark),
            const SizedBox(width: 7),
            Text(
              number,
              style: TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w700,
                letterSpacing: 1.1,
                color: tealDark,
                fontFeatures: const [FontFeature.tabularFigures()],
              ),
            ),
            const Spacer(),
            if (trailing != null)
              Text(
                trailing!,
                style: TextStyle(
                  fontSize: 11.5,
                  fontWeight: FontWeight.w600,
                  color: muted,
                  fontFeatures: const [FontFeature.tabularFigures()],
                ),
              ),
          ],
        ),
        const SizedBox(height: 4),
        Text(
          title,
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w700,
            letterSpacing: -0.35,
            color: navy,
          ),
        ),
      ],
    );
  }
}

class StudentBookmarksPage extends StatefulWidget {
  const StudentBookmarksPage({
    required this.token,
    required this.endpoint,
    required this.apiRoot,
    required this.onOpenMaterial,
    required this.bottomBar,
    this.onSessionInvalid,
    this.client,
    super.key,
  });

  final String token;
  final Uri endpoint;
  final String apiRoot;
  final void Function(
    Map<String, dynamic> material,
    Map<String, dynamic>? classroom,
  )
  onOpenMaterial;
  final Widget bottomBar;
  final Future<void> Function()? onSessionInvalid;
  final http.Client? client;

  @override
  State<StudentBookmarksPage> createState() => _StudentBookmarksPageState();
}

class _StudentBookmarksPageState extends State<StudentBookmarksPage> {
  late final http.Client _client = widget.client ?? http.Client();
  List<Map<String, dynamic>> _items = [];
  String? _error;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    if (widget.client == null) _client.close();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await _client
          .get(
            widget.endpoint,
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer ${widget.token}',
            },
          )
          .timeout(const Duration(seconds: 15));
      if (res.statusCode == 401 || res.statusCode == 403) {
        if (widget.onSessionInvalid != null) await widget.onSessionInvalid!();
        return;
      }
      if (res.statusCode != 200) {
        throw Exception('Bookmark belum dapat dimuat.');
      }
      final body = jsonDecode(res.body) as Map<String, dynamic>;
      if (!mounted) return;
      setState(() {
        _items = (body['data']?['items'] as List? ?? [])
            .whereType<Map<String, dynamic>>()
            .toList();
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = 'Daftar bookmark belum dapat dimuat. Periksa koneksi lalu coba lagi.';
        _loading = false;
      });
    }
  }

  Future<void> _remove(Object id) async {
    final normalized = widget.apiRoot.replaceFirst(RegExp(r'/+$'), '');
    await _client.post(
      Uri.parse('$normalized/student/materials/$id/bookmark'),
      headers: {
        'Accept': 'application/json',
        'Authorization': 'Bearer ${widget.token}',
      },
    );
    await _load();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    backgroundColor: AksesKelasColors.paperOf(context),
    appBar: AppBar(title: const Text('Bookmark Materi')),
    body: RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 18, 16, 28),
        children: [
          if (_loading)
            const Padding(
              padding: EdgeInsets.all(40),
              child: Center(child: CircularProgressIndicator()),
            )
          else if (_error != null)
            _EditorialErrorState(message: _error!, onRetry: _load)
          else if (_items.isEmpty)
            const _EditorialEmptyState(
              title: 'Belum ada materi ditandai',
              message: 'Tekan tombol Simpan penanda pada halaman detail materi untuk menyimpannya di sini.',
            )
          else
            Container(
              decoration: BoxDecoration(
                color: AksesKelasColors.surfaceOf(context),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AksesKelasColors.lineOf(context)),
              ),
              child: Column(
                children: [
                  for (var i = 0; i < _items.length; i++) ...[
                    ListTile(
                      contentPadding: const EdgeInsets.symmetric(
                        horizontal: 14,
                        vertical: 6,
                      ),
                      title: Text(
                        _items[i]['title']?.toString() ?? 'Materi',
                        style: TextStyle(
                          fontWeight: FontWeight.w600,
                          color: AksesKelasColors.navyOf(context),
                        ),
                      ),
                      subtitle: Text(
                        _items[i]['subject_name']?.toString() ?? '',
                        style: TextStyle(
                          fontSize: 12,
                          color: AksesKelasColors.tealDarkOf(context),
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      onTap: () => widget.onOpenMaterial(_items[i], null),
                      trailing: IconButton(
                        tooltip: 'Hapus penanda',
                        icon: AppIcon(
                          name: AppIconName.close,
                          size: 18,
                          color: AksesKelasColors.mutedOf(context),
                        ),
                        onPressed: () {
                          final id = _items[i]['id'];
                          if (id != null) unawaited(_remove(id));
                        },
                      ),
                    ),
                    if (i < _items.length - 1) const Divider(height: 1),
                  ],
                ],
              ),
            ),
        ],
      ),
    ),
    bottomNavigationBar: widget.bottomBar,
  );
}

class StudentNotificationsPage extends StatefulWidget {
  const StudentNotificationsPage({
    required this.token,
    required this.endpoint,
    required this.readEndpoint,
    required this.onOpenMaterial,
    required this.onOpenEvaluations,
    this.bottomBar,
    this.onSessionInvalid,
    this.client,
    super.key,
  });

  final String token;
  final Uri endpoint;
  final Uri readEndpoint;
  final void Function(
    Map<String, dynamic> material,
    Map<String, dynamic>? classroom,
  )
  onOpenMaterial;
  final VoidCallback onOpenEvaluations;
  final Widget? bottomBar;
  final Future<void> Function()? onSessionInvalid;
  final http.Client? client;

  @override
  State<StudentNotificationsPage> createState() =>
      _StudentNotificationsPageState();
}

class _StudentNotificationsPageState extends State<StudentNotificationsPage> {
  late final http.Client _client = widget.client ?? http.Client();
  List<Map<String, dynamic>> _items = [];
  int _unreadCount = 0;
  String? _error;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    if (widget.client == null) _client.close();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await _client
          .get(
            widget.endpoint,
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer ${widget.token}',
            },
          )
          .timeout(const Duration(seconds: 15));
      if (res.statusCode == 401 || res.statusCode == 403) {
        if (widget.onSessionInvalid != null) await widget.onSessionInvalid!();
        return;
      }
      if (res.statusCode != 200) {
        throw Exception('Notifikasi belum dapat dimuat.');
      }
      final body = jsonDecode(res.body) as Map<String, dynamic>;
      if (!mounted) return;
      setState(() {
        _items = (body['data']?['items'] as List? ?? [])
            .whereType<Map<String, dynamic>>()
            .toList();
        _unreadCount = (body['data']?['unread_count'] as num?)?.toInt() ?? 0;
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error =
            'Notifikasi belum dapat dimuat. Periksa koneksi lalu coba lagi.';
        _loading = false;
      });
    }
  }

  Future<void> _markRead(List<String> keys) async {
    if (keys.isEmpty) return;
    await _client.post(
      widget.readEndpoint,
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'Authorization': 'Bearer ${widget.token}',
      },
      body: jsonEncode({'keys': keys}),
    );
    await _load();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    backgroundColor: AksesKelasColors.paperOf(context),
    appBar: AppBar(
      title: const Text('Notifikasi'),
      actions: [
        if (_unreadCount > 0)
          TextButton(
            onPressed: () {
              final keys = _items
                  .where((i) => i['is_read'] != true)
                  .map((i) => i['key']?.toString() ?? '')
                  .where((k) => k.isNotEmpty)
                  .toList();
              unawaited(_markRead(keys));
            },
            child: const Text('Tandai dibaca'),
          ),
      ],
    ),
    body: RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 18, 16, 28),
        children: [
          if (_loading)
            const Padding(
              padding: EdgeInsets.all(40),
              child: Center(child: CircularProgressIndicator()),
            )
          else if (_error != null)
            _EditorialErrorState(message: _error!, onRetry: _load)
          else if (_items.isEmpty)
            const _EditorialEmptyState(
              title: 'Belum ada notifikasi',
              message:
                  'Pembaruan materi dan evaluasi baru akan muncul di sini.',
            )
          else
            Container(
              decoration: BoxDecoration(
                color: AksesKelasColors.surfaceOf(context),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AksesKelasColors.lineOf(context)),
              ),
              child: Column(
                children: [
                  for (var i = 0; i < _items.length; i++) ...[
                    ListTile(
                      contentPadding: const EdgeInsets.symmetric(
                        horizontal: 14,
                        vertical: 8,
                      ),
                      tileColor: _items[i]['is_read'] == true
                          ? null
                          : AksesKelasColors.brandSoftOf(context),
                      title: Text(
                        _items[i]['title']?.toString() ?? 'Notifikasi',
                        style: TextStyle(
                          fontWeight: _items[i]['is_read'] == true
                              ? FontWeight.w500
                              : FontWeight.w700,
                          color: AksesKelasColors.navyOf(context),
                        ),
                      ),
                      subtitle: Text(
                        '${_items[i]['category'] == 'emergency'
                            ? 'Pemberitahuan darurat'
                            : _items[i]['category'] == 'evaluation'
                            ? 'Evaluasi'
                            : 'Materi'} · ${_items[i]['message']?.toString() ?? ''}',
                        style: TextStyle(
                          fontSize: 12.5,
                          color: AksesKelasColors.mutedOf(context),
                        ),
                      ),
                      onTap: () {
                        final key = _items[i]['key']?.toString();
                        if (key != null && _items[i]['is_read'] != true) {
                          unawaited(_markRead([key]));
                        }
                        if (_items[i]['category'] == 'emergency') return;
                        if (_items[i]['category'] == 'evaluation') {
                          widget.onOpenEvaluations();
                        } else if (_items[i]['target_id'] != null) {
                          widget.onOpenMaterial({
                            'id': _items[i]['target_id'],
                          }, null);
                        }
                      },
                    ),
                    if (i < _items.length - 1) const Divider(height: 1),
                  ],
                ],
              ),
            ),
        ],
      ),
    ),
    bottomNavigationBar: widget.bottomBar,
  );
}

class StudentProfilePage extends StatefulWidget {
  const StudentProfilePage({
    required this.token,
    required this.endpoint,
    required this.bottomBar,
    this.onLogout,
    this.onSessionInvalid,
    this.client,
    super.key,
  });

  final String token;
  final Uri endpoint;
  final Widget bottomBar;
  final Future<void> Function()? onLogout;
  final Future<void> Function()? onSessionInvalid;
  final http.Client? client;

  @override
  State<StudentProfilePage> createState() => _StudentProfilePageState();
}

class _StudentProfilePageState extends State<StudentProfilePage> {
  late final http.Client _client = widget.client ?? http.Client();
  final _nameController = TextEditingController();
  final _currentPasswordController = TextEditingController();
  final _newPasswordController = TextEditingController();
  final _confirmPasswordController = TextEditingController();
  Map<String, dynamic>? _profile;
  String? _message;
  bool _isError = false;
  bool _loading = true;
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _nameController.dispose();
    _currentPasswordController.dispose();
    _newPasswordController.dispose();
    _confirmPasswordController.dispose();
    if (widget.client == null) _client.close();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _message = null;
    });
    try {
      final res = await _client
          .get(
            widget.endpoint,
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer ${widget.token}',
            },
          )
          .timeout(const Duration(seconds: 15));
      if (res.statusCode == 401 || res.statusCode == 403) {
        if (widget.onSessionInvalid != null) await widget.onSessionInvalid!();
        return;
      }
      if (res.statusCode != 200) throw Exception('Profil belum dapat dimuat.');
      final body = jsonDecode(res.body) as Map<String, dynamic>;
      final data = body['data'] as Map<String, dynamic>? ?? {};
      if (!mounted) return;
      setState(() {
        _profile = data;
        _nameController.text = data['name']?.toString() ?? '';
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _message = 'Profil belum dapat dimuat.';
        _isError = true;
        _loading = false;
      });
    }
  }

  Future<void> _save() async {
    if (_saving) return;
    setState(() {
      _saving = true;
      _message = null;
      _isError = false;
    });
    try {
      final payload = <String, dynamic>{
        'name': _nameController.text.trim(),
        if (_newPasswordController.text.isNotEmpty) ...{
          'current_password': _currentPasswordController.text,
          'new_password': _newPasswordController.text,
          'new_password_confirmation': _confirmPasswordController.text,
        },
      };
      final res = await _client
          .patch(
            widget.endpoint,
            headers: {
              'Accept': 'application/json',
              'Content-Type': 'application/json',
              'Authorization': 'Bearer ${widget.token}',
            },
            body: jsonEncode(payload),
          )
          .timeout(const Duration(seconds: 15));
      final body = jsonDecode(res.body) as Map<String, dynamic>;
      if (res.statusCode != 200) {
        throw Exception(
          body['message']?.toString() ?? 'Gagal menyimpan profil.',
        );
      }
      _currentPasswordController.clear();
      _newPasswordController.clear();
      _confirmPasswordController.clear();
      if (!mounted) return;
      setState(() {
        _message = body['message']?.toString() ?? 'Profil berhasil diperbarui.';
        _isError = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _message = e.toString().replaceFirst('Exception: ', '');
        _isError = true;
      });
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    backgroundColor: AksesKelasColors.paperOf(context),
    appBar: AppBar(title: const Text('Profil Saya')),
    body: _loading
        ? const Center(child: CircularProgressIndicator())
        : ListView(
            padding: const EdgeInsets.fromLTRB(16, 18, 16, 28),
            children: [
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: AksesKelasColors.surfaceOf(context),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: AksesKelasColors.lineOf(context)),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'AKUN SISWA',
                      style: TextStyle(
                        fontSize: 10.5,
                        fontWeight: FontWeight.w700,
                        letterSpacing: 1,
                        color: AksesKelasColors.tealDarkOf(context),
                      ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      _profile?['email']?.toString() ?? '-',
                      style: TextStyle(
                        fontWeight: FontWeight.w600,
                        color: AksesKelasColors.navyOf(context),
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      '${_profile?['school_name'] ?? 'Sekolah'} · ${_profile?['class_name'] ?? 'Belum ada kelas'}',
                      style: TextStyle(
                        fontSize: 12.5,
                        color: AksesKelasColors.mutedOf(context),
                      ),
                    ),
                  ],
                ),
              ),
              if (_message != null) ...[
                const SizedBox(height: 14),
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: _isError
                        ? AksesKelasColors.errorSurfaceOf(context)
                        : AksesKelasColors.brandSoftOf(context),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(
                      color: _isError
                          ? AksesKelasColors.errorBorderOf(context)
                          : AksesKelasColors.brandOf(context),
                    ),
                  ),
                  child: Text(
                    _message!,
                    style: TextStyle(
                      fontSize: 13,
                      color: _isError
                          ? AksesKelasColors.errorTextOf(context)
                          : AksesKelasColors.navyOf(context),
                    ),
                  ),
                ),
              ],
              const SizedBox(height: 18),
              TextField(
                controller: _nameController,
                decoration: const InputDecoration(labelText: 'Nama lengkap'),
              ),
              const SizedBox(height: 20),
              Text(
                'UBAH KATA SANDI (OPSIONAL)',
                style: TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.w700,
                  letterSpacing: 1,
                  color: AksesKelasColors.tealDarkOf(context),
                ),
              ),
              const SizedBox(height: 10),
              TextField(
                controller: _currentPasswordController,
                obscureText: true,
                decoration: const InputDecoration(
                  labelText: 'Kata sandi saat ini',
                ),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _newPasswordController,
                obscureText: true,
                decoration: const InputDecoration(labelText: 'Kata sandi baru'),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _confirmPasswordController,
                obscureText: true,
                decoration: const InputDecoration(
                  labelText: 'Konfirmasi kata sandi baru',
                ),
              ),
              const SizedBox(height: 18),
              FilledButton(
                onPressed: _saving ? null : _save,
                child: Text(_saving ? 'Menyimpan...' : 'Simpan profil'),
              ),
              if (widget.onLogout != null) ...[
                const SizedBox(height: 12),
                OutlinedButton.icon(
                  onPressed: widget.onLogout,
                  icon: const AppIcon(name: AppIconName.logout, size: 18),
                  label: const Text('Keluar dari akun'),
                ),
              ],
            ],
          ),
    bottomNavigationBar: widget.bottomBar,
  );
}

class _EditorialEmptyState extends StatelessWidget {
  const _EditorialEmptyState({required this.title, required this.message});
  final String title;
  final String message;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.all(20),
    decoration: BoxDecoration(
      color: AksesKelasColors.surfaceOf(context),
      borderRadius: BorderRadius.circular(12),
      border: Border.all(color: AksesKelasColors.lineOf(context)),
    ),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          title,
          style: TextStyle(
            fontWeight: FontWeight.w700,
            color: AksesKelasColors.navyOf(context),
          ),
        ),
        const SizedBox(height: 6),
        Text(
          message,
          style: TextStyle(
            fontSize: 13,
            color: AksesKelasColors.mutedOf(context),
          ),
        ),
      ],
    ),
  );
}

class _EditorialErrorState extends StatelessWidget {
  const _EditorialErrorState({required this.message, required this.onRetry});
  final String message;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.all(20),
    decoration: BoxDecoration(
      color: AksesKelasColors.errorSurfaceOf(context),
      borderRadius: BorderRadius.circular(12),
      border: Border.all(color: AksesKelasColors.errorBorderOf(context)),
    ),
    child: Column(
      children: [
        Text(
          message,
          textAlign: TextAlign.center,
          style: TextStyle(color: AksesKelasColors.errorTextOf(context)),
        ),
        const SizedBox(height: 12),
        FilledButton(onPressed: onRetry, child: const Text('Coba lagi')),
      ],
    ),
  );
}
