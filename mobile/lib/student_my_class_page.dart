import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:material_ui/material_ui.dart';
import 'package:http/http.dart' as http;

import 'app_icon.dart';
import 'app_theme.dart';
import 'editorial_canvas.dart';
import 'student_api_cache.dart';
import 'student_navigation_bar.dart';

class StudentMyClassPage extends StatefulWidget {
  const StudentMyClassPage({
    super.key,
    required this.token,
    required this.endpoint,
    required this.illustration,
    this.onSessionInvalid,
    this.onLogout,
    this.onHome,
    this.onMaterials,
    this.onOpenSubject,
    this.onProgress,
    this.onAccessibility,
    this.onEvaluations,
    this.bottomBar,
    this.client,
  });

  final String token;
  final Uri endpoint;
  final Uri illustration;
  final Future<void> Function()? onSessionInvalid;
  final Future<void> Function()? onLogout;
  final VoidCallback? onHome;
  final VoidCallback? onMaterials;
  final void Function(Map<String, dynamic> subject)? onOpenSubject;
  final VoidCallback? onProgress;
  final VoidCallback? onAccessibility;
  final VoidCallback? onEvaluations;
  final Widget? bottomBar;
  final http.Client? client;

  @override
  State<StudentMyClassPage> createState() => _StudentMyClassPageState();
}

class _StudentMyClassPageState extends State<StudentMyClassPage> {
  Map<String, dynamic>? classInfo;
  Map<String, dynamic> summary = const {};
  String? error;
  bool loading = true;

  @override
  void initState() {
    super.initState();
    loadClass();
  }

