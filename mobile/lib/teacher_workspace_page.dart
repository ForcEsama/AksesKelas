import 'package:material_ui/material_ui.dart';
import 'package:http/http.dart' as http;

import 'app_icon.dart';
import 'app_theme.dart';
import 'teacher_evaluations_page.dart';
import 'teacher_administrator_transfer_page.dart';
import 'teacher_studio_page.dart';
import 'teacher_workspace_api.dart';

/// Authenticated Teacher shell. Data and mutations stay behind existing API authorization.
class TeacherWorkspacePage extends StatefulWidget {
  const TeacherWorkspacePage({
    super.key,
    required this.apiBaseUrl,
    required this.token,
    required this.onLogout,
    this.client,
  });

  final String apiBaseUrl;
  final String token;
  final VoidCallback onLogout;
  final http.Client? client;

  @override
  State<TeacherWorkspacePage> createState() => _TeacherWorkspacePageState();
}

class _TeacherWorkspacePageState extends State<TeacherWorkspacePage> {
  late final http.Client _client = widget.client ?? http.Client();
  late final TeacherWorkspaceApi _api = TeacherWorkspaceApi(
    apiBaseUrl: widget.apiBaseUrl,
    token: widget.token,
    client: _client,
  );
  int _selected = 0;

  static const _titles = ['Ringkasan', 'Kelas Saya', 'Materi', 'Evaluasi'];

  Future<Map<String, dynamic>> _load(
    String endpoint, {
    Map<String, dynamic>? query,
  }) async {
    try {
      return await _api.request('GET', endpoint, query: query);
    } on TeacherSessionExpired {
      widget.onLogout();
      rethrow;
    }
  }

  @override
  void dispose() {
    if (widget.client == null) _client.close();
    super.dispose();
  }

