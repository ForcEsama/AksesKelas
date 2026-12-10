import 'dart:convert';

import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';
import 'package:http/http.dart' as http;

import 'app_icon.dart';
import 'app_theme.dart';
import 'teacher_workspace_api.dart';

/// Teacher evaluation list, draft builder, submissions, grading, and publication.
class TeacherEvaluationsPage extends StatefulWidget {
  const TeacherEvaluationsPage({
    super.key,
    required this.api,
    required this.onSessionInvalid,
    this.initialQuery = const {},
  });
  final TeacherWorkspaceApi api;
  final VoidCallback onSessionInvalid;
  final Map<String, dynamic> initialQuery;
  @override
  State<TeacherEvaluationsPage> createState() => _TeacherEvaluationsPageState();
}

class _TeacherEvaluationsPageState extends State<TeacherEvaluationsPage> {
  late Future<Map<String, dynamic>> _future;
  String _status = '';
  String _search = '';
  int _page = 1;
  final _searchController = TextEditingController();
  @override
  void initState() {
    super.initState();
    _future = _load();
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<Map<String, dynamic>> _load() async {
    final query = {...widget.initialQuery, 'per_page': 20, 'page': _page};
    if (_status.isNotEmpty) query['status'] = _status;
    if (_search.isNotEmpty) query['search'] = _search;
    try {
      return await widget.api.request('GET', 'evaluations', query: query);
    } on TeacherSessionExpired {
      widget.onSessionInvalid();
      rethrow;
    }
  }

  Future<void> _refresh() async {
    setState(() => _future = _load());
    await _future;
  }

  void _applySearch() {
    setState(() {
      _search = _searchController.text.trim();
      _page = 1;
      _future = _load();
    });
  }

  void _changePage(int page, int lastPage) {
    if (page < 1 || page > lastPage || page == _page) return;
    setState(() {
      _page = page;
      _future = _load();
    });
  }

  Future<void> _create(List<Map<String, dynamic>> mappings) async {
    if (mappings.isEmpty) {
      _message('Belum ada penugasan kelas dan mata pelajaran aktif.');
      return;
    }
    final result = await _evaluationForm(context, mappings: mappings);
    if (result == null) return;
    try {
      final created = await widget.api.request(
        'POST',
        'evaluations',
        body: result,
      );
      await _refresh();
      if (!mounted) return;
      final id = created['id'];
      if (id != null) _openDetail(id);
      _message('Draft evaluasi tersimpan.');
    } on TeacherSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _message('$error');
    }
  }

  void _message(String message) {
    if (mounted) {
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(message)));
    }
  }

  void _openDetail(Object id) => Navigator.push(
    context,
    MaterialPageRoute<void>(
      builder: (_) => TeacherEvaluationDetailPage(
        api: widget.api,
        evaluationId: id,
        onSessionInvalid: widget.onSessionInvalid,
      ),
    ),
  ).then((_) => _refresh());

  @override
  Widget build(BuildContext context) => FutureBuilder<Map<String, dynamic>>(
    future: _future,
    builder: (context, snapshot) {
      if (snapshot.connectionState != ConnectionState.done) {
        return const Center(child: CircularProgressIndicator());
      }
      if (snapshot.hasError) {
        return _EvalError(message: snapshot.error.toString(), retry: _refresh);
      }
      final data = snapshot.data ?? {};
      final items = teacherItems(data['items']);
      final mappings = teacherItems(data['mappings']);
      final pagination = data['pagination'] is Map
          ? data['pagination'] as Map
          : const {};
      final currentPage =
          int.tryParse('${pagination['current_page'] ?? _page}') ?? _page;
      final lastPage = int.tryParse('${pagination['last_page'] ?? 1}') ?? 1;
      return RefreshIndicator(
        onRefresh: _refresh,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Text(
              'Evaluasi dan Penilaian',
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                color: AksesKelasColors.navyOf(context),
                fontWeight: FontWeight.w700,
              ),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _searchController,
              textInputAction: TextInputAction.search,
              onSubmitted: (_) => _applySearch(),
              decoration: InputDecoration(
                labelText: 'Cari evaluasi',
                prefixIcon: const Icon(Icons.search),
                suffixIcon: IconButton(
                  tooltip: 'Terapkan pencarian',
                  onPressed: _applySearch,
                  icon: const Icon(Icons.arrow_forward),
                ),
              ),
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<String>(
              initialValue: _status,
              decoration: const InputDecoration(labelText: 'Status evaluasi'),
              items: const [
                DropdownMenuItem(value: '', child: Text('Semua status')),
                DropdownMenuItem(value: 'draft', child: Text('Draft')),
                DropdownMenuItem(
                  value: 'published',
                  child: Text('Diterbitkan'),
                ),
                DropdownMenuItem(value: 'archived', child: Text('Diarsipkan')),
              ],
              onChanged: (value) {
                setState(() {
                  _status = value ?? '';
                  _page = 1;
                  _future = _load();
                });
              },
            ),
            const SizedBox(height: 12),
            FilledButton.icon(
              onPressed: () => _create(mappings),
              icon: const AppIcon(
                name: AppIconName.assignments,
                color: Colors.white,
              ),
              label: const Text('Buat evaluasi'),
            ),
            if (items.isEmpty)
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 28),
                child: Center(
                  child: Text('Belum ada evaluasi pada cakupan kelas Anda.'),
                ),
              ),
            for (final item in items)
              Card(
                margin: const EdgeInsets.only(top: 8),
                child: ListTile(
                  title: Text(
                    item['title']?.toString().trim().isNotEmpty == true
                        ? item['title'].toString()
                        : 'Evaluasi tanpa judul',
                  ),
                  subtitle: Text(
                    '${item['status'] ?? '—'} · ${item['class'] is Map ? item['class']['name'] ?? 'Kelas' : item['class_name'] ?? 'Kelas'} · ${item['subject'] is Map ? item['subject']['name'] ?? 'Mata pelajaran' : item['subject_name'] ?? 'Mata pelajaran'}',
                  ),
                  trailing: const AppIcon(name: AppIconName.arrowRight),
                  onTap: () => _openDetail(item['id']),
                ),
              ),
            if (lastPage > 1)
              Padding(
                padding: const EdgeInsets.only(top: 16),
                child: Wrap(
                  alignment: WrapAlignment.center,
                  crossAxisAlignment: WrapCrossAlignment.center,
                  spacing: 12,
                  children: [
                    IconButton(
                      tooltip: 'Halaman sebelumnya',
                      onPressed: currentPage > 1
                          ? () => _changePage(currentPage - 1, lastPage)
                          : null,
                      icon: const Icon(Icons.chevron_left),
                    ),
                    Text('Halaman $currentPage dari $lastPage'),
                    IconButton(
                      tooltip: 'Halaman berikutnya',
                      onPressed: currentPage < lastPage
                          ? () => _changePage(currentPage + 1, lastPage)
                          : null,
                      icon: const Icon(Icons.chevron_right),
                    ),
                  ],
                ),
              ),
          ],
        ),
      );
    },
  );
}