  Future<void> loadClass() async {
    final cached = StudentApiCache.get(widget.token, widget.endpoint);
    if (cached != null) {
      setState(() {
        classInfo = cached['class'] as Map<String, dynamic>?;
        summary = cached['learning_summary'] as Map<String, dynamic>? ?? {};
        loading = false;
        error = null;
      });
    } else {
      setState(() {
        loading = true;
        error = null;
      });
    }
    final client = widget.client ?? http.Client();
    try {
      final response = await client
          .get(
            widget.endpoint,
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer ${widget.token}',
            },
          )
          .timeout(const Duration(seconds: 15));
      if (response.statusCode == 200) {
        final body = jsonDecode(response.body) as Map<String, dynamic>;
        final data = body['data'] as Map<String, dynamic>?;
        if (data == null) {
          throw const FormatException('Respons kelas tidak valid.');
        }
        StudentApiCache.set(widget.token, widget.endpoint, data);
        if (!mounted) return;
        setState(() {
          classInfo = data['class'] as Map<String, dynamic>?;
          summary = data['learning_summary'] as Map<String, dynamic>? ?? {};
          loading = false;
          error = null;
        });
      } else {
        if ((response.statusCode == 401 || response.statusCode == 403) &&
            widget.onSessionInvalid != null) {
          await widget.onSessionInvalid!();
          return;
        }
        final message = switch (response.statusCode) {
          401 => 'Sesi Anda sudah berakhir. Silakan masuk kembali.',
          403 => 'Akun ini tidak memiliki akses siswa atau sedang tidak aktif.',
          409 =>
            'Konfigurasi kelas belum konsisten. Hubungi administrator sekolah.',
          >= 500 =>
            'Server mengalami kendala (HTTP ${response.statusCode}). Coba beberapa saat lagi.',
          _ =>
            'Informasi kelas belum dapat dimuat (HTTP ${response.statusCode}). Coba beberapa saat lagi.',
        };
        if (mounted) {
          setState(() {
            error = message;
            loading = false;
          });
        }
      }
    } on TimeoutException {
      if (mounted) {
        setState(() {
          error = 'Koneksi ke server terlalu lama. Coba lagi.';
          loading = false;
        });
      }
    } on FormatException {
      if (mounted) {
        setState(() {
          error = 'Respons informasi kelas tidak dapat dibaca.';
          loading = false;
        });
      }
    } on SocketException {
      if (mounted) {
        setState(() {
          error = 'Tidak dapat menjangkau server. Periksa koneksi internet.';
          loading = false;
        });
      }
    } on http.ClientException {
      if (mounted) {
        setState(() {
          error = 'Koneksi HTTP gagal. Periksa koneksi internet.';
          loading = false;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          error = 'Tidak dapat terhubung ke server. Periksa koneksi internet.';
          loading = false;
        });
      }
    } finally {
      if (widget.client == null) client.close();
    }
  }

  String available(dynamic value) =>
      value == null ? 'Belum tersedia' : '$value';

  @override
  Widget build(BuildContext context) => Scaffold(
    backgroundColor: AksesKelasColors.paperOf(context),
    appBar: AppBar(
      leading: IconButton(
        tooltip: 'Kembali',
        onPressed: () => Navigator.maybePop(context),
        icon: AppIcon(
          name: AppIconName.arrowLeft,
          color: AksesKelasColors.navyOf(context),
        ),
      ),
      title: Text(
        'Kelas Saya',
        style: TextStyle(
          color: AksesKelasColors.navyOf(context),
          fontWeight: FontWeight.w700,
          letterSpacing: -0.3,
          fontSize: 18,
        ),
      ),
      actions: [
        IconButton(
          onPressed: null,
          tooltip: 'Notifikasi belum tersedia',
          icon: AppIcon(
            name: AppIconName.notifications,
            color: AksesKelasColors.brandOf(context),
          ),
        ),
        const SizedBox(width: 6),
      ],
      backgroundColor: AksesKelasColors.surfaceOf(context),
      surfaceTintColor: Colors.transparent,
      elevation: 0,
    ),
    body: EditorialAnimatedCanvas(
      child: RefreshIndicator(
        onRefresh: loadClass,
        child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
        children: [
          if (loading)
            const SizedBox(
              height: 360,
              child: Center(child: CircularProgressIndicator()),
            )
          else if (error != null)
            _ClassErrorCard(message: error!, onRetry: loadClass)
          else if (classInfo == null)
            const _NoClassState()
          else ...[
            _ClassIllustration(uri: widget.illustration),
            const SizedBox(height: 0),
            _ClassIdentityCard(classInfo: classInfo!),
            const SizedBox(height: 20),
            const _ClassSectionTitle(title: 'Ringkasan Kelas'),
            const SizedBox(height: 10),
            Row(
              children: [
                Expanded(
                  child: _ClassMetricCard(
                    icon: AppIconName.book,
                    label: 'Mata Pelajaran',
                    value:
                        '${classInfo!['subjects_total'] ?? (classInfo!['subjects'] as List? ?? []).length}',
                    color: AksesKelasColors.brandOf(context),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _ClassMetricCard(
                    icon: AppIconName.assignments,
                    label: 'Tugas Aktif',
                    value: available(summary['active_tasks']),
                    color: AksesKelasColors.navyOf(context),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _ClassMetricCard(
                    icon: AppIconName.progress,
                    label: 'Progres',
                    value: summary['progress_percent'] == null
                        ? 'Belum tersedia'
                        : '${summary['progress_percent']}%',
                    color: AksesKelasColors.tealDarkOf(context),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 20),
            const _ClassSectionTitle(title: 'Informasi Kelas'),
            const SizedBox(height: 9),
            _ClassInformationCard(classInfo: classInfo!),
            const SizedBox(height: 20),
            _ClassSectionTitle(
              title: 'Mata Pelajaran di Kelas',
              trailing:
                  '${(classInfo!['subjects'] as List? ?? []).length} mata pelajaran',
            ),
            const SizedBox(height: 9),
            EditorialFadeSlide(
              delayMs: 80,
              child: _SubjectList(
                classInfo: classInfo!,
                onOpenMaterials: widget.onMaterials,
                onOpenSubject: widget.onOpenSubject,
              ),
            ),
            const SizedBox(height: 20),
            const _ClassSectionTitle(title: 'Progres Pembelajaran'),
            const SizedBox(height: 9),
            _ClassProgressCard(
              progressPercent: summary['progress_percent'],
              onOpenProgress: widget.onProgress,
            ),
          ],
        ],
      ),
      ),
    ),
    bottomNavigationBar:
        widget.bottomBar ??
        StudentNavigationBar(
          selectedSection: StudentNavigationSection.classRoom,
          onHome: widget.onHome ?? () => Navigator.maybePop(context),
          onClass: () {},
          onMaterials: widget.onMaterials ?? () {},
          onProgress: widget.onProgress,
          onAccessibility: widget.onAccessibility,
          onEvaluations: widget.onEvaluations,
          onLogout: widget.onLogout,
        ),
  );
}

class _ClassIllustration extends StatelessWidget {
  const _ClassIllustration({required this.uri});
  final Uri uri;

  @override
  Widget build(BuildContext context) => ClipRRect(
    borderRadius: const BorderRadius.vertical(top: Radius.circular(18)),
    child: SizedBox(
      height: 174,
      child: Image.network(
        uri.toString(),
        fit: BoxFit.cover,
        alignment: const Alignment(.05, .42),
        errorBuilder: (_, _, _) => const ColoredBox(
          color: Color(0xff0875e8),
          child: Center(
            child: AppIcon(
              name: AppIconName.school,
              color: Colors.white,
              size: 58,
            ),
          ),
        ),
      ),
    ),
  );
}

class _ClassIdentityCard extends StatelessWidget {
  const _ClassIdentityCard({required this.classInfo});
  final Map<String, dynamic> classInfo;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.all(14),
    decoration: BoxDecoration(
      color: AksesKelasColors.surfaceOf(context),
      borderRadius: BorderRadius.circular(16),
      border: Border.all(color: AksesKelasColors.lineOf(context)),
      boxShadow: AksesKelasColors.isDark(context)
          ? null
          : const [
              BoxShadow(
                color: Color(0x140b3472),
                blurRadius: 10,
                offset: Offset(0, 4),
              ),
            ],
    ),
    child: Row(
      children: [
        Container(
          width: 48,
          height: 48,
          decoration: BoxDecoration(
            color: AksesKelasColors.brandSoftOf(context),
            borderRadius: BorderRadius.circular(12),
          ),
          child: AppIcon(
            name: AppIconName.classGroup,
            color: AksesKelasColors.brandOf(context),
            size: 27,
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                '${classInfo['name'] ?? 'Kelas'}',
                style: TextStyle(
                  fontSize: 19,
                  fontWeight: FontWeight.w800,
                  color: AksesKelasColors.navyOf(context),
                ),
              ),
              const SizedBox(height: 3),
              Text(
                'Tahun Ajaran ${classInfo['academic_year'] ?? 'Belum tersedia'}',
                style: TextStyle(
                  fontSize: 12,
                  color: AksesKelasColors.mutedOf(context),
                ),
              ),
            ],
          ),
        ),
        const _ClassActivePill(),
      ],
    ),
  );
}