  void _openMore() => showModalBottomSheet<void>(
    context: context,
    showDragHandle: true,
    builder: (sheetContext) => SafeArea(
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          _moreItem(
            sheetContext,
            'Mata Pelajaran',
            AppIconName.book,
            () => _openDataPage('Mata Pelajaran', 'material-mappings'),
          ),
          _moreItem(
            sheetContext,
            'Inclusive Content Studio',
            AppIconName.sparkles,
            () {
              Navigator.pop(sheetContext);
              Navigator.push(
                context,
                MaterialPageRoute<void>(
                  builder: (_) => TeacherStudioPage(
                    apiBaseUrl: widget.apiBaseUrl,
                    token: widget.token,
                    onLogout: widget.onLogout,
                    client: widget.client,
                  ),
                ),
              );
            },
          ),
          _moreItem(
            sheetContext,
            'Rencana Belajar & Semester',
            AppIconName.calendar,
            () => _openDataPage(
              'Rencana Belajar & Semester',
              'lms/semester-report',
            ),
          ),
          _moreItem(
            sheetContext,
            'Perkembangan Siswa',
            AppIconName.progress,
            () => _openDataPage('Perkembangan Siswa', 'student-progress'),
          ),
          _moreItem(
            sheetContext,
            'Notifikasi',
            AppIconName.notifications,
            () => _openDataPage('Notifikasi', 'notifications'),
          ),
          _moreItem(
            sheetContext,
            'Pengalihan Administrator',
            AppIconName.shield,
            () {
              Navigator.pop(sheetContext);
              Navigator.push(
                context,
                MaterialPageRoute<void>(
                  builder: (_) => TeacherAdministratorTransferPage(
                    api: _api,
                    onSessionInvalid: widget.onLogout,
                  ),
                ),
              );
            },
          ),
          _moreItem(
            sheetContext,
            'Profil Saya & Pengaturan',
            AppIconName.user,
            () => _openDataPage('Profil Saya', 'profile'),
          ),
          _moreItem(sheetContext, 'Keluar', AppIconName.logout, () {
            Navigator.pop(sheetContext);
            widget.onLogout();
          }),
          const SizedBox(height: 8),
        ],
      ),
    ),
  );

  Widget _moreItem(
    BuildContext context,
    String label,
    AppIconName icon,
    VoidCallback action,
  ) => ListTile(
    minLeadingWidth: 28,
    leading: AppIcon(name: icon, color: AksesKelasColors.navyOf(context)),
    title: Text(label),
    onTap: action,
  );

  void _openDataPage(String title, String endpoint) {
    Navigator.pop(context);
    Navigator.push(
      context,
      MaterialPageRoute<void>(
        builder: (_) => TeacherDataPage(
          api: _api,
          title: title,
          endpoint: endpoint,
          onSessionInvalid: widget.onLogout,
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final body = switch (_selected) {
      0 => _TeacherDashboard(
        api: _api,
        load: _load,
        open: _openTab,
        onSessionInvalid: widget.onLogout,
      ),
      1 => TeacherDataPage(
        api: _api,
        title: 'Kelas Saya',
        endpoint: 'classes',
        onSessionInvalid: widget.onLogout,
      ),
      2 => TeacherStudioPage(
        apiBaseUrl: widget.apiBaseUrl,
        token: widget.token,
        onLogout: widget.onLogout,
        client: widget.client,
      ),
      _ => TeacherEvaluationsPage(api: _api, onSessionInvalid: widget.onLogout),
    };
    return Scaffold(
      appBar: AppBar(
        title: Text(_titles[_selected]),
        actions: [
          IconButton(
            tooltip: 'Keluar',
            onPressed: widget.onLogout,
            icon: const AppIcon(name: AppIconName.logout),
          ),
        ],
      ),
      body: SafeArea(child: body),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _selected,
        onDestinationSelected: (index) =>
            index == 4 ? _openMore() : setState(() => _selected = index),
        destinations: const [
          NavigationDestination(
            icon: AppIcon(name: AppIconName.home),
            label: 'Ringkasan',
          ),
          NavigationDestination(
            icon: AppIcon(name: AppIconName.classGroup),
            label: 'Kelas',
          ),
          NavigationDestination(
            icon: AppIcon(name: AppIconName.library),
            label: 'Materi',
          ),
          NavigationDestination(
            icon: AppIcon(name: AppIconName.assignments),
            label: 'Evaluasi',
          ),
          NavigationDestination(
            icon: AppIcon(name: AppIconName.more),
            label: 'Lainnya',
          ),
        ],
      ),
    );
  }

  void _openTab(int index) => setState(() => _selected = index);
}

class _TeacherDashboard extends StatelessWidget {
  const _TeacherDashboard({
    required this.api,
    required this.load,
    required this.open,
    required this.onSessionInvalid,
  });
  final TeacherWorkspaceApi api;
  final Future<Map<String, dynamic>> Function(
    String, {
    Map<String, dynamic>? query,
  })
  load;
  final void Function(int) open;
  final VoidCallback onSessionInvalid;

  @override
  Widget build(BuildContext context) => FutureBuilder<Map<String, dynamic>>(
    future: load('dashboard'),
    builder: (context, snapshot) {
      if (snapshot.connectionState != ConnectionState.done) {
        return const Center(child: CircularProgressIndicator());
      }
      if (snapshot.hasError) {
        return _Failure(
          message: snapshot.error.toString(),
          retry: () => (context as Element).markNeedsBuild(),
        );
      }
      final data = snapshot.data ?? {};
      return RefreshIndicator(
        onRefresh: () async {
          (context as Element).markNeedsBuild();
          await load('dashboard');
        },
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Text(
              'Ruang Guru',
              style: Theme.of(context).textTheme.headlineMedium?.copyWith(
                color: AksesKelasColors.navyOf(context),
                fontWeight: FontWeight.w700,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              'Ringkasan dari kelas yang ditugaskan pada tahun ajaran berjalan.',
              style: Theme.of(context).textTheme.bodyMedium,
            ),
            const SizedBox(height: 16),
            Wrap(
              spacing: 12,
              runSpacing: 12,
              children: [
                _Metric(
                  label: 'Kelas diampu',
                  value: data['classes_taught'] ?? data['classes_count'] ?? '—',
                ),
                _Metric(
                  label: 'Siswa',
                  value:
                      data['students_in_classes'] ??
                      data['students_count'] ??
                      '—',
                ),
                _Metric(
                  label: 'Tahun ajaran',
                  value: data['academic_year'] is Map
                      ? (data['academic_year']['name'] ?? '—')
                      : data['academic_year'] ?? '—',
                ),
              ],
            ),
            const SizedBox(height: 20),
            Text('Akses cepat', style: Theme.of(context).textTheme.titleLarge),
            const SizedBox(height: 8),
            _ActionRow(
              icon: AppIconName.classGroup,
              label: 'Kelas Saya',
              onTap: () => open(1),
            ),
            _ActionRow(
              icon: AppIconName.library,
              label: 'Materi dan Inclusive Content Studio',
              onTap: () => open(2),
            ),
            _ActionRow(
              icon: AppIconName.assignments,
              label: 'Evaluasi dan Penilaian',
              onTap: () => open(3),
            ),
            const SizedBox(height: 16),
            FutureBuilder<Map<String, dynamic>>(
              future: load('evaluations', query: {'per_page': 5}),
              builder: (context, evaluations) {
                if (!evaluations.hasData) return const SizedBox.shrink();
                final items = teacherItems(evaluations.data?['items']);
                return Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Evaluasi terbaru',
                      style: Theme.of(context).textTheme.titleMedium,
                    ),
                    if (items.isEmpty)
                      const Padding(
                        padding: EdgeInsets.symmetric(vertical: 12),
                        child: Text(
                          'Belum ada evaluasi pada kelas yang ditugaskan.',
                        ),
                      ),
                    for (final item in items.take(3))
                      ListTile(
                        contentPadding: EdgeInsets.zero,
                        title: Text(item['title']?.toString() ?? 'Evaluasi'),
                        subtitle: Text(
                          '${item['status'] ?? 'status tidak tersedia'} · ${item['class']?['name'] ?? item['class_name'] ?? 'Kelas'}',
                        ),
                      ),
                  ],
                );
              },
            ),
          ],
        ),
      );
    },
  );
}