Future<Map<String, dynamic>?> _evaluationForm(
  BuildContext context, {
  required List<Map<String, dynamic>> mappings,
  Map<String, dynamic>? initial,
}) async {
  final form = GlobalKey<FormState>();
  final title = TextEditingController(
    text: initial?['title']?.toString() ?? '',
  );
  final instructions = TextEditingController(
    text: initial?['instructions']?.toString() ?? '',
  );
  final matchingMapping = mappings.firstWhere(
    (mapping) =>
        mapping['class_id']?.toString() ==
            initial?['class']?['id']?.toString() &&
        mapping['subject_id']?.toString() ==
            initial?['subject']?['id']?.toString(),
    orElse: () => mappings.first,
  );
  var selected = (initial?['class_subject_id'] ?? matchingMapping['id'])
      .toString();
  DateTime? opensAt = DateTime.tryParse(initial?['opens_at']?.toString() ?? '');
  DateTime? closesAt = DateTime.tryParse(
    initial?['closes_at']?.toString() ?? '',
  );
  String formatDateTime(DateTime? value) {
    if (value == null) return 'Belum diatur';
    String two(int number) => number.toString().padLeft(2, '0');
    return '${value.year}-${two(value.month)}-${two(value.day)} ${two(value.hour)}:${two(value.minute)}';
  }

  Future<void> selectDateTime(
    DateTime? existing,
    void Function(DateTime) update,
    void Function(void Function()) setDialogState,
  ) async {
    final current = existing ?? DateTime.now().add(const Duration(hours: 1));
    final date = await showDatePicker(
      context: context,
      initialDate: current,
      firstDate: DateTime.now().subtract(const Duration(days: 1)),
      lastDate: DateTime.now().add(const Duration(days: 365 * 3)),
    );
    if (date == null || !context.mounted) return;
    final time = await showTimePicker(
      context: context,
      initialTime: TimeOfDay.fromDateTime(current),
    );
    if (time == null || !context.mounted) return;
    setDialogState(
      () => update(
        DateTime(date.year, date.month, date.day, time.hour, time.minute),
      ),
    );
  }

  final route = DialogRoute<Map<String, dynamic>>(
    context: context,
    builder: (context) => StatefulBuilder(
      builder: (context, setState) => AlertDialog(
        title: Text(initial == null ? 'Buat evaluasi' : 'Ubah draft'),
        content: Form(
          key: form,
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                DropdownButtonFormField<String>(
                  initialValue: selected,
                  decoration: const InputDecoration(
                    labelText: 'Kelas dan mata pelajaran',
                  ),
                  items: [
                    for (final mapping in mappings)
                      DropdownMenuItem(
                        value: mapping['id'].toString(),
                        child: Text(
                          '${mapping['class_name'] ?? 'Kelas'} · ${mapping['subject_name'] ?? mapping['subject'] ?? 'Mata pelajaran'}',
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                  ],
                  onChanged: (value) {
                    if (value != null) setState(() => selected = value);
                  },
                ),
                TextFormField(
                  controller: title,
                  decoration: const InputDecoration(labelText: 'Judul'),
                  validator: (value) => value == null || value.trim().isEmpty
                      ? 'Judul wajib diisi'
                      : null,
                ),
                TextFormField(
                  controller: instructions,
                  maxLines: 4,
                  decoration: const InputDecoration(labelText: 'Petunjuk'),
                ),
                const SizedBox(height: 8),
                ListTile(
                  contentPadding: EdgeInsets.zero,
                  title: const Text('Mulai evaluasi'),
                  subtitle: Text(formatDateTime(opensAt)),
                  trailing: IconButton(
                    tooltip: 'Pilih waktu mulai',
                    onPressed: () => selectDateTime(
                      opensAt,
                      (value) => opensAt = value,
                      setState,
                    ),
                    icon: const Icon(Icons.calendar_month),
                  ),
                ),
                ListTile(
                  contentPadding: EdgeInsets.zero,
                  title: const Text('Tutup evaluasi'),
                  subtitle: Text(formatDateTime(closesAt)),
                  trailing: IconButton(
                    tooltip: 'Pilih waktu tutup',
                    onPressed: () => selectDateTime(
                      closesAt,
                      (value) => closesAt = value,
                      setState,
                    ),
                    icon: const Icon(Icons.event_busy),
                  ),
                ),
                const Text('Atur kedua waktu sebelum menerbitkan evaluasi.'),
              ],
            ),
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () {
              if (form.currentState?.validate() != true) return;
              if ((opensAt == null) != (closesAt == null) ||
                  (opensAt != null &&
                      closesAt != null &&
                      !closesAt!.isAfter(opensAt!))) {
                return;
              }
              Navigator.pop(context, {
                'class_subject_id': int.tryParse(selected),
                'title': title.text.trim(),
                'instructions': instructions.text.trim(),
                'opens_at': opensAt == null ? null : _formatApiDate(opensAt!),
                'closes_at': closesAt == null
                    ? null
                    : _formatApiDate(closesAt!),
              });
            },
            child: const Text('Simpan'),
          ),
        ],
      ),
    ),
  );
  final result = await Navigator.of(context, rootNavigator: true).push(route);
  await route.completed;
  title.dispose();
  instructions.dispose();
  return result;
}

