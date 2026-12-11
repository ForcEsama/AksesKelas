import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;
import 'package:material_ui/material_ui.dart';

import 'app_icon.dart';
import 'app_theme.dart';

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
  String? _error;
  bool _loading = true;
  int _requestVersion = 0;

  String _historySubtitle(Map<String, dynamic> item) {
    final accessed = DateTime.tryParse(
      item['last_accessed_at']?.toString() ?? '',
    )?.toLocal();
    final date = accessed == null
        ? 'Waktu akses tidak tersedia'
        : '${accessed.day.toString().padLeft(2, '0')}/${accessed.month.toString().padLeft(2, '0')}/${accessed.year} ${accessed.hour.toString().padLeft(2, '0')}:${accessed.minute.toString().padLeft(2, '0')}';
    final status = item['is_completed'] == true ? 'Selesai' : 'Belum selesai';
    return '${item['subject_name'] ?? 'Mata pelajaran'} · ${item['class_name'] ?? 'Kelas'}\nTerakhir dibuka $date · $status';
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
        throw Exception('Progres belajar belum dapat dimuat.');
      }
      final body = jsonDecode(res.body) as Map<String, dynamic>;
      if (!mounted || requestVersion != _requestVersion) return;
      setState(() {
        _data = body['data'] as Map<String, dynamic>? ?? {};
        _loading = false;
      });
    } catch (e) {
      if (!mounted || requestVersion != _requestVersion) return;
      setState(() {
        _error = 'Progres belajar belum dapat dimuat. Periksa koneksi lalu coba lagi.';
        _loading = false;
      });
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

    return Scaffold(
      backgroundColor: AksesKelasColors.paperOf(context),
      appBar: AppBar(title: const Text('Progres Belajar')),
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
            else if (_data?['has_class'] != true)
              const _EditorialEmptyState(
                title: 'Belum ada kelas aktif',
                message: 'Progres belajar akan tercatat setelah kelas aktif ditetapkan.',
              )
            else ...[
              Container(
                padding: const EdgeInsets.all(18),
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
                            value:
                                ((summary['overall_percent'] as num?) ?? 0) /
                                100,
                            strokeWidth: 7,
                            backgroundColor: AksesKelasColors.brandSoftOf(
                              context,
                            ),
                            color: AksesKelasColors.brandOf(context),
                          ),
                          Text(
                            '${summary['overall_percent'] ?? 0}%',
                            style: TextStyle(
                              fontWeight: FontWeight.w700,
                              color: AksesKelasColors.navyOf(context),
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 16),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'PROGRES KESELURUHAN',
                            style: TextStyle(
                              fontSize: 10.5,
                              fontWeight: FontWeight.w700,
                              letterSpacing: 1,
                              color: AksesKelasColors.tealDarkOf(context),
                            ),
                          ),
                          const SizedBox(height: 6),
                          Text(
                            'Materi selesai: ${summary['materials_completed'] ?? 0} / ${summary['materials_total'] ?? 0}',
                            style: TextStyle(
                              fontWeight: FontWeight.w600,
                              color: AksesKelasColors.navyOf(context),
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            'Evaluasi dikirim: ${summary['evaluations_completed'] ?? 0} / ${summary['evaluations_total'] ?? 0}',
                            style: TextStyle(
                              fontSize: 13,
                              color: AksesKelasColors.mutedOf(context),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 22),
              Text(
                '01 / PER MATA PELAJARAN',
                style: TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.w700,
                  letterSpacing: 1.1,
                  color: AksesKelasColors.tealDarkOf(context),
                ),
              ),
              const SizedBox(height: 10),
              if (subjects.isEmpty)
                const _EditorialEmptyState(
                  title: 'Belum ada mata pelajaran',
                  message: 'Mata pelajaran aktif pada kelas Anda akan tampil di sini.',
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
                      for (var i = 0; i < subjects.length; i++) ...[
                        Padding(
                          padding: const EdgeInsets.all(14),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                mainAxisAlignment:
                                    MainAxisAlignment.spaceBetween,
                                children: [
                                  Expanded(
                                    child: Text(
                                      subjects[i]['name']?.toString() ??
                                          'Mapel',
                                      style: TextStyle(
                                        fontWeight: FontWeight.w600,
                                        color: AksesKelasColors.navyOf(context),
                                      ),
                                    ),
                                  ),
                                  Text(
                                    '${subjects[i]['percent'] ?? 0}%',
                                    style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.w700,
                                      color: AksesKelasColors.brandOf(context),
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 6),
                              ClipRRect(
                                borderRadius: BorderRadius.circular(99),
                                child: LinearProgressIndicator(
                                  value:
                                      ((subjects[i]['percent'] as num?) ?? 0) /
                                      100,
                                  minHeight: 6,
                                  backgroundColor: AksesKelasColors.brandSoftOf(
                                    context,
                                  ),
                                  color: AksesKelasColors.brandOf(context),
                                ),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                '${subjects[i]['materials_completed'] ?? 0} dari ${subjects[i]['materials_total'] ?? 0} materi selesai',
                                style: TextStyle(
                                  fontSize: 11.5,
                                  color: AksesKelasColors.mutedOf(context),
                                ),
                              ),
                            ],
                          ),
                        ),
                        if (i < subjects.length - 1) const Divider(height: 1),
                      ],
                    ],
                  ),
                ),
              const SizedBox(height: 22),
              Text(
                '02 / RIWAYAT EVALUASI',
                style: TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.w700,
                  letterSpacing: 1.1,
                  color: AksesKelasColors.tealDarkOf(context),
                ),
              ),
              const SizedBox(height: 10),
              if (results.isEmpty)
                const _EditorialEmptyState(
                  title: 'Belum ada evaluasi dikirim',
                  message:
                      'Evaluasi yang telah Anda kerjakan akan muncul di sini.',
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
                      for (var i = 0; i < results.length; i++) ...[
                        ListTile(
                          title: Text(
                            results[i]['title']?.toString() ?? 'Evaluasi',
                            style: TextStyle(
                              fontWeight: FontWeight.w600,
                              color: AksesKelasColors.navyOf(context),
                            ),
                          ),
                          subtitle: Text(
                            results[i]['subject_name']?.toString() ?? '',
                            style: TextStyle(
                              fontSize: 12,
                              color: AksesKelasColors.mutedOf(context),
                            ),
                          ),
                          trailing: Text(
                            results[i]['results_published'] == true
                                ? 'Hasil terbit'
                                : 'Menunggu nilai',
                            style: TextStyle(
                              fontSize: 11.5,
                              fontWeight: FontWeight.w600,
                              color: AksesKelasColors.brandOf(context),
                            ),
                          ),
                        ),
                        if (i < results.length - 1) const Divider(height: 1),
                      ],
                    ],
                  ),
                ),
              const SizedBox(height: 22),
              Text(
                '03 / RIWAYAT MATERI',
                style: TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.w700,
                  letterSpacing: 1.1,
                  color: AksesKelasColors.tealDarkOf(context),
                ),
              ),
              const SizedBox(height: 10),
              if (history.isEmpty)
                const _EditorialEmptyState(
                  title: 'Belum ada riwayat materi',
                  message: 'Materi yang dibuka akan tampil di sini.',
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
                      for (var i = 0; i < history.length; i++) ...[
                        Material(
                          color: Colors.transparent,
                          child: ListTile(
                            title: Text(
                              history[i]['title']?.toString() ?? 'Materi',
                              style: TextStyle(
                                fontWeight: FontWeight.w600,
                                color: AksesKelasColors.navyOf(context),
                              ),
                            ),
                            subtitle: Text(
                              _historySubtitle(history[i]),
                              style: TextStyle(
                                fontSize: 12,
                                color: AksesKelasColors.mutedOf(context),
                              ),
                            ),
                            isThreeLine: true,
                            trailing: const AppIcon(
                              name: AppIconName.arrowRight,
                            ),
                            onTap: widget.onOpenMaterial == null
                                ? null
                                : () => widget.onOpenMaterial!(
                                    {
                                      'id': history[i]['material_id'],
                                      'title': history[i]['title'],
                                    },
                                    {'name': history[i]['class_name']},
                                  ),
                          ),
                        ),
                        if (i < history.length - 1) const Divider(height: 1),
                      ],
                    ],
                  ),
                ),
            ],
          ],
        ),
      ),
      bottomNavigationBar: widget.bottomBar,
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
