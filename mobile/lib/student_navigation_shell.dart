import 'package:http/http.dart' as http;
import 'package:material_ui/material_ui.dart';

import 'main.dart';
import 'student_accessibility_settings_page.dart';
import 'student_accessibility_state.dart';
import 'student_api_cache.dart';
import 'student_engagement_pages.dart';
import 'student_evaluations_page.dart';
import 'student_material_detail_page.dart';
import 'student_materials_page.dart';
import 'student_my_class_page.dart';
import 'student_navigation_bar.dart';
import 'student_subject_detail_page.dart';

/// Parsed student deep-link target used to land directly on a section or material
/// after authentication and role verification succeed.
class AppDeepLink {
  const AppDeepLink({required this.section, this.materialId});

  final StudentNavigationSection section;
  final int? materialId;

  static AppDeepLink? parse(String? rawRoute) {
    if (rawRoute == null) return null;
    final trimmed = rawRoute.trim();
    if (trimmed.isEmpty || trimmed == '/' || trimmed == '/login') {
      return null;
    }

    final uri = Uri.tryParse(trimmed);
    if (uri == null) return null;

    final segments = uri.pathSegments.where((s) => s.isNotEmpty).toList();
    if (segments.isEmpty) return null;

    final first = segments.first.toLowerCase();
    if (first == 'dashboard') {
      return const AppDeepLink(section: StudentNavigationSection.home);
    }
    if (first == 'kelas-saya') {
      return const AppDeepLink(section: StudentNavigationSection.classRoom);
    }
    if (first == 'materi') {
      if (segments.length >= 2) {
        final parsedId = int.tryParse(segments[1]);
        if (parsedId != null && parsedId > 0) {
          return AppDeepLink(
            section: StudentNavigationSection.materials,
            materialId: parsedId,
          );
        }
      }
      return const AppDeepLink(section: StudentNavigationSection.materials);
    }
    if (first == 'evaluasi') {
      return const AppDeepLink(section: StudentNavigationSection.evaluations);
    }
    if (first == 'progres') {
      return const AppDeepLink(section: StudentNavigationSection.progress);
    }
    if (first == 'bookmark') {
      return const AppDeepLink(section: StudentNavigationSection.bookmarks);
    }
    if (first == 'notifikasi') {
      return const AppDeepLink(section: StudentNavigationSection.notifications);
    }
    if (first == 'profil') {
      return const AppDeepLink(section: StudentNavigationSection.profile);
    }
    if (first == 'siswa' &&
        segments.length >= 2 &&
        segments[1].toLowerCase() == 'pengaturan-aksesibilitas') {
      return const AppDeepLink(section: StudentNavigationSection.accessibility);
    }

    return null;
  }
}

/// Stateful navigation shell for authenticated students.
/// Keeps visited tabs alive in a lazy [IndexedStack] so switching sections
/// preserves scroll/filter state and avoids repeated API requests, while
/// routing Android back presses back to [StudentNavigationSection.home] first.
class StudentShellPage extends StatefulWidget {
  const StudentShellPage({
    super.key,
    required this.token,
    required this.user,
    required this.onLogout,
    this.apiRoot = apiBaseUrl,
    this.onSessionInvalid,
    this.client,
    this.accessibilityState,
    this.initialDeepLink,
  });

  final String token;
  final Map<String, dynamic> user;
  final String apiRoot;
  final Future<void> Function() onLogout;
  final Future<void> Function()? onSessionInvalid;
  final http.Client? client;
  final StudentAccessibilityState? accessibilityState;
  final AppDeepLink? initialDeepLink;

  @override
  State<StudentShellPage> createState() => _StudentShellPageState();
}

class _StudentShellPageState extends State<StudentShellPage> {
  late StudentNavigationSection _selectedSection;
  late final Set<StudentNavigationSection> _visitedSections;

  String get _normalizedApiRoot =>
      widget.apiRoot.replaceFirst(RegExp(r'/+$'), '');

  String get _serverRoot =>
      _normalizedApiRoot.replaceFirst(RegExp(r'/api$'), '');