class TeacherEvaluationDetailPage extends StatefulWidget {
  const TeacherEvaluationDetailPage({
    super.key,
    required this.api,
    required this.evaluationId,
    required this.onSessionInvalid,
  });
  final TeacherWorkspaceApi api;
  final Object evaluationId;
  final VoidCallback onSessionInvalid;
  @override
  State<TeacherEvaluationDetailPage> createState() =>
      _TeacherEvaluationDetailPageState();
}

class _TeacherEvaluationDetailPageState
    extends State<TeacherEvaluationDetailPage> {
  late Future<Map<String, dynamic>> _future;
  bool _busy = false;
  static const _imagePicker = MethodChannel('akseskelas/document_picker');
  @override
  void initState() {
    super.initState();
    _future = _load();
  }

  String get _id => widget.evaluationId.toString();
  Future<Map<String, dynamic>> _load() async {
    try {
      return await widget.api.request('GET', 'evaluations/$_id');
    } on TeacherSessionExpired {
      widget.onSessionInvalid();
      rethrow;
    }
  }

  Future<void> _refresh() async {
    setState(() => _future = _load());
    await _future;
  }

  Future<void> _act(
    String action, {
    Map<String, dynamic>? body,
    String? success,
  }) async {
    setState(() => _busy = true);
    try {
      await widget.api.request(
        action.isEmpty ? 'PATCH' : 'POST',
        action.isEmpty ? 'evaluations/$_id' : 'evaluations/$_id/$action',
        body: body,
      );
      await _refresh();
      _message(success ?? 'Perubahan tersimpan.');
    } on TeacherSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _message('$error');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  void _message(String s) {
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(s)));
    }
  }

  Future<void> _addQuestion() async {
    final result = await _questionForm(context);
    if (result == null) return;
    setState(() => _busy = true);
    try {
      await widget.api.request(
        'POST',
        'evaluations/$_id/questions',
        body: result,
      );
      await _refresh();
    } on TeacherSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _message('$error');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _editQuestion(Map<String, dynamic> question) async {
    final result = await _questionForm(context, initial: question);
    if (result == null || !mounted) return;
    setState(() => _busy = true);
    try {
      await widget.api.request(
        'PATCH',
        'evaluations/$_id/questions/${question['id']}',
        body: result,
      );
      await _refresh();
      _message('Soal diperbarui.');
    } on TeacherSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _message('$error');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _reorderQuestion(
    List<Map<String, dynamic>> questions,
    int index,
    int offset,
  ) async {
    final destination = index + offset;
    if (_busy || destination < 0 || destination >= questions.length) return;
    final reordered = [...questions];
    final moved = reordered.removeAt(index);
    reordered.insert(destination, moved);
    setState(() => _busy = true);
    try {
      await widget.api.request(
        'PATCH',
        'evaluations/$_id/questions/reorder',
        body: {
          'question_ids': reordered.map((question) => question['id']).toList(),
        },
      );
      await _refresh();
      _message('Urutan soal diperbarui.');
    } on TeacherSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _message('$error');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _editAttachmentAlt(
    Map<String, dynamic> attachment,
    Object questionId,
  ) async {
    final controller = TextEditingController(
      text: attachment['alt_text']?.toString() ?? '',
    );
    final form = GlobalKey<FormState>();
    final route = DialogRoute<String>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Ubah teks alternatif'),
        content: Form(
          key: form,
          child: TextFormField(
            controller: controller,
            minLines: 2,
            maxLines: 4,
            decoration: const InputDecoration(labelText: 'Teks alternatif'),
            validator: (text) => text == null || text.trim().length < 3
                ? 'Teks alternatif minimal 3 karakter.'
                : null,
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () {
              if (form.currentState?.validate() == true) {
                Navigator.pop(context, controller.text.trim());
              }
            },
            child: const Text('Simpan'),
          ),
        ],
      ),
    );
    final value = await Navigator.of(context, rootNavigator: true).push(route);
    await route.completed;
    controller.dispose();
    if (value == null || !mounted) return;
    setState(() => _busy = true);
    try {
      await widget.api.request(
        'PATCH',
        'evaluations/$_id/questions/$questionId/attachments/${attachment['id']}',
        body: {'alt_text': value},
      );
      await _refresh();
      _message('Teks alternatif diperbarui.');
    } on TeacherSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _message('$error');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _removeQuestionImage(
    Map<String, dynamic> attachment,
    Object questionId,
  ) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Hapus gambar soal?'),
        content: const Text('Gambar akan dilepas dari draft evaluasi.'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Hapus'),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;
    setState(() => _busy = true);
    try {
      await widget.api.request(
        'DELETE',
        'evaluations/$_id/questions/$questionId/attachments/${attachment['id']}',
      );
      await _refresh();
      _message('Gambar soal dihapus dari draft.');
    } on TeacherSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _message('$error');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _attachQuestionImage(Object questionId) async {
    final picked = await _imagePicker.invokeMapMethod<String, dynamic>(
      'pickImage',
    );
    if (picked == null) return;
    final name = picked['name']?.toString() ?? 'gambar-soal';
    final mime = picked['mime']?.toString() ?? '';
    final bytes = picked['bytes'];
    if (bytes is! Uint8List ||
        bytes.isEmpty ||
        bytes.length > 5 * 1024 * 1024) {
      _message('Gambar tidak valid atau melebihi 5 MB.');
      return;
    }
    if (!{'image/jpeg', 'image/png'}.contains(mime)) {
      _message('Pilih berkas PNG atau JPEG.');
      return;
    }
    if (!mounted) return;
    final alt = TextEditingController();
    final formKey = GlobalKey<FormState>();
    final route = DialogRoute<String>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Teks alternatif gambar'),
        content: Form(
          key: formKey,
          child: TextFormField(
            controller: alt,
            minLines: 2,
            maxLines: 4,
            decoration: const InputDecoration(
              labelText: 'Jelaskan informasi pada gambar',
            ),
            validator: (value) => value == null || value.trim().length < 3
                ? 'Teks alternatif minimal 3 karakter.'
                : null,
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () {
              if (formKey.currentState?.validate() == true) {
                Navigator.pop(context, alt.text.trim());
              }
            },
            child: const Text('Lanjutkan'),
          ),
        ],
      ),
    );
    final altText = await Navigator.of(
      context,
      rootNavigator: true,
    ).push(route);
    await route.completed;
    alt.dispose();
    if (altText == null || !mounted) return;
    final request =
        http.MultipartRequest(
            'POST',
            Uri.parse(
              '${widget.api.root}/teacher/evaluations/$_id/questions/$questionId/attachments',
            ),
          )
          ..headers.addAll({
            'Accept': 'application/json',
            'Authorization': 'Bearer ${widget.api.token}',
          })
          ..fields['alt_text'] = altText
          ..files.add(
            http.MultipartFile.fromBytes('file', bytes, filename: name),
          );
    try {
      final streamed = await widget.api.client
          .send(request)
          .timeout(const Duration(seconds: 35));
      if (streamed.statusCode == 401) {
        widget.onSessionInvalid();
        return;
      }
      final response = await http.Response.fromStream(streamed);
      Map<String, dynamic> body;
      try {
        body = jsonDecode(response.body) as Map<String, dynamic>;
      } on FormatException {
        body = {};
      }
      if (response.statusCode < 200 || response.statusCode >= 300) {
        throw Exception(
          body['message']?.toString() ??
              'Unggah gambar soal gagal (${response.statusCode}).',
        );
      }
      await _refresh();
      _message('Gambar soal tersimpan.');
    } catch (error) {
      _message('$error');
    }
  }

  Future<void> _removeQuestion(Object id) async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Hapus soal dari draft?'),
        content: const Text(
          'Soal akan dikeluarkan dari susunan draft melalui server.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Hapus'),
          ),
        ],
      ),
    );
    if (confirm != true) return;
    try {
      await widget.api.request('DELETE', 'evaluations/$_id/questions/$id');
      await _refresh();
    } on TeacherSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _message('$error');
    }
  }

  Future<void> _edit() async {
    final data = await _future;
    final list = await widget.api.request(
      'GET',
      'evaluations',
      query: {'per_page': 1},
    );
    final mappings = teacherItems(list['mappings']);
    if (mappings.isEmpty) {
      _message('Tidak ada penugasan aktif untuk mengubah draft.');
      return;
    }
    if (!mounted) return;
    final body = await _evaluationForm(
      context,
      mappings: mappings,
      initial: data,
    );
    if (body != null) await _act('', body: body);
  }

  Future<void> _publishConfirm() async {
    final yes = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Terbitkan evaluasi?'),
        content: const Text(
          'Pastikan soal dan jadwal evaluasi sudah ditinjau. Aksi ini menggunakan aturan publikasi server.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Terbitkan'),
          ),
        ],
      ),
    );
    if (yes == true) await _act('publish', success: 'Evaluasi diterbitkan.');
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: const Text('Detail Evaluasi'),
      actions: [
        IconButton(
          tooltip: 'Muat ulang',
          onPressed: _refresh,
          icon: const AppIcon(name: AppIconName.refresh),
        ),
      ],
    ),
    body: FutureBuilder<Map<String, dynamic>>(
      future: _future,
      builder: (context, snapshot) {
        if (snapshot.connectionState != ConnectionState.done) {
          return const Center(child: CircularProgressIndicator());
        }
        if (snapshot.hasError) {
          return _EvalError(
            message: snapshot.error.toString(),
            retry: _refresh,
          );
        }
        final data = snapshot.data ?? {};
        final questions = teacherItems(data['questions']);
        final perms = data['permissions'] is Map
            ? data['permissions'] as Map
            : const {};
        final draft = data['status'] == 'draft';
        return ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Text(
              data['title']?.toString() ?? 'Evaluasi',
              style: Theme.of(context).textTheme.headlineSmall
                  ?.copyWith(fontWeight: FontWeight.w700),
            ),
            Text(
              '${data['class']?['name'] ?? 'Kelas'} · ${data['subject']?['name'] ?? 'Mata pelajaran'} · ${data['status'] ?? '—'}',
            ),
            if ((data['instructions']?.toString() ?? '').isNotEmpty)
              Padding(
                padding: const EdgeInsets.only(top: 12),
                child: Text(data['instructions'].toString()),
              ),
            if (draft && perms['can_edit'] == true)
              Wrap(
                spacing: 8,
                children: [
                  OutlinedButton(
                    onPressed: _busy ? null : _edit,
                    child: const Text('Ubah draft'),
                  ),
                  FilledButton.icon(
                    onPressed: _busy ? null : _addQuestion,
                    icon: const Icon(Icons.add),
                    label: const Text('Tambah soal'),
                  ),
                  if (perms['can_publish'] == true)
                    FilledButton(
                      onPressed: _busy ? null : _publishConfirm,
                      child: const Text('Terbitkan'),
                    ),
                ],
              ),
            if (!draft && data['status'] != 'archived')
              OutlinedButton(
                onPressed: _busy
                    ? null
                    : () => _act('archive', success: 'Evaluasi diarsipkan.'),
                child: const Text('Arsipkan evaluasi'),
              ),
            const SizedBox(height: 12),
            Text(
              'Soal · ${questions.length}',
              style: Theme.of(context).textTheme.titleLarge,
            ),
            if (questions.isEmpty)
              const Padding(
                padding: EdgeInsets.all(16),
                child: Text(
                  'Belum ada soal. Tambahkan soal sebelum publikasi.',
                ),
              ),
            for (final q in questions)
              Card(
                child: ListTile(
                  title: Text(
                    '${q['position'] ?? ''}. ${q['prompt']?.toString().isNotEmpty == true ? q['prompt'] : 'Soal tanpa teks'}',
                  ),
                  subtitle: Text(
                    '${q['type']} · ${q['max_points'] ?? '—'} poin',
                  ),
                  onTap: draft ? () => _editQuestion(q) : null,
                  trailing: draft
                      ? PopupMenuButton<String>(
                          tooltip: 'Aksi soal',
                          onSelected: (action) {
                            if (_busy) return;
                            if (action == 'image') {
                              _attachQuestionImage(q['id']);
                            }
                            if (action == 'edit') _editQuestion(q);
                            if (action == 'up') {
                              _reorderQuestion(
                                questions,
                                questions.indexOf(q),
                                -1,
                              );
                            }
                            if (action == 'down') {
                              _reorderQuestion(
                                questions,
                                questions.indexOf(q),
                                1,
                              );
                            }
                            if (action == 'delete') _removeQuestion(q['id']);
                            for (final attachment in teacherItems(
                              q['attachments'],
                            )) {
                              if (action == 'alt-${attachment['id']}') {
                                _editAttachmentAlt(attachment, q['id']);
                              }
                              if (action ==
                                  'remove-image-${attachment['id']}') {
                                _removeQuestionImage(attachment, q['id']);
                              }
                            }
                          },
                          itemBuilder: (context) => [
                            const PopupMenuItem(
                              value: 'edit',
                              child: Text('Ubah soal'),
                            ),
                            if (questions.indexOf(q) > 0)
                              const PopupMenuItem(
                                value: 'up',
                                child: Text('Naikkan soal'),
                              ),
                            if (questions.indexOf(q) < questions.length - 1)
                              const PopupMenuItem(
                                value: 'down',
                                child: Text('Turunkan soal'),
                              ),
                            const PopupMenuItem(
                              value: 'image',
                              child: Text('Tambah gambar'),
                            ),
                            for (final attachment in teacherItems(
                              q['attachments'],
                            )) ...[
                              PopupMenuItem(
                                value: 'alt-${attachment['id']}',
                                child: Text(
                                  'Ubah teks alternatif · ${attachment['original_name'] ?? 'gambar'}',
                                ),
                              ),
                              PopupMenuItem(
                                value: 'remove-image-${attachment['id']}',
                                child: Text(
                                  'Hapus gambar · ${attachment['original_name'] ?? 'gambar'}',
                                ),
                              ),
                            ],
                            const PopupMenuItem(
                              value: 'delete',
                              child: Text('Hapus soal'),
                            ),
                          ],
                          child: const Icon(Icons.more_vert),
                        )
                      : null,
                ),
              ),
            const SizedBox(height: 20),
            OutlinedButton.icon(
              onPressed: () => Navigator.push(
                context,
                MaterialPageRoute<void>(
                  builder: (_) => TeacherSubmissionsPage(
                    api: widget.api,
                    evaluationId: _id,
                    title: data['title']?.toString() ?? 'Evaluasi',
                    onSessionInvalid: widget.onSessionInvalid,
                  ),
                ),
              ),
              icon: const AppIcon(name: AppIconName.users),
              label: const Text('Kiriman siswa dan penilaian'),
            ),
          ],
        );
      },
    ),
  );
}