class _ClassActivePill extends StatelessWidget {
  const _ClassActivePill();
  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
    decoration: BoxDecoration(
      color: AksesKelasColors.successSoftOf(context),
      borderRadius: BorderRadius.circular(20),
    ),
    child: Text(
      'Aktif',
      style: TextStyle(
        color: AksesKelasColors.successOf(context),
        fontSize: 11,
        fontWeight: FontWeight.w800,
      ),
    ),
  );
}

class _ClassSectionTitle extends StatelessWidget {
  const _ClassSectionTitle({required this.title, this.trailing});
  final String title;
  final String? trailing;
  @override
  Widget build(BuildContext context) => Row(
    children: [
      Expanded(
        child: Text(
          title,
          style: TextStyle(
            fontSize: 16,
            fontWeight: FontWeight.w800,
            color: AksesKelasColors.navyOf(context),
          ),
        ),
      ),
      if (trailing != null)
        Text(
          trailing!,
          style: TextStyle(
            fontSize: 11,
            color: Theme.of(context).colorScheme.onSurface,
          ),
        ),
    ],
  );
}

class _ClassMetricCard extends StatelessWidget {
  const _ClassMetricCard({
    required this.icon,
    required this.label,
    required this.value,
    required this.color,
  });
  final AppIconName icon;
  final String label;
  final String value;
  final Color color;
  @override
  Widget build(BuildContext context) => Container(
    constraints: const BoxConstraints(minHeight: 102),
    padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 10),
    decoration: BoxDecoration(
      color: AksesKelasColors.surfaceOf(context),
      borderRadius: BorderRadius.circular(14),
      border: Border.all(color: AksesKelasColors.lineOf(context)),
      boxShadow: AksesKelasColors.isDark(context)
          ? null
          : const [
              BoxShadow(
                color: Color(0x0d153e78),
                blurRadius: 7,
                offset: Offset(0, 3),
              ),
            ],
    ),
    child: Column(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        AppIcon(name: icon, color: color, size: 24),
        const SizedBox(height: 6),
        Text(
          value,
          textAlign: TextAlign.center,
          maxLines: 2,
          overflow: TextOverflow.ellipsis,
          style: TextStyle(
            color: AksesKelasColors.navyOf(context),
            fontSize: 12,
            fontWeight: FontWeight.w800,
          ),
        ),
        const SizedBox(height: 3),
        Text(
          label,
          textAlign: TextAlign.center,
          maxLines: 2,
          style: TextStyle(
            color: AksesKelasColors.mutedOf(context),
            fontSize: 9,
          ),
        ),
      ],
    ),
  );
}

