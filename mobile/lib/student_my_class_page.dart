import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:material_ui/material_ui.dart';
import 'package:http/http.dart' as http;

import 'app_icon.dart';
import 'app_theme.dart';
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
    this.onAccessibility,
    this.onEvaluations,
    this.client,
  });

  final String token;
  final Uri endpoint;
  final Uri illustration;
  final Future<void> Function()? onSessionInvalid;
  final Future<void> Function()? onLogout;
  final VoidCallback? onHome;
  final VoidCallback? onMaterials;
  final VoidCallback? onAccessibility;
  final VoidCallback? onEvaluations;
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
    setState(() {
      loading = true;
      error = null;
    });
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
        if (!mounted) return;
        setState(() {
          classInfo = data['class'] as Map<String, dynamic>?;
          summary = data['learning_summary'] as Map<String, dynamic>? ?? {};
          loading = false;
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
    body: RefreshIndicator(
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
            _SubjectList(classInfo: classInfo!),
            const SizedBox(height: 20),
            const _ClassSectionTitle(title: 'Progres Pembelajaran'),
            const SizedBox(height: 9),
            const _ClassProgressCard(),
          ],
        ],
      ),
    ),
    bottomNavigationBar: StudentNavigationBar(
      selectedSection: StudentNavigationSection.classRoom,
      onHome: widget.onHome ?? () => Navigator.maybePop(context),
      onClass: () {},
      onMaterials: widget.onMaterials ?? () {},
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
  const _SubjectList({required this.classInfo});
  final Map<String, dynamic> classInfo;
  @override
  Widget build(BuildContext context) {
    final subjects = classInfo['subjects'] as List? ?? [];
    if (subjects.isEmpty) {
      return Container(
        padding: const EdgeInsets.all(17),
        decoration: BoxDecoration(
          color: AksesKelasColors.surfaceOf(context),
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: AksesKelasColors.lineOf(context)),
        ),
        child: Row(
          children: [
            AppIcon(
              name: AppIconName.book,
              color: AksesKelasColors.brandOf(context),
              size: 26,
            ),
            const SizedBox(width: 11),
            Expanded(
              child: Text(
                'Mata pelajaran belum ditetapkan untuk kelas ini.',
                style: TextStyle(
                  color: AksesKelasColors.mutedOf(context),
                  fontSize: 12,
                  height: 1.45,
                ),
              ),
            ),
          ],
        ),
      );
    }
    return Column(
      children: [
        for (final item in subjects)
          if (item is Map<String, dynamic>) _SubjectCard(subject: item),
      ],
    );
  }
}

class _SubjectCard extends StatelessWidget {
  const _SubjectCard({required this.subject});
  final Map<String, dynamic> subject;
  AppIconName subjectIcon() {
    final words = '${subject['code'] ?? ''} ${subject['name'] ?? ''}'
        .toLowerCase();
    if (words.contains('ipa') || words.contains('sains')) {
      return AppIconName.flask;
    }
    if (words.contains('mat')) {
      return AppIconName.calculator;
    }
    if (words.contains('bahasa') || words.contains('inggris')) {
      return AppIconName.language;
    }
    if (words.contains('pjok') || words.contains('olahraga')) {
      return AppIconName.sports;
    }
    return AppIconName.book;
  }

  @override
  Widget build(BuildContext context) => Container(
    margin: const EdgeInsets.only(bottom: 8),
    padding: const EdgeInsets.all(11),
    decoration: BoxDecoration(
      color: AksesKelasColors.surfaceOf(context),
      borderRadius: BorderRadius.circular(13),
      border: Border.all(color: AksesKelasColors.lineOf(context)),
    ),
    child: Row(
      children: [
        Container(
          width: 38,
          height: 38,
          decoration: BoxDecoration(
            color: AksesKelasColors.brandSoftOf(context),
            borderRadius: BorderRadius.circular(10),
          ),
          child: AppIcon(
            name: subjectIcon(),
            color: AksesKelasColors.brandOf(context),
          ),
        ),
        const SizedBox(width: 11),
        Expanded(
          child: Text(
            '${subject['name'] ?? 'Mata Pelajaran'}',
            style: TextStyle(
              color: AksesKelasColors.navyOf(context),
              fontSize: 13,
              fontWeight: FontWeight.w700,
            ),
          ),
        ),
        AppIcon(
          name: AppIconName.arrowRight,
          color: AksesKelasColors.tealDarkOf(context),
        ),
      ],
    ),
  );
}

class _ClassProgressCard extends StatelessWidget {
  const _ClassProgressCard();
  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.all(16),
    decoration: BoxDecoration(
      color: AksesKelasColors.surfaceOf(context),
      borderRadius: BorderRadius.circular(14),
      border: Border.all(color: AksesKelasColors.lineOf(context)),
    ),
    child: Row(
      children: [
        SizedBox(
          width: 78,
          height: 78,
          child: Stack(
            alignment: Alignment.center,
            children: [
              CircularProgressIndicator(
                value: 1,
                strokeWidth: 8,
                color: AksesKelasColors.lineOf(context),
                backgroundColor: AksesKelasColors.lineOf(context),
              ),
              Text(
                '—',
                style: TextStyle(
                  color: Theme.of(context).colorScheme.onSurface,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ],
          ),
        ),
        const SizedBox(width: 15),
        Expanded(
          child: Text(
            'Data progres pembelajaran belum tersedia.',
            style: TextStyle(
              color: AksesKelasColors.mutedOf(context),
              fontSize: 12,
              height: 1.5,
            ),
          ),
        ),
      ],
    ),
  );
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