Future<Map<String, dynamic>?> _questionForm(
  BuildContext context, {
  Map<String, dynamic>? initial,
}) async {
  final form = GlobalKey<FormState>();
  final prompt = TextEditingController(
    text: initial?['prompt']?.toString() ?? '',
  );
  final points = TextEditingController(
    text: initial?['max_points']?.toString() ?? '1',
  );
  final initialOptions = teacherItems(initial?['options']);
  final options = List.generate(
    4,
    (index) => TextEditingController(
      text: index < initialOptions.length
          ? initialOptions[index]['label']?.toString() ?? ''
          : '',
    ),
  );
  var type = initial?['type']?.toString() ?? 'multiple_choice';
  var correct = initialOptions.indexWhere(
    (option) => option['is_correct'] == true,
  );
  if (correct < 0) correct = 0;
  final route = DialogRoute<Map<String, dynamic>>(
    context: context,
    builder: (context) => StatefulBuilder(
      builder: (context, setState) => AlertDialog(
        title: Text(initial == null ? 'Tambah soal' : 'Ubah soal'),
        content: Form(
          key: form,
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                DropdownButtonFormField<String>(
                  initialValue: type,
                  decoration: const InputDecoration(labelText: 'Jenis soal'),
                  items: const [
                    DropdownMenuItem(
                      value: 'multiple_choice',
                      child: Text('Pilihan ganda'),
                    ),
                    DropdownMenuItem(
                      value: 'true_false',
                      child: Text('Benar / salah'),
                    ),
                    DropdownMenuItem(
                      value: 'short_answer',
                      child: Text('Jawaban singkat'),
                    ),
                  ],
                  onChanged: initial == null
                      ? (value) {
                          if (value != null) setState(() => type = value);
                        }
                      : null,
                ),
                TextFormField(
                  controller: prompt,
                  maxLines: 3,
                  decoration: const InputDecoration(labelText: 'Pertanyaan'),
                  validator: (value) => value == null || value.trim().isEmpty
                      ? 'Pertanyaan wajib diisi'
                      : null,
                ),
                TextFormField(
                  controller: points,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(
                    labelText: 'Nilai maksimum',
                  ),
                  validator: (value) {
                    final score = double.tryParse(value ?? '');
                    return score == null || score <= 0
                        ? 'Masukkan nilai lebih dari 0'
                        : null;
                  },
                ),
                if (type != 'short_answer')
                  RadioGroup<int>(
                    groupValue: correct,
                    onChanged: (value) {
                      if (value != null) setState(() => correct = value);
                    },
                    child: Column(
                      children: [
                        for (var i = 0; i < (type == 'true_false' ? 2 : 4); i++)
                          TextFormField(
                            controller: options[i],
                            decoration: InputDecoration(
                              labelText: type == 'true_false'
                                  ? (i == 0 ? 'Benar' : 'Salah')
                                  : 'Pilihan ${i + 1}',
                              suffixIcon: Radio<int>(value: i),
                            ),
                            validator: (value) =>
                                type == 'true_false' ||
                                    (value != null && value.trim().isNotEmpty)
                                ? null
                                : 'Pilihan wajib diisi',
                          ),
                        const SizedBox(height: 6),
                        const Text('Pilih radio pada jawaban yang benar.'),
                      ],
                    ),
                  ),
              ],
            ),
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () {
              if (form.currentState?.validate() != true) return;
              final body = <String, dynamic>{
                'type': type,
                'prompt': prompt.text.trim(),
                'max_points': double.parse(points.text),
                'is_required': true,
              };
              if (type != 'short_answer') {
                body['options'] = [
                  for (var i = 0; i < (type == 'true_false' ? 2 : 4); i++)
                    {
                      'label': type == 'true_false'
                          ? (i == 0 ? 'Benar' : 'Salah')
                          : options[i].text.trim(),
                      'is_correct': i == correct,
                    },
                ];
              }
              Navigator.pop(context, body);
            },
            child: Text(initial == null ? 'Simpan soal' : 'Simpan perubahan'),
          ),
        ],
      ),
    ),
  );
  final result = await Navigator.of(context, rootNavigator: true).push(route);
  await route.completed;
  prompt.dispose();
  points.dispose();
  for (final c in options) {
    c.dispose();
  }
  return result;
}