class _Metric extends StatelessWidget {
  const _Metric({required this.label, required this.value});
  final String label;
  final Object value;
  @override
  Widget build(BuildContext context) => SizedBox(
    width: 155,
    child: Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              '$value',
              style: Theme.of(context).textTheme.headlineSmall
                  ?.copyWith(fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 4),
            Text(label),
          ],
        ),
      ),
    ),
  );
}

class _ActionRow extends StatelessWidget {
  const _ActionRow({
    required this.icon,
    required this.label,
    required this.onTap,
  });
  final AppIconName icon;
  final String label;
  final VoidCallback onTap;
  @override
  Widget build(BuildContext context) => Card(
    margin: const EdgeInsets.only(bottom: 8),
    child: ListTile(
      minTileHeight: 56,
      leading: AppIcon(name: icon, color: AksesKelasColors.brandOf(context)),
      title: Text(label),
      trailing: const AppIcon(name: AppIconName.arrowRight),
      onTap: onTap,
    ),
  );
}

/// Displays authorized API records and provides scoped drill-down where the API supports it.
class TeacherDataPage extends StatefulWidget {
  const TeacherDataPage({
    super.key,
    required this.api,
    required this.title,
    required this.endpoint,
    required this.onSessionInvalid,
    this.query = const {},
  });
  final TeacherWorkspaceApi api;
  final String title;
  final String endpoint;
  final VoidCallback onSessionInvalid;
  final Map<String, dynamic> query;

  @override
  State<TeacherDataPage> createState() => _TeacherDataPageState();
}

class _TeacherDataPageState extends State<TeacherDataPage> {
  late Future<Map<String, dynamic>> _future;
  @override
  void initState() {
    super.initState();
    _future = _fetch();
  }

  Future<Map<String, dynamic>> _fetch() async {
    try {
      return await widget.api.request(
        'GET',
        widget.endpoint,
        query: widget.query,
      );
    } on TeacherSessionExpired {
      widget.onSessionInvalid();
      rethrow;
    }
  }

  Future<void> _refresh() async {
    setState(() => _future = _fetch());
    await _future;
  }