  @override
  void initState() {
    super.initState();
    _selectedSection =
        widget.initialDeepLink?.section ?? StudentNavigationSection.home;
    _visitedSections = {_selectedSection};

    final deepLinkMaterialId = widget.initialDeepLink?.materialId;
    if (deepLinkMaterialId != null) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (!mounted) return;
        _openMaterial({'id': deepLinkMaterialId}, null);
      });
    }
  }

  Future<void> _handleLogout() async {
    StudentApiCache.clear();
    await widget.onLogout();
  }

  void _selectSection(StudentNavigationSection section) {
    if (_selectedSection == section && _visitedSections.contains(section)) {
      return;
    }
    setState(() {
      _visitedSections.add(section);
      _selectedSection = section;
    });
  }

  Widget _withAccessibility(Widget child) {
    final state = widget.accessibilityState;
    return state == null
        ? child
        : StudentAccessibilityPresentation(state: state, child: child);
  }

  void _popToShellAndSelect(
    BuildContext detailContext,
    StudentNavigationSection section,
  ) {
    Navigator.of(detailContext).popUntil((route) => route.isFirst);
    _selectSection(section);
  }

  void _openEvaluation(int evaluationId) {
    Navigator.of(context).push<void>(
      MaterialPageRoute(
        settings: RouteSettings(name: '/evaluasi/$evaluationId'),
        builder: (detailContext) => _withAccessibility(
          StudentEvaluationsPage(
            token: widget.token,
            endpoint: Uri.parse('$_normalizedApiRoot/student/evaluations'),
            initialEvaluationId: evaluationId,
            onSessionInvalid: widget.onSessionInvalid,
            onLogout: widget.onLogout,
            onHome: () => _popToShellAndSelect(
              detailContext,
              StudentNavigationSection.home,
            ),
            onClass: () => _popToShellAndSelect(
              detailContext,
              StudentNavigationSection.classRoom,
            ),
            onMaterials: () => _popToShellAndSelect(
              detailContext,
              StudentNavigationSection.materials,
            ),
            onProgress: () => _popToShellAndSelect(
              detailContext,
              StudentNavigationSection.progress,
            ),
            onBookmarks: () => _popToShellAndSelect(
              detailContext,
              StudentNavigationSection.bookmarks,
            ),
            onNotifications: () => _popToShellAndSelect(
              detailContext,
              StudentNavigationSection.notifications,
            ),
            onProfile: () => _popToShellAndSelect(
              detailContext,
              StudentNavigationSection.profile,
            ),
            onAccessibility: () => _popToShellAndSelect(
              detailContext,
              StudentNavigationSection.accessibility,
            ),
            client: widget.client,
          ),
        ),
      ),
    );
  }

  void _openSubject(Map<String, dynamic> subject) {
    final subjectId = int.tryParse('${subject['id'] ?? 0}') ?? 0;
    if (subjectId <= 0) {
      _selectSection(StudentNavigationSection.materials);
      return;
    }

    Navigator.of(context).push<void>(
      MaterialPageRoute(
        settings: RouteSettings(name: '/materi/mapel/$subjectId'),
        builder: (detailContext) => _withAccessibility(
          StudentSubjectDetailPage(
            token: widget.token,
            apiRoot: _normalizedApiRoot,
            subjectId: subjectId,
            initialSubjectName: '${subject['name'] ?? ''}',
            initialSubjectCode: '${subject['code'] ?? ''}',
            onOpenMaterial: _openMaterial,
            onOpenEvaluation: _openEvaluation,
            onOpenEvaluations: () => _popToShellAndSelect(
              detailContext,
              StudentNavigationSection.evaluations,
            ),
            onSessionInvalid: widget.onSessionInvalid,
            client: widget.client,
          ),
        ),
      ),
    );
  }

  void _openMaterial(
    Map<String, dynamic> material,
    Map<String, dynamic>? classroom,
  ) {
    final materialId = material['id'];
    if (materialId == null) return;

    Navigator.of(context).push<void>(
      MaterialPageRoute(
        settings: RouteSettings(name: '/materi/$materialId'),
        builder: (detailContext) => _withAccessibility(
          StudentMaterialDetailPage(
            token: widget.token,
            detailEndpoint: Uri.parse(
              '$_normalizedApiRoot/student/materials/$materialId',
            ),
            classroom: classroom,
            onSessionInvalid: widget.onSessionInvalid,
            client: widget.client,
            onHome: () => _popToShellAndSelect(
              detailContext,
              StudentNavigationSection.home,
            ),
            onClass: () => _popToShellAndSelect(
              detailContext,
              StudentNavigationSection.classRoom,
            ),
            onMaterials: () => _popToShellAndSelect(
              detailContext,
              StudentNavigationSection.materials,
            ),
            onProgress: () => _popToShellAndSelect(
              detailContext,
              StudentNavigationSection.progress,
            ),
            onBookmarks: () => _popToShellAndSelect(
              detailContext,
              StudentNavigationSection.bookmarks,
            ),
            onNotifications: () => _popToShellAndSelect(
              detailContext,
              StudentNavigationSection.notifications,
            ),
            onProfile: () => _popToShellAndSelect(
              detailContext,
              StudentNavigationSection.profile,
            ),
            onAccessibility: () => _popToShellAndSelect(
              detailContext,
              StudentNavigationSection.accessibility,
            ),
            onEvaluations: () => _popToShellAndSelect(
              detailContext,
              StudentNavigationSection.evaluations,
            ),
            onLogout: widget.onLogout,
          ),
        ),
      ),
    );
  }

  void _openNotificationsSheet() {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      showDragHandle: true,
      backgroundColor: Theme.of(context).colorScheme.surface,
      builder: (sheetContext) => FractionallySizedBox(
        heightFactor: 0.84,
        child: ClipRRect(
          borderRadius: const BorderRadius.vertical(top: Radius.circular(18)),
          child: _withAccessibility(
            StudentNotificationsPage(
              token: widget.token,
              endpoint: Uri.parse('$_normalizedApiRoot/student/notifications'),
              readEndpoint: Uri.parse(
                '$_normalizedApiRoot/student/notifications/read',
              ),
              onOpenMaterial: (material, classroom) {
                Navigator.of(sheetContext).pop();
                _openMaterial(material, classroom);
              },
              onOpenEvaluations: () {
                Navigator.of(sheetContext).pop();
                _selectSection(StudentNavigationSection.evaluations);
              },
              onSessionInvalid: widget.onSessionInvalid,
              client: widget.client,
            ),
          ),
        ),
      ),
    );
  }

  Widget _sharedBottomBar(StudentNavigationSection section) =>
      StudentNavigationBar(
        selectedSection: section,
        onHome: () => _selectSection(StudentNavigationSection.home),
        onClass: () => _selectSection(StudentNavigationSection.classRoom),
        onMaterials: () => _selectSection(StudentNavigationSection.materials),
        onProgress: () => _selectSection(StudentNavigationSection.progress),
        onEvaluations: () =>
            _selectSection(StudentNavigationSection.evaluations),
        onBookmarks: () => _selectSection(StudentNavigationSection.bookmarks),
        onNotifications: () =>
            _selectSection(StudentNavigationSection.notifications),
        onProfile: () => _selectSection(StudentNavigationSection.profile),
        onAccessibility: () =>
            _selectSection(StudentNavigationSection.accessibility),
        onLogout: _handleLogout,
      );

  Widget _buildTab(StudentNavigationSection section) {
    if (!_visitedSections.contains(section)) {
      return const SizedBox.shrink();
    }

    return switch (section) {
      StudentNavigationSection.home => StudentDashboardPage(
        token: widget.token,
        user: widget.user,
        onLogout: widget.onLogout,
        onSessionInvalid: widget.onSessionInvalid,
        client: widget.client,
        accessibilityState: widget.accessibilityState,
        apiRoot: widget.apiRoot,
        onClass: () => _selectSection(StudentNavigationSection.classRoom),
        onMaterials: () => _selectSection(StudentNavigationSection.materials),
        onEvaluations: () =>
            _selectSection(StudentNavigationSection.evaluations),
        onAccessibility: () =>
            _selectSection(StudentNavigationSection.accessibility),
        customBottomBar: _sharedBottomBar(StudentNavigationSection.home),
        onNotifications: _openNotificationsSheet,
      ),
      StudentNavigationSection.progress => StudentProgressPage(
        token: widget.token,
        endpoint: Uri.parse('$_normalizedApiRoot/student/progress'),
        bottomBar: _sharedBottomBar(StudentNavigationSection.progress),
        onSessionInvalid: widget.onSessionInvalid,
        client: widget.client,
        onOpenMaterial: _openMaterial,
      ),
      StudentNavigationSection.bookmarks => StudentBookmarksPage(
        token: widget.token,
        endpoint: Uri.parse('$_normalizedApiRoot/student/bookmarks'),
        apiRoot: _normalizedApiRoot,
        onOpenMaterial: _openMaterial,
        bottomBar: _sharedBottomBar(StudentNavigationSection.bookmarks),
        onSessionInvalid: widget.onSessionInvalid,
        client: widget.client,
      ),
      StudentNavigationSection.notifications => StudentNotificationsPage(
        token: widget.token,
        endpoint: Uri.parse('$_normalizedApiRoot/student/notifications'),
        readEndpoint: Uri.parse(
          '$_normalizedApiRoot/student/notifications/read',
        ),
        onOpenMaterial: _openMaterial,
        onOpenEvaluations: () =>
            _selectSection(StudentNavigationSection.evaluations),
        bottomBar: _sharedBottomBar(StudentNavigationSection.notifications),
        onSessionInvalid: widget.onSessionInvalid,
        client: widget.client,
      ),
      StudentNavigationSection.profile => StudentProfilePage(
        token: widget.token,
        endpoint: Uri.parse('$_normalizedApiRoot/student/profile'),
        bottomBar: _sharedBottomBar(StudentNavigationSection.profile),
        onLogout: widget.onLogout,
        onSessionInvalid: widget.onSessionInvalid,
        client: widget.client,
      ),
      StudentNavigationSection.classRoom => StudentMyClassPage(
        token: widget.token,
        endpoint: Uri.parse('$_normalizedApiRoot/student/my-class'),
        illustration: Uri.parse(
          '$_serverRoot/images/dashboard/student-mobile.png',
        ),
        onSessionInvalid: widget.onSessionInvalid,
        onLogout: widget.onLogout,
        onHome: () => _selectSection(StudentNavigationSection.home),
        onMaterials: () => _selectSection(StudentNavigationSection.materials),
        onOpenSubject: _openSubject,
        onProgress: () => _selectSection(StudentNavigationSection.progress),
        onAccessibility: () =>
            _selectSection(StudentNavigationSection.accessibility),
        onEvaluations: () =>
            _selectSection(StudentNavigationSection.evaluations),
        bottomBar: _sharedBottomBar(StudentNavigationSection.classRoom),
        client: widget.client,
      ),
      StudentNavigationSection.materials => StudentMaterialsPage(
        token: widget.token,
        apiRoot: _normalizedApiRoot,
        materialsEndpoint: Uri.parse('$_normalizedApiRoot/student/materials'),
        myClassEndpoint: Uri.parse('$_normalizedApiRoot/student/my-class'),
        onSessionInvalid: widget.onSessionInvalid,
        onLogout: widget.onLogout,
        onHome: () => _selectSection(StudentNavigationSection.home),
        onClass: () => _selectSection(StudentNavigationSection.classRoom),
        onOpenMaterial: _openMaterial,
        onOpenSubject: _openSubject,
        onOpenEvaluation: _openEvaluation,
        onProgress: () => _selectSection(StudentNavigationSection.progress),
        onEvaluations: () =>
            _selectSection(StudentNavigationSection.evaluations),
        onAccessibility: () =>
            _selectSection(StudentNavigationSection.accessibility),
        bottomBar: _sharedBottomBar(StudentNavigationSection.materials),
        client: widget.client,
      ),
      StudentNavigationSection.evaluations => StudentEvaluationsPage(
        token: widget.token,
        endpoint: Uri.parse('$_normalizedApiRoot/student/evaluations'),
        onSessionInvalid: widget.onSessionInvalid,
        onLogout: widget.onLogout,
        onHome: () => _selectSection(StudentNavigationSection.home),
        onClass: () => _selectSection(StudentNavigationSection.classRoom),
        onMaterials: () => _selectSection(StudentNavigationSection.materials),
        onProgress: () => _selectSection(StudentNavigationSection.progress),
        onBookmarks: () => _selectSection(StudentNavigationSection.bookmarks),
        onNotifications: () =>
            _selectSection(StudentNavigationSection.notifications),
        onProfile: () => _selectSection(StudentNavigationSection.profile),
        onAccessibility: () =>
            _selectSection(StudentNavigationSection.accessibility),
        client: widget.client,
      ),
      StudentNavigationSection.accessibility =>
        StudentAccessibilitySettingsPage(
          token: widget.token,
          preferencesEndpoint: Uri.parse(
            '$_normalizedApiRoot/student/accessibility-preferences',
          ),
          resetEndpoint: Uri.parse(
            '$_normalizedApiRoot/student/accessibility-preferences/reset',
          ),
          onHome: () => _selectSection(StudentNavigationSection.home),
          onClass: () => _selectSection(StudentNavigationSection.classRoom),
          onMaterials: () => _selectSection(StudentNavigationSection.materials),
          onEvaluations: () =>
              _selectSection(StudentNavigationSection.evaluations),
          onLogout: widget.onLogout,
          onSessionInvalid: widget.accessibilityState == null
              ? widget.onSessionInvalid
              : null,
          bottomBar: _sharedBottomBar(StudentNavigationSection.accessibility),
          client: widget.client,
          sharedState: widget.accessibilityState,
        ),
    };
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: _selectedSection == StudentNavigationSection.home,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop && _selectedSection != StudentNavigationSection.home) {
          _selectSection(StudentNavigationSection.home);
        }
      },
      child: IndexedStack(
        index: _selectedSection.index,
        children: [
          for (final section in StudentNavigationSection.values)
            TickerMode(
              enabled: section == _selectedSection,
              child: _buildTab(section),
            ),
        ],
      ),
    );
  }
}