class TeacherSubmissionsPage extends StatefulWidget {
  const TeacherSubmissionsPage({
    super.key,
    required this.api,
    required this.evaluationId,
    required this.title,
    required this.onSessionInvalid,
  });
  final TeacherWorkspaceApi api;
  final String evaluationId;
  final String title;
  final VoidCallback onSessionInvalid;
  @override
  State<TeacherSubmissionsPage> createState() => _TeacherSubmissionsPageState();
}

class _TeacherSubmissionsPageState extends State<TeacherSubmissionsPage> {
  late Future<Map<String, dynamic>> _future;
  final Set<int> _selected = {};
  bool _busy = false;
  @override
  void initState() {
    super.initState();
    _future = _load();
  }

  Future<Map<String, dynamic>> _load() async {
    try {
      return await widget.api.request(
        'GET',
        'evaluations/${widget.evaluationId}/submissions',
        query: {'per_page': 100},
      );
    } on TeacherSessionExpired {
      widget.onSessionInvalid();
      rethrow;
    }
  }

  Future<void> _refresh() async {
    setState(() => _future = _load());
    await _future;
  }

  void _msg(String v) {
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(v)));
    }
  }

  Future<void> _publishSelected() async {
    if (_selected.isEmpty) {
      _msg('Pilih kiriman yang sudah siap diterbitkan.');
      return;
    }
    final yes = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Terbitkan hasil terpilih?'),
        content: Text(
          '${_selected.length} hasil akan dikirim melalui aturan publikasi server.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Terbitkan'),
          ),
        ],
      ),
    );
    if (yes != true) return;
    setState(() => _busy = true);
    try {
      final result = await widget.api.request(
        'POST',
        'evaluations/${widget.evaluationId}/results/publish',
        body: {'confirmed': true, 'attempt_ids': _selected.toList()},
      );
      _msg(result['message']?.toString() ?? 'Publikasi diproses.');
      _selected.clear();
      await _refresh();
    } on TeacherSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _msg('$error');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: Text(
        'Kiriman · ${widget.title}',
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
      ),
      actions: [
        IconButton(
          tooltip: 'Terbitkan hasil terpilih',
          onPressed: _busy ? null : _publishSelected,
          icon: const AppIcon(name: AppIconName.check),
        ),
      ],
    ),
    body: FutureBuilder<Map<String, dynamic>>(
      future: _future,
      builder: (context, snapshot) {
        if (snapshot.connectionState != ConnectionState.done) {
          return const Center(child: CircularProgressIndicator());
        }
        if (snapshot.hasError) {
          return _EvalError(
            message: snapshot.error.toString(),
            retry: _refresh,
          );
        }
        final items = teacherItems(snapshot.data?['items']);
        final summary = snapshot.data?['summary'] as Map? ?? const {};
        return RefreshIndicator(
          onRefresh: _refresh,
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Text(
                'Menunggu penilaian: ${summary['pending_manual'] ?? summary['pending_manual_count'] ?? '—'} · Sudah terbit: ${summary['published'] ?? '—'}',
              ),
              if (items.isEmpty)
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 32),
                  child: Center(
                    child: Text('Belum ada kiriman yang dikumpulkan.'),
                  ),
                ),
              for (final item in items)
                Card(
                  child: Row(
                    children: [
                      Expanded(
                        child: CheckboxListTile(
                          value: _selected.contains(
                            int.tryParse('${item['id']}'),
                          ),
                          onChanged: item['publication_status'] == 'published'
                              ? null
                              : (value) => setState(() {
                                  final id = int.tryParse('${item['id']}');
                                  if (id != null) {
                                    value == true
                                        ? _selected.add(id)
                                        : _selected.remove(id);
                                  }
                                }),
                          title: Text(
                            item['student']?['name']?.toString() ?? 'Siswa',
                          ),
                          subtitle: Text(
                            'Status nilai: ${item['grading_status'] ?? '—'} · ${item['earned_points'] ?? '—'} / ${item['maximum_points'] ?? '—'} · ${item['publication_status'] ?? 'unpublished'}',
                          ),
                          controlAffinity: ListTileControlAffinity.leading,
                          activeColor: AksesKelasColors.brand,
                        ),
                      ),
                      IconButton(
                        tooltip: 'Buka penilaian',
                        onPressed: item['id'] == null
                            ? null
                            : () => Navigator.push(
                                context,
                                MaterialPageRoute<void>(
                                  builder: (_) => TeacherSubmissionDetailPage(
                                    api: widget.api,
                                    evaluationId: widget.evaluationId,
                                    attemptId: item['id'],
                                    onSessionInvalid: widget.onSessionInvalid,
                                  ),
                                ),
                              ).then((_) => _refresh()),
                        icon: const AppIcon(name: AppIconName.arrowRight),
                      ),
                      const SizedBox(width: 8),
                    ],
                  ),
                ),
            ],
          ),
        );
      },
    ),
  );
}