class _ClassInformationCard extends StatelessWidget {
  const _ClassInformationCard({required this.classInfo});
  final Map<String, dynamic> classInfo;
  @override
  Widget build(BuildContext context) {
    final school = classInfo['school'] as Map<String, dynamic>? ?? {};
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14),
      decoration: BoxDecoration(
        color: AksesKelasColors.surfaceOf(context),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AksesKelasColors.lineOf(context)),
      ),
      child: Column(
        children: [
          _ClassInfoLine(
            icon: AppIconName.classGroup,
            label: 'Kelas',
            value: '${classInfo['name'] ?? 'Belum tersedia'}',
          ),
          _ClassInfoLine(
            icon: AppIconName.calendar,
            label: 'Tahun Ajaran',
            value: '${classInfo['academic_year'] ?? 'Belum tersedia'}',
          ),
          _ClassInfoLine(
            icon: AppIconName.graduationCap,
            label: 'Wali Kelas',
            value: '${classInfo['homeroom_teacher'] ?? 'Belum tersedia'}',
          ),
          _ClassInfoLine(
            icon: AppIconName.users,
            label: 'Jumlah Siswa',
            value: '${classInfo['student_count'] ?? 'Belum tersedia'} siswa',
          ),
          _ClassInfoLine(
            icon: AppIconName.school,
            label: 'Sekolah',
            value: '${school['name'] ?? 'Belum tersedia'}',
            last: true,
          ),
        ],
      ),
    );
  }
}

class _ClassInfoLine extends StatelessWidget {
  const _ClassInfoLine({
    required this.icon,
    required this.label,
    required this.value,
    this.last = false,
  });
  final AppIconName icon;
  final String label;
  final String value;
  final bool last;
  @override
  Widget build(BuildContext context) => Container(
    constraints: const BoxConstraints(minHeight: 47),
    decoration: BoxDecoration(
      border: last
          ? null
          : Border(bottom: BorderSide(color: AksesKelasColors.lineOf(context))),
    ),
    child: Row(
      children: [
        AppIcon(name: icon, color: AksesKelasColors.brandOf(context), size: 18),
        const SizedBox(width: 8),
        Expanded(
          child: Text(
            label,
            style: TextStyle(color: AksesKelasColors.mutedOf(context), fontSize: 12),
          ),
        ),
        Flexible(
          child: Text(
            value,
            textAlign: TextAlign.end,
            style: TextStyle(
              color: AksesKelasColors.navyOf(context),
              fontSize: 12,
              fontWeight: FontWeight.w700,
            ),
          ),
        ),
      ],
    ),
  );
}

class _SubjectList extends StatelessWidget {
  const _SubjectList({
    required this.classInfo,
    this.onOpenMaterials,
    this.onOpenSubject,
  });
  final Map<String, dynamic> classInfo;
  final VoidCallback? onOpenMaterials;
  final void Function(Map<String, dynamic> subject)? onOpenSubject;