  @override
  Widget build(BuildContext context) => FutureBuilder<Map<String, dynamic>>(
    future: _future,
    builder: (context, snapshot) {
      if (snapshot.connectionState != ConnectionState.done) {
        return const Center(child: CircularProgressIndicator());
      }
      if (snapshot.hasError) {
        return _Failure(message: snapshot.error.toString(), retry: _refresh);
      }
      final data = snapshot.data ?? {};
      final rawItems = switch (widget.endpoint) {
        'classes' =>
          teacherItems(data['items']).isNotEmpty
              ? teacherItems(data['items'])
              : teacherItems(data['data']).isNotEmpty
              ? teacherItems(data['data'])
              : teacherItems(data['classes']),
        'material-mappings' =>
          teacherItems(data['items']).isNotEmpty
              ? teacherItems(data['items'])
              : teacherItems(data['data']),
        'student-progress' => teacherItems(data['students']),
        'notifications' => teacherItems(data['items']),
        _ => const <Map<String, dynamic>>[],
      };
      final requestedClassId = widget.query['class_id']?.toString();
      final items =
          widget.endpoint == 'material-mappings' && requestedClassId != null
          ? rawItems
                .where(
                  (item) => item['class_id']?.toString() == requestedClassId,
                )
                .toList()
          : rawItems;
      if (widget.endpoint == 'profile') {
        return _ProfileContent(
          data: data,
          api: widget.api,
          onSessionInvalid: widget.onSessionInvalid,
        );
      }
      final emptyMessage = switch (widget.endpoint) {
        'classes' =>
          'Belum ada kelas aktif yang ditugaskan pada tahun ajaran berjalan.',
        'material-mappings' => 'Belum ada penugasan mata pelajaran aktif.',
        'student-progress' =>
          'Belum ada data perkembangan siswa untuk kelas yang ditugaskan.',
        _ => 'Belum ada notifikasi.',
      };
      return RefreshIndicator(
        onRefresh: _refresh,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Text(
              widget.title,
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                color: AksesKelasColors.navyOf(context),
                fontWeight: FontWeight.w700,
              ),
            ),
            if (data['academic_year'] != null)
              Padding(
                padding: const EdgeInsets.only(top: 4),
                child: Text(
                  'Tahun ajaran: ${data['academic_year'] is Map ? data['academic_year']['name'] : data['academic_year']}',
                ),
              ),
            if (items.isEmpty)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 28),
                child: Center(
                  child: Text(emptyMessage, textAlign: TextAlign.center),
                ),
              ),
            for (final item in items) _item(context, item),
          ],
        ),
      );
    },
  );

  Widget _item(BuildContext context, Map<String, dynamic> item) {
    final title = switch (widget.endpoint) {
      'classes' =>
        item['name']?.toString() ?? item['class_name']?.toString() ?? 'Kelas',
      'material-mappings' =>
        item['subject']?.toString() ??
            item['subject_name']?.toString() ??
            'Mata pelajaran',
      'student-progress' =>
        item['student_name']?.toString() ?? item['name']?.toString() ?? 'Siswa',
      _ => item['title']?.toString() ?? 'Notifikasi',
    };
    final subtitle = switch (widget.endpoint) {
      'classes' =>
        '${item['grade_level'] ?? ''} ${item['academic_year'] ?? ''}'.trim(),
      'material-mappings' =>
        item['class_name']?.toString() ?? 'Kelas terkait tidak tersedia',
      'student-progress' =>
        'Materi: ${item['material_progress_percent'] ?? '—'}% · Evaluasi: ${item['average_evaluation_score'] ?? '—'}',
      _ =>
        widget.endpoint == 'notifications'
            ? '${item['category'] == 'emergency'
                  ? 'Pemberitahuan darurat'
                  : item['category'] == 'submission'
                  ? 'Pengumpulan evaluasi'
                  : 'Materi'} · ${item['message']?.toString() ?? ''}'
            : item['message']?.toString() ??
                  item['timestamp']?.toString() ??
                  '',
    };
    final notification = widget.endpoint == 'notifications';
    return Card(
      margin: const EdgeInsets.only(top: 8),
      child: ListTile(
        title: Text(title, maxLines: 2, overflow: TextOverflow.ellipsis),
        subtitle: Text(subtitle, maxLines: 2, overflow: TextOverflow.ellipsis),
        trailing: notification
            ? Icon(
                item['is_read'] == true ? Icons.done : Icons.circle,
                size: 16,
                color: AksesKelasColors.brand,
              )
            : const AppIcon(name: AppIconName.arrowRight),
        onTap: widget.endpoint == 'student-progress'
            ? () => _showStudent(context, item)
            : notification && item['is_read'] != true && item['key'] != null
            ? () => _markRead(context, item['key'].toString())
            : widget.endpoint == 'classes'
            ? () => Navigator.push(
                context,
                MaterialPageRoute<void>(
                  builder: (_) => _ClassDetailPage(
                    api: widget.api,
                    item: item,
                    onSessionInvalid: widget.onSessionInvalid,
                  ),
                ),
              )
            : widget.endpoint == 'material-mappings'
            ? () => Navigator.push(
                context,
                MaterialPageRoute<void>(
                  builder: (_) => _SubjectDetailPage(
                    api: widget.api,
                    mapping: item,
                    onSessionInvalid: widget.onSessionInvalid,
                  ),
                ),
              )
            : null,
      ),
    );
  }

  void _showStudent(BuildContext context, Map<String, dynamic> item) =>
      showDialog<void>(
        context: context,
        builder: (context) => AlertDialog(
          title: Text(
            item['student_name']?.toString() ??
                item['name']?.toString() ??
                'Perkembangan siswa',
          ),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                for (final entry in item.entries.where(
                  (e) => !e.key.toLowerCase().contains('id'),
                ))
                  Padding(
                    padding: const EdgeInsets.only(bottom: 6),
                    child: Text(
                      '${_humanize(entry.key)}: ${entry.value ?? '—'}',
                    ),
                  ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text('Tutup'),
            ),
          ],
        ),
      );

  Future<void> _markRead(BuildContext context, String key) async {
    try {
      await widget.api.request(
        'POST',
        'notifications/read',
        body: {
          'keys': [key],
        },
      );
      await _refresh();
    } on TeacherSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      if (context.mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text('$error')));
      }
    }
  }
}