class TeacherSubmissionDetailPage extends StatefulWidget {
  const TeacherSubmissionDetailPage({
    super.key,
    required this.api,
    required this.evaluationId,
    required this.attemptId,
    required this.onSessionInvalid,
  });
  final TeacherWorkspaceApi api;
  final Object evaluationId;
  final Object attemptId;
  final VoidCallback onSessionInvalid;
  @override
  State<TeacherSubmissionDetailPage> createState() =>
      _TeacherSubmissionDetailPageState();
}

class _TeacherSubmissionDetailPageState
    extends State<TeacherSubmissionDetailPage> {
  late Future<Map<String, dynamic>> _future;
  bool _busy = false;
  @override
  void initState() {
    super.initState();
    _future = _load();
  }

  Future<Map<String, dynamic>> _load() async {
    try {
      return await widget.api.request(
        'GET',
        'evaluations/${widget.evaluationId}/submissions/${widget.attemptId}',
      );
    } on TeacherSessionExpired {
      widget.onSessionInvalid();
      rethrow;
    }
  }

  Future<void> _refresh() async {
    setState(() => _future = _load());
    await _future;
  }

  void _msg(String s) {
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(s)));
    }
  }

  Future<void> _grade(Map<String, dynamic> question) async {
    final form = GlobalKey<FormState>();
    final answer = TextEditingController(
      text: question['points_awarded']?.toString() ?? '',
    );
    final feedback = TextEditingController(
      text: question['teacher_feedback']?.toString() ?? '',
    );
    final body = await showDialog<Map<String, String>>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Nilai jawaban singkat'),
        content: Form(
          key: form,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextFormField(
                controller: answer,
                keyboardType: TextInputType.number,
                decoration: InputDecoration(
                  labelText: 'Nilai maksimum ${question['max_points'] ?? '—'}',
                ),
                validator: (v) {
                  final n = double.tryParse(v ?? '');
                  return n == null ||
                          n < 0 ||
                          n >
                              (double.tryParse('${question['max_points']}') ??
                                  0)
                      ? 'Nilai di luar rentang'
                      : null;
                },
              ),
              TextFormField(
                controller: feedback,
                maxLines: 3,
                decoration: const InputDecoration(labelText: 'Umpan balik'),
              ),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () {
              if (form.currentState?.validate() == true) {
                Navigator.pop(context, {
                  'points': answer.text,
                  'feedback': feedback.text,
                });
              }
            },
            child: const Text('Simpan'),
          ),
        ],
      ),
    );
    answer.dispose();
    feedback.dispose();
    if (body == null) return;
    try {
      await widget.api.request(
        'PATCH',
        'evaluations/${widget.evaluationId}/submissions/${widget.attemptId}/answers/${question['id']}',
        body: {'points': body['points'], 'feedback': body['feedback']},
      );
      await _refresh();
    } on TeacherSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _msg('$error');
    }
  }

  Future<void> _initializeObjectiveGrades() async {
    if (_busy) return;
    setState(() => _busy = true);
    try {
      await widget.api.request(
        'POST',
        'evaluations/${widget.evaluationId}/submissions/${widget.attemptId}/initialize-objective-grades',
      );
      await _refresh();
      _msg('Nilai otomatis untuk soal objektif diperbarui.');
    } on TeacherSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _msg('$error');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _publish() async {
    final yes = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Terbitkan hasil siswa?'),
        content: const Text(
          'Nilai dan umpan balik akan terlihat oleh siswa sesuai kebijakan server.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Terbitkan'),
          ),
        ],
      ),
    );
    if (yes != true) return;
    setState(() => _busy = true);
    try {
      await widget.api.request(
        'POST',
        'evaluations/${widget.evaluationId}/submissions/${widget.attemptId}/publish',
        body: {'confirmed': true},
      );
      await _refresh();
      _msg('Hasil siswa diterbitkan.');
    } on TeacherSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _msg('$error');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Detail Kiriman')),
    body: FutureBuilder<Map<String, dynamic>>(
      future: _future,
      builder: (context, snapshot) {
        if (snapshot.connectionState != ConnectionState.done) {
          return const Center(child: CircularProgressIndicator());
        }
        if (snapshot.hasError) {
          return _EvalError(
            message: snapshot.error.toString(),
            retry: _refresh,
          );
        }
        final data = snapshot.data ?? {};
        final submission = data['submission'] as Map? ?? const {};
        final questions = teacherItems(data['questions']);
        return ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Text(
              submission['student']?['name']?.toString() ?? 'Siswa',
              style: Theme.of(context).textTheme.headlineSmall,
            ),
            Text(
              'Status penilaian: ${submission['grading_status'] ?? '—'} · Hasil: ${submission['publication_status'] ?? 'unpublished'}',
            ),
            Text(
              'Nilai: ${submission['earned_points'] ?? '—'} / ${submission['maximum_points'] ?? '—'}',
            ),
            if (submission['publication_status'] != 'published')
              Align(
                alignment: Alignment.centerLeft,
                child: OutlinedButton(
                  onPressed: _busy ? null : _initializeObjectiveGrades,
                  child: const Text('Perbarui nilai soal objektif'),
                ),
              ),
            for (final question in questions)
              Card(
                margin: const EdgeInsets.only(top: 10),
                child: Padding(
                  padding: const EdgeInsets.all(14),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(question['prompt']?.toString() ?? 'Soal'),
                      const SizedBox(height: 8),
                      Text(
                        'Jawaban: ${question['student_response']?['selected_option'] ?? question['student_response']?['answer_text'] ?? 'Tidak ada jawaban'}',
                      ),
                      Text(
                        'Nilai: ${question['points_awarded'] ?? 'Belum dinilai'} / ${question['max_points'] ?? '—'}',
                      ),
                      if (question['type'] == 'short_answer')
                        Align(
                          alignment: Alignment.centerRight,
                          child: TextButton(
                            onPressed: () => _grade(question),
                            child: const Text('Nilai dan beri umpan balik'),
                          ),
                        ),
                      if (question['teacher_feedback'] != null &&
                          question['teacher_feedback'].toString().isNotEmpty)
                        Text('Umpan balik: ${question['teacher_feedback']}'),
                    ],
                  ),
                ),
              ),
            if (submission['publication_status'] != 'published')
              Padding(
                padding: const EdgeInsets.only(top: 12),
                child: FilledButton(
                  onPressed: _busy ? null : _publish,
                  child: const Text('Terbitkan hasil siswa'),
                ),
              ),
          ],
        );
      },
    ),
  );
}

class _EvalError extends StatelessWidget {
  const _EvalError({required this.message, required this.retry});
  final String message;
  final Future<void> Function() retry;
  @override
  Widget build(BuildContext context) => Center(
    child: Padding(
      padding: const EdgeInsets.all(24),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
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

String _formatApiDate(DateTime value) {
  String two(int number) => number.toString().padLeft(2, '0');
  return '${value.year}-${two(value.month)}-${two(value.day)}T${two(value.hour)}:${two(value.minute)}';
}