  @override
  Widget build(BuildContext context) {
    final subjects = (classInfo['subjects'] as List? ?? [])
        .whereType<Map<String, dynamic>>()
        .toList();
    if (subjects.isEmpty) {
      return Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: AksesKelasColors.surfaceOf(context),
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: AksesKelasColors.lineOf(context)),
        ),
        child: Row(
          children: [
            Container(
              width: 64,
              height: 52,
              padding: const EdgeInsets.all(6),
              decoration: BoxDecoration(
                color: AksesKelasColors.paperOf(context),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: AksesKelasColors.lineOf(context)),
              ),
              child: Image.asset(
                'assets/images/subjects/subject-general.png',
                fit: BoxFit.contain,
                errorBuilder: (context, error, stackTrace) =>
                    const SizedBox.shrink(),
              ),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Text(
                'Mata pelajaran belum ditetapkan untuk kelas ini.',
                style: TextStyle(
                  color: AksesKelasColors.mutedOf(context),
                  fontSize: 12.5,
                  height: 1.45,
                ),
              ),
            ),
          ],
        ),
      );
    }

    return LayoutBuilder(
      builder: (context, constraints) {
        final useTwoColumns = constraints.maxWidth >= 320;
        if (!useTwoColumns) {
          return Column(
            children: [
              for (var i = 0; i < subjects.length; i++) ...[
                _SubjectCard(
                  indexLabel: (i + 1).toString().padLeft(2, '0'),
                  subject: subjects[i],
                  onTap: onOpenSubject != null
                      ? () => onOpenSubject!(subjects[i])
                      : onOpenMaterials,
                ),
                if (i < subjects.length - 1) const SizedBox(height: 12),
              ],
            ],
          );
        }

        final rows = <Widget>[];
        for (var i = 0; i < subjects.length; i += 2) {
          final hasSecond = i + 1 < subjects.length;
          rows.add(
            IntrinsicHeight(
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Expanded(
                    child: _SubjectCard(
                      indexLabel: (i + 1).toString().padLeft(2, '0'),
                      subject: subjects[i],
                      onTap: onOpenSubject != null
                          ? () => onOpenSubject!(subjects[i])
                          : onOpenMaterials,
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: hasSecond
                        ? _SubjectCard(
                            indexLabel: (i + 2).toString().padLeft(2, '0'),
                            subject: subjects[i + 1],
                            onTap: onOpenSubject != null
                                ? () => onOpenSubject!(subjects[i + 1])
                                : onOpenMaterials,
                          )
                        : const SizedBox.shrink(),
                  ),
                ],
              ),
            ),
          );
          if (i + 2 < subjects.length) {
            rows.add(const SizedBox(height: 12));
          }
        }
        return Column(children: rows);
      },
    );
  }
}

class _SubjectArtwork {
  const _SubjectArtwork({required this.assetPath, required this.fullBleed});

  final String assetPath;
  final bool fullBleed;
}

class _SubjectCard extends StatelessWidget {
  const _SubjectCard({
    required this.indexLabel,
    required this.subject,
    this.onTap,
  });

  final String indexLabel;
  final Map<String, dynamic> subject;
  final VoidCallback? onTap;

  _SubjectArtwork _resolveArtwork() {
    final words = '${subject['code'] ?? ''} ${subject['name'] ?? ''}'
        .toLowerCase();
    if (words.contains('informatika') ||
        words.contains('koding') ||
        words.contains('komputer') ||
        words.contains('tik') ||
        words.contains('artifisial')) {
      return const _SubjectArtwork(
        assetPath: 'assets/images/subjects/subject-digital.png',
        fullBleed: false,
      );
    }
    if (words.contains('mat')) {
      return const _SubjectArtwork(
        assetPath: 'assets/images/subjects/subject-math-tech.jpg',
        fullBleed: true,
      );
    }
    if (words.contains('ipa') ||
        words.contains('sains') ||
        words.contains('fisika') ||
        words.contains('kimia') ||
        words.contains('biologi')) {
      return const _SubjectArtwork(
        assetPath: 'assets/images/subjects/subject-science.jpg',
        fullBleed: true,
      );
    }
    if (words.contains('seni') ||
        words.contains('prakarya') ||
        words.contains('sbdp')) {
      return const _SubjectArtwork(
        assetPath: 'assets/images/subjects/subject-arts.jpg',
        fullBleed: true,
      );
    }
    if (words.contains('bahasa') ||
        words.contains('inggris') ||
        words.contains('indonesia') ||
        words.contains('sastra')) {
      return const _SubjectArtwork(
        assetPath: 'assets/images/subjects/subject-language.png',
        fullBleed: false,
      );
    }
    if (words.contains('pjok') ||
        words.contains('olahraga') ||
        words.contains('jasmani')) {
      return const _SubjectArtwork(
        assetPath: 'assets/images/subjects/subject-sports.png',
        fullBleed: false,
      );
    }
    if (words.contains('ips') ||
        words.contains('sosial') ||
        words.contains('pancasila') ||
        words.contains('ppkn') ||
        words.contains('sejarah')) {
      return const _SubjectArtwork(
        assetPath: 'assets/images/subjects/subject-social.png',
        fullBleed: false,
      );
    }
    return const _SubjectArtwork(
      assetPath: 'assets/images/subjects/subject-general.png',
      fullBleed: false,
    );
  }