class _ClassDetailPage extends StatelessWidget {
  const _ClassDetailPage({
    required this.api,
    required this.item,
    required this.onSessionInvalid,
  });
  final TeacherWorkspaceApi api;
  final Map<String, dynamic> item;
  final VoidCallback onSessionInvalid;
  @override
  Widget build(BuildContext context) {
    final classId = item['id'];
    return Scaffold(
      appBar: AppBar(title: Text(item['name']?.toString() ?? 'Detail kelas')),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Text(
            '${item['grade_level'] ?? ''} · ${item['academic_year'] ?? ''}'
                .trim(),
            style: Theme.of(context).textTheme.titleMedium,
          ),
          const SizedBox(height: 16),
          _ActionRow(
            icon: AppIconName.book,
            label: 'Mata pelajaran kelas ini',
            onTap: () => Navigator.push(
              context,
              MaterialPageRoute<void>(
                builder: (_) => TeacherDataPage(
                  api: api,
                  title: 'Mata Pelajaran',
                  endpoint: 'material-mappings',
                  query: {'class_id': classId},
                  onSessionInvalid: onSessionInvalid,
                ),
              ),
            ),
          ),
          _ActionRow(
            icon: AppIconName.library,
            label: 'Materi pembelajaran',
            onTap: () => Navigator.push(
              context,
              MaterialPageRoute<void>(
                builder: (_) => TeacherStudioPage(
                  apiBaseUrl: api.root,
                  token: api.token,
                  onLogout: onSessionInvalid,
                  client: api.client,
                  initialClassId: classId,
                ),
              ),
            ),
          ),
          _ActionRow(
            icon: AppIconName.assignments,
            label: 'Evaluasi kelas',
            onTap: () => Navigator.push(
              context,
              MaterialPageRoute<void>(
                builder: (_) => TeacherEvaluationsPage(
                  api: api,
                  onSessionInvalid: onSessionInvalid,
                  initialQuery: {'class_id': classId},
                ),
              ),
            ),
          ),
          _ActionRow(
            icon: AppIconName.progress,
            label: 'Perkembangan siswa',
            onTap: () => Navigator.push(
              context,
              MaterialPageRoute<void>(
                builder: (_) => TeacherDataPage(
                  api: api,
                  title: 'Perkembangan Siswa',
                  endpoint: 'student-progress',
                  query: {'class_id': classId},
                  onSessionInvalid: onSessionInvalid,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _SubjectDetailPage extends StatelessWidget {
  const _SubjectDetailPage({
    required this.api,
    required this.mapping,
    required this.onSessionInvalid,
  });
  final TeacherWorkspaceApi api;
  final Map<String, dynamic> mapping;
  final VoidCallback onSessionInvalid;
  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: Text(
        mapping['subject']?.toString() ??
            mapping['subject_name']?.toString() ??
            'Mata Pelajaran',
      ),
    ),
    body: ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Text(
          'Kelas: ${mapping['class_name'] ?? '—'}',
          style: Theme.of(context).textTheme.titleMedium,
        ),
        const SizedBox(height: 16),
        _ActionRow(
          icon: AppIconName.library,
          label: 'Materi pada kelas ini',
          onTap: () => Navigator.push(
            context,
            MaterialPageRoute<void>(
              builder: (_) => TeacherStudioPage(
                apiBaseUrl: api.root,
                token: api.token,
                onLogout: onSessionInvalid,
                client: api.client,
                initialClassId: mapping['class_id'],
              ),
            ),
          ),
        ),
        _ActionRow(
          icon: AppIconName.assignments,
          label: 'Evaluasi pada kelas ini',
          onTap: () => Navigator.push(
            context,
            MaterialPageRoute<void>(
              builder: (_) => TeacherEvaluationsPage(
                api: api,
                onSessionInvalid: onSessionInvalid,
                initialQuery: {'class_subject_id': mapping['id']},
              ),
            ),
          ),
        ),
      ],
    ),
  );
}

class _ProfileContent extends StatefulWidget {
  const _ProfileContent({
    required this.data,
    required this.api,
    required this.onSessionInvalid,
  });
  final Map<String, dynamic> data;
  final TeacherWorkspaceApi api;
  final VoidCallback onSessionInvalid;
  @override
  State<_ProfileContent> createState() => _ProfileContentState();
}

class _ProfileContentState extends State<_ProfileContent> {
  final _form = GlobalKey<FormState>();
  final _current = TextEditingController();
  final _next = TextEditingController();
  final _confirm = TextEditingController();
  bool _busy = false;
  @override
  void dispose() {
    _current.dispose();
    _next.dispose();
    _confirm.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => ListView(
    padding: const EdgeInsets.all(16),
    children: [
      Text(
        widget.data['name']?.toString() ?? 'Guru',
        style: Theme.of(context).textTheme.headlineSmall,
      ),
      const SizedBox(height: 12),
      _profileLine('Email', widget.data['email']),
      _profileLine('Sekolah', widget.data['school_name']),
      _profileLine('Tahun ajaran', widget.data['academic_year']),
      _profileLine('Kelas diampu', widget.data['classes_taught']),
      _profileLine('Siswa di kelas', widget.data['students_in_classes']),
      const SizedBox(height: 20),
      FilledButton.icon(
        onPressed: _busy ? null : _changePassword,
        icon: const AppIcon(name: AppIconName.lock, color: Colors.white),
        label: const Text('Ubah kata sandi'),
      ),
    ],
  );
  Widget _profileLine(String label, Object? value) => ListTile(
    contentPadding: EdgeInsets.zero,
    title: Text(label),
    subtitle: Text(
      value?.toString().isNotEmpty == true
          ? value.toString()
          : 'Belum tersedia',
    ),
  );
  Future<void> _changePassword() async {
    _current.clear();
    _next.clear();
    _confirm.clear();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Ubah kata sandi'),
        content: Form(
          key: _form,
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                TextFormField(
                  controller: _current,
                  obscureText: true,
                  decoration: const InputDecoration(
                    labelText: 'Kata sandi saat ini',
                  ),
                  validator: (v) =>
                      v == null || v.isEmpty ? 'Wajib diisi' : null,
                ),
                TextFormField(
                  controller: _next,
                  obscureText: true,
                  decoration: const InputDecoration(
                    labelText: 'Kata sandi baru',
                  ),
                  validator: (v) =>
                      v == null || v.length < 8 ? 'Minimal 8 karakter' : null,
                ),
                TextFormField(
                  controller: _confirm,
                  obscureText: true,
                  decoration: const InputDecoration(
                    labelText: 'Konfirmasi kata sandi baru',
                  ),
                  validator: (v) =>
                      v != _next.text ? 'Konfirmasi tidak sama' : null,
                ),
              ],
            ),
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () {
              if (_form.currentState?.validate() == true) {
                Navigator.pop(context, true);
              }
            },
            child: const Text('Simpan'),
          ),
        ],
      ),
    );
    if (confirmed != true) return;
    setState(() => _busy = true);
    try {
      await widget.api.request(
        'PATCH',
        'profile/password',
        body: {
          'current_password': _current.text,
          'password': _next.text,
          'password_confirmation': _confirm.text,
        },
      );
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Kata sandi berhasil diperbarui.')),
        );
      }
    } on TeacherSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text('$error')));
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }
}

class _Failure extends StatelessWidget {
  const _Failure({required this.message, required this.retry});
  final String message;
  final VoidCallback retry;
  @override
  Widget build(BuildContext context) => Center(
    child: Padding(
      padding: const EdgeInsets.all(24),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          const AppIcon(
            name: AppIconName.cloudOff,
            color: AksesKelasColors.errorText,
          ),
          const SizedBox(height: 12),
          Text(message, textAlign: TextAlign.center),
          const SizedBox(height: 12),
          OutlinedButton.icon(
            onPressed: retry,
            icon: const AppIcon(name: AppIconName.refresh),
            label: const Text('Coba lagi'),
          ),
        ],
      ),
    ),
  );
}

String _humanize(String key) => key
    .replaceAll('_', ' ')
    .split(' ')
    .map(
      (word) =>
          word.isEmpty ? word : '${word[0].toUpperCase()}${word.substring(1)}',
    )
    .join(' ');