  @override
  Widget build(BuildContext context) {
    final artwork = _resolveArtwork();
    final isDark = AksesKelasColors.isDark(context);
    final surface = AksesKelasColors.surfaceOf(context);
    final line = AksesKelasColors.lineOf(context);
    final navy = AksesKelasColors.navyOf(context);
    final tealDark = AksesKelasColors.tealDarkOf(context);
    final code = ((subject['code'] as String?) ?? '').trim();
    final name = '${subject['name'] ?? 'Mata Pelajaran'}';

    return Container(
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(
        color: surface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: line),
        boxShadow: isDark
            ? const []
            : [
                BoxShadow(
                  color: AksesKelasColors.navy.withValues(alpha: 0.05),
                  blurRadius: 16,
                  offset: const Offset(0, 6),
                ),
              ],
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: onTap,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              AspectRatio(
                aspectRatio: 4 / 3,
                child: Stack(
                  fit: StackFit.expand,
                  children: [
                    ColoredBox(
                      color: isDark
                          ? const Color(0xff14223b)
                          : const Color(0xffeef5fe),
                      child: artwork.fullBleed
                          ? Image.asset(
                              artwork.assetPath,
                              fit: BoxFit.cover,
                              errorBuilder: (context, error, stackTrace) =>
                                  const SizedBox.shrink(),
                            )
                          : Padding(
                              padding: const EdgeInsets.all(12),
                              child: Image.asset(
                                artwork.assetPath,
                                fit: BoxFit.contain,
                                errorBuilder: (context, error, stackTrace) =>
                                    const SizedBox.shrink(),
                              ),
                            ),
                    ),
                    Positioned(
                      top: 8,
                      left: 8,
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 7,
                          vertical: 3,
                        ),
                        decoration: BoxDecoration(
                          color: surface.withValues(alpha: isDark ? 0.88 : 0.92),
                          borderRadius: BorderRadius.circular(6),
                          border: Border.all(color: line),
                        ),
                        child: Text(
                          indexLabel,
                          style: TextStyle(
                            fontSize: 10,
                            fontWeight: FontWeight.w700,
                            color: tealDark,
                            fontFeatures: const [FontFeature.tabularFigures()],
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              Divider(height: 1, thickness: 1, color: line),
              Expanded(
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(12, 10, 12, 12),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          if (code.isNotEmpty) ...[
                            Text(
                              code.toUpperCase(),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(
                                fontSize: 10,
                                fontWeight: FontWeight.w700,
                                letterSpacing: 0.9,
                                color: tealDark,
                                fontFeatures: const [
                                  FontFeature.tabularFigures(),
                                ],
                              ),
                            ),
                            const SizedBox(height: 3),
                          ],
                          Text(
                            name,
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              color: navy,
                              fontSize: 13.5,
                              height: 1.25,
                              fontWeight: FontWeight.w700,
                              letterSpacing: -0.2,
                            ),
                          ),
                        ],
                      ),
                      if (onTap != null) ...[
                        const SizedBox(height: 8),
                        Text(
                          'Buka materi →',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w600,
                            color: AksesKelasColors.brandOf(context),
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _ClassProgressCard extends StatelessWidget {
  const _ClassProgressCard({this.progressPercent, this.onOpenProgress});

  final dynamic progressPercent;
  final VoidCallback? onOpenProgress;

  @override
  Widget build(BuildContext context) {
    final pct = int.tryParse('${progressPercent ?? ''}');
    final hasPct = pct != null;
    final clamped = (pct ?? 0).clamp(0, 100);
    return InkWell(
      borderRadius: BorderRadius.circular(14),
      onTap: onOpenProgress,
      child: Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: AksesKelasColors.surfaceOf(context),
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: AksesKelasColors.lineOf(context)),
        ),
        child: Row(
          children: [
            SizedBox(
              width: 72,
              height: 72,
              child: Stack(
                alignment: Alignment.center,
                children: [
                  CircularProgressIndicator(
                    value: hasPct ? clamped / 100 : 0,
                    strokeWidth: 7,
                    color: AksesKelasColors.brandOf(context),
                    backgroundColor: AksesKelasColors.lineOf(context),
                  ),
                  Text(
                    hasPct ? '$clamped%' : '—',
                    style: TextStyle(
                      color: AksesKelasColors.navyOf(context),
                      fontWeight: FontWeight.w800,
                      fontSize: 15,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 15),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    hasPct
                        ? 'Capaian belajar kelas saat ini $clamped%.'
                        : 'Pantau ringkasan progres materi dan evaluasi kelas.',
                    style: TextStyle(
                      color: AksesKelasColors.inkOf(context),
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      height: 1.45,
                    ),
                  ),
                  if (onOpenProgress != null) ...[
                    const SizedBox(height: 6),
                    Text(
                      'Lihat detail progres →',
                      style: TextStyle(
                        color: AksesKelasColors.brandOf(context),
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _NoClassState extends StatelessWidget {
  const _NoClassState();
  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.fromLTRB(12, 38, 12, 48),
    child: Column(
      children: [
        Container(
          width: 210,
          height: 176,
          decoration: BoxDecoration(
            color: AksesKelasColors.brandSoftOf(context),
            borderRadius: BorderRadius.circular(28),
          ),
          child: AppIcon(
            name: AppIconName.check,
            color: AksesKelasColors.brandOf(context),
            size: 100,
          ),
        ),
        const SizedBox(height: 22),
        Text(
          'Belum Ada Kelas',
          textAlign: TextAlign.center,
          style: TextStyle(
            color: AksesKelasColors.navyOf(context),
            fontSize: 21,
            fontWeight: FontWeight.w800,
          ),
        ),
        const SizedBox(height: 9),
        Text(
          'Anda belum terdaftar pada kelas. Silakan hubungi sekolah atau wali kelas Anda.',
          textAlign: TextAlign.center,
          style: TextStyle(
            color: AksesKelasColors.mutedOf(context),
            fontSize: 13,
            height: 1.5,
          ),
        ),
      ],
    ),
  );
}

class _ClassErrorCard extends StatelessWidget {
  const _ClassErrorCard({required this.message, required this.onRetry});
  final String message;
  final VoidCallback onRetry;
  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.all(22),
    decoration: BoxDecoration(
      color: AksesKelasColors.errorSurfaceOf(context),
      borderRadius: BorderRadius.circular(16),
      border: Border.all(color: AksesKelasColors.errorBorderOf(context)),
    ),
    child: Column(
      children: [
        AppIcon(
          name: AppIconName.cloudOff,
          color: AksesKelasColors.errorTextOf(context),
          size: 42,
        ),
        const SizedBox(height: 10),
        Text(
          'Informasi kelas belum dapat dimuat',
          textAlign: TextAlign.center,
          style: TextStyle(
            fontWeight: FontWeight.w800,
            color: AksesKelasColors.navyOf(context),
          ),
        ),
        const SizedBox(height: 8),
        Text(
          message,
          textAlign: TextAlign.center,
          style: const TextStyle(
            color: Color(0xff69748c),
            fontSize: 12,
            height: 1.5,
          ),
        ),
        const SizedBox(height: 14),
        FilledButton.icon(
          onPressed: onRetry,
          icon: const AppIcon(name: AppIconName.refresh),
          label: const Text('Coba lagi'),
        ),
      ],
    ),
  );
}
