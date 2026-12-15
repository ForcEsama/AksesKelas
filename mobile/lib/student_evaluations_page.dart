import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:material_ui/material_ui.dart';
import 'package:http/http.dart' as http;

import 'app_icon.dart';
import 'app_theme.dart';
import 'editorial_canvas.dart';
import 'student_navigation_bar.dart';

class StudentEvaluationsPage extends StatefulWidget {
  const StudentEvaluationsPage({
    super.key,
    required this.token,
    required this.endpoint,
    required this.onHome,
    required this.onClass,
    required this.onMaterials,
    this.onProgress,
    this.onBookmarks,
    this.onNotifications,
    this.onProfile,
    this.onAccessibility,
    this.initialEvaluationId,
    this.onSessionInvalid,
    this.onLogout,
    this.client,
  });

  final String token;
  final Uri endpoint;
  final VoidCallback onHome;
  final VoidCallback onClass;
  final VoidCallback onMaterials;
  final VoidCallback? onProgress;
  final VoidCallback? onBookmarks;
  final VoidCallback? onNotifications;
  final VoidCallback? onProfile;
  final VoidCallback? onAccessibility;
  final int? initialEvaluationId;
  final Future<void> Function()? onSessionInvalid;
  final Future<void> Function()? onLogout;
  final http.Client? client;

  @override
  State<StudentEvaluationsPage> createState() => _StudentEvaluationsPageState();
}

class _StudentEvaluationsPageState extends State<StudentEvaluationsPage> {
  static const _navy = AksesKelasColors.navy;
  static const _blue = AksesKelasColors.brand;
  static const _statusLabels = {
    'upcoming': 'Akan datang',
    'available': 'Bisa dikerjakan',
    'in_progress': 'Sedang dikerjakan',
    'submitted': 'Sudah dikirim',
    'closed': 'Waktu berakhir',
    'expired': 'Kedaluwarsa',
    'archived': 'Diarsipkan',
  };
  late final http.Client _client = widget.client ?? http.Client();
  final Map<String, Timer> _timers = {};
  final Map<String, Map<String, dynamic>> _drafts = {};
  final Map<String, Future<void>> _saveChains = {};
  final Map<String, String> _saveErrors = {};
  final Set<String> _serverConfirmedAnswerIds = {};
  List<Map<String, dynamic>> _items = [];
  Map<String, dynamic>? _evaluation;
  Map<String, dynamic>? _attempt;
  Map<String, dynamic>? _result;
  String? _error;
  String _filter = '';
  int _page = 1;
  int _lastPage = 1;
  bool _loading = true;
  bool _saving = false;
  bool _submitting = false;
  bool _submissionDialogOpen = false;
  bool _navigating = false;
  bool _showResult = false;
  int _currentQuestionIndex = 0;
  int _listRequestId = 0;
  int _detailRequestId = 0;
  int _resultRequestId = 0;
  bool _sessionInvalidNotified = false;

  @override
  void initState() {
    super.initState();
    final initialId = widget.initialEvaluationId;
    if (initialId != null && initialId > 0) {
      _openDetail({'id': initialId});
    } else {
      _loadList();
    }
  }

  @override
  void dispose() {
    for (final timer in _timers.values) {
      timer.cancel();
    }
    if (widget.client == null) _client.close();
    super.dispose();
  }

  Map<String, String> get _headers => {
    'Accept': 'application/json',
    'Authorization': 'Bearer ${widget.token}',
  };

  Future<Map<String, dynamic>> _request(
    Uri uri, {
    String method = 'GET',
    Map<String, dynamic>? body,
  }) async {
    try {
      final response = await switch (method) {
        'POST' =>
          _client
              .post(
                uri,
                headers: {..._headers, 'Content-Type': 'application/json'},
                body: jsonEncode(body ?? {}),
              )
              .timeout(const Duration(seconds: 15)),
        'PUT' =>
          _client
              .put(
                uri,
                headers: {..._headers, 'Content-Type': 'application/json'},
                body: jsonEncode(body ?? {}),
              )
              .timeout(const Duration(seconds: 15)),
        _ =>
          _client
              .get(uri, headers: _headers)
              .timeout(const Duration(seconds: 15)),
      };
      if (response.statusCode == 401) {
        if (mounted &&
            !_sessionInvalidNotified &&
            widget.onSessionInvalid != null) {
          _sessionInvalidNotified = true;
          await widget.onSessionInvalid!();
        }
        throw const _EvaluationRequestException(
          'Sesi Anda telah berakhir. Silakan masuk kembali.',
        );
      }
      if (response.statusCode == 403) {
        throw const _EvaluationRequestException(
          'Akun ini tidak memiliki akses siswa atau sedang tidak aktif.',
        );
      }
      if (response.statusCode == 404) {
        throw const _EvaluationRequestException(
          'Evaluasi tidak ditemukan atau tidak tersedia untuk kelas Anda.',
        );
      }
      Map<String, dynamic> decoded;
      try {
        final value = jsonDecode(response.body);
        if (value is! Map<String, dynamic>) throw const FormatException();
        decoded = value;
      } on FormatException {
        throw const _EvaluationRequestException(
          'Respons server tidak dapat dibaca.',
        );
      }
      if (response.statusCode == 409) {
        throw _EvaluationRequestException(
          decoded['message']?.toString() ?? 'Evaluasi tidak dapat dilanjutkan.',
        );
      }
      if (response.statusCode == 422) {
        throw const _EvaluationRequestException(
          'Jawaban belum sesuai. Periksa kembali isian lalu coba lagi.',
        );
      }
      if (response.statusCode < 200 || response.statusCode >= 300) {
        throw _EvaluationRequestException(
          response.statusCode >= 500
              ? 'Server mengalami kendala. Coba lagi beberapa saat.'
              : 'Permintaan tidak dapat diproses.',
        );
      }
      return decoded;
    } on TimeoutException {
      throw const _EvaluationRequestException(
        'Koneksi melewati batas waktu. Jawaban di perangkat tetap dipertahankan; coba lagi.',
      );
    } on SocketException {
      throw const _EvaluationRequestException(
        'Tidak ada koneksi. Jawaban di perangkat tetap dipertahankan; coba lagi.',
      );
    } on http.ClientException {
      throw const _EvaluationRequestException(
        'Tidak dapat terhubung ke server. Periksa koneksi lalu coba lagi.',
      );
    }
  }

  Uri _evaluationUri(int id, [String suffix = '']) => Uri.parse(
    '${widget.endpoint.toString().replaceFirst(RegExp(r'/+$'), '')}/$id$suffix',
  );

  Future<void> _loadList({bool append = false}) async {
    final requestId = ++_listRequestId;
    setState(() {
      _loading = !append;
      _error = null;
    });
    try {
      final query = <String, String>{'page': '$_page'};
      if (_filter.isNotEmpty) query['status'] = _filter;
      final uri = widget.endpoint.replace(queryParameters: query);
      final body = await _request(uri);
      final data = body['data'];
      final rows = data is Map<String, dynamic> ? data['items'] : null;
      if (rows is! List) {
        throw const FormatException('Daftar evaluasi tidak valid.');
      }
      if (!mounted || requestId != _listRequestId) return;
      final pagination = data is Map<String, dynamic>
          ? data['pagination']
          : null;
      setState(() {
        final parsed = rows.whereType<Map<String, dynamic>>().toList();
        _items = append ? [..._items, ...parsed] : parsed;
        _lastPage =
            int.tryParse(
              '${pagination is Map ? pagination['last_page'] : 1}',
            ) ??
            1;
        _loading = false;
      });
    } catch (error) {
      if (!mounted || requestId != _listRequestId) return;
      setState(() {
        _error = _message(error);
        _loading = false;
      });
    }
  }

  Future<void> _openDetail(Map<String, dynamic> item) async {
    final id = int.tryParse('${item['id']}');
    if (id == null) return;
    final requestId = ++_detailRequestId;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final body = await _request(_evaluationUri(id));
      final data = body['data'];
      if (data is! Map<String, dynamic> ||
          data['evaluation'] is! Map<String, dynamic>) {
        throw const FormatException('Detail evaluasi tidak valid.');
      }
      if (!mounted || requestId != _detailRequestId) return;
      final evaluation = data['evaluation'] as Map<String, dynamic>;
      setState(() {
        _evaluation = evaluation;
        _attempt = null;
        _serverConfirmedAnswerIds.clear();
        _loading = false;
        _syncListSummary(evaluation);
      });
    } catch (error) {
      if (!mounted || requestId != _detailRequestId) return;
      setState(() {
        _error = _message(error);
        _loading = false;
      });
    }
  }

  Future<void> _startOrResume() async {
    final id = int.tryParse('${_evaluation?['id']}');
    if (id == null) return;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final body = await _request(
        _evaluationUri(id, '/attempt'),
        method: 'POST',
      );
      final data = body['data'];
      if (data is! Map<String, dynamic> ||
          data['attempt'] is! Map<String, dynamic>) {
        throw const FormatException('Percobaan evaluasi tidak valid.');
      }
      if (!mounted) return;
      setState(() {
        _attempt = data['attempt'] as Map<String, dynamic>;
        _serverConfirmedAnswerIds
          ..clear()
          ..addAll(_confirmedAnswerIds(_attempt!));
        _evaluation = _attempt?['evaluation'] as Map<String, dynamic>?;
        _currentQuestionIndex = 0;
        _loading = false;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _error = _message(error);
        _loading = false;
      });
    }
  }

  String _message(Object error) => error is _EvaluationRequestException
      ? error.message
      : error is FormatException
      ? error.message
      : 'Evaluasi belum dapat dimuat. Coba lagi.';

  String _statusLabel(Object? status) =>
      _statusLabels[status] ?? 'Status belum tersedia';

  Set<String> _confirmedAnswerIds(Map<String, dynamic> attempt) =>
      (attempt['questions'] as List? ?? const [])
          .whereType<Map<String, dynamic>>()
          .where(_hasAnswer)
          .map((question) => '${question['id']}')
          .toSet();

  String _formatWib(Object? raw) {
    if (raw == null) return 'Belum dijadwalkan';
    final parsed = DateTime.tryParse('$raw');
    if (parsed == null) return 'Jadwal belum tersedia';
    final local = parsed.toUtc().add(const Duration(hours: 7));
    const months = [
      'Jan',
      'Feb',
      'Mar',
      'Apr',
      'Mei',
      'Jun',
      'Jul',
      'Agu',
      'Sep',
      'Okt',
      'Nov',
      'Des',
    ];
    final hour = local.hour.toString().padLeft(2, '0');
    final minute = local.minute.toString().padLeft(2, '0');
    return '${local.day} ${months[local.month - 1]} ${local.year}, $hour:$minute WIB';
  }

  void _queueAnswer(
    Map<String, dynamic> question,
    Map<String, dynamic> answer,
  ) {
    final key = '${question['id']}';
    _drafts[key] = {'question': question, 'answer': answer};
    _serverConfirmedAnswerIds.remove(key);
    _timers[key]?.cancel();
    _saveErrors.remove(key);
    if (mounted) setState(() => _saving = true);
    _timers[key] = Timer(const Duration(milliseconds: 350), () {
      _timers.remove(key);
      _saveQueued(key);
    });
  }

  Future<void> _saveQueued(String key) async {
    final draft = _drafts[key];
    final attemptId = int.tryParse('${_attempt?['id']}');
    final evaluationId = int.tryParse('${_attempt?['evaluation_id']}');
    final questionId = int.tryParse(key);
    if (draft == null ||
        attemptId == null ||
        evaluationId == null ||
        questionId == null) {
      return;
    }
    _saveErrors.remove(key);
    if (mounted) setState(() => _saving = true);
    final previous = _saveChains[key] ?? Future<void>.value();
    final chain = previous.catchError((_) {}).then((_) async {
      await _request(
        _evaluationUri(
          evaluationId,
          '/attempts/$attemptId/answers/$questionId',
        ),
        method: 'PUT',
        body: draft['answer'] as Map<String, dynamic>,
      );
    });
    _saveChains[key] = chain;
    try {
      await chain;
      if (identical(_drafts[key], draft)) {
        _drafts.remove(key);
        _saveErrors.remove(key);
        _serverConfirmedAnswerIds.add(key);
        final question = draft['question'] as Map<String, dynamic>;
        question['answer'] = draft['answer'];
      }
    } catch (error) {
      if (identical(_drafts[key], draft)) {
        _saveErrors[key] = _message(error);
      }
    }
    if (mounted) {
      setState(() {
        _saving = _drafts.keys.any(
          (draftKey) => !_saveErrors.containsKey(draftKey),
        );
      });
    }
  }

  bool _hasAnswer(Map<String, dynamic> question) {
    final answer = question['answer'] as Map<String, dynamic>? ?? const {};
    if (question['type'] == 'short_answer') {
      return '${answer['answer_text'] ?? ''}'.trim().isNotEmpty;
    }
    return answer['selected_option_id'] != null;
  }

  Future<void> _submit() async {
    if (_attempt == null ||
        _evaluation == null ||
        _submissionDialogOpen ||
        _submitting) {
      return;
    }
    final questions = (_attempt!['questions'] as List? ?? const [])
        .whereType<Map<String, dynamic>>()
        .toList();
    final answered = questions.where(_hasAnswer).length;
    final unansweredRequired = questions
        .where(
          (question) =>
              question['is_required'] == true && !_hasAnswer(question),
        )
        .toList();
    _submissionDialogOpen = true;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Periksa jawaban'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('$answered dari ${questions.length} soal telah dijawab.'),
            const SizedBox(height: 8),
            if (unansweredRequired.isNotEmpty)
              Text(
                '${unansweredRequired.length} soal wajib belum dijawab. Lengkapi sebelum mengirim.',
                style: const TextStyle(color: Color(0xff8f1d2c)),
              ),
            if (unansweredRequired.isEmpty)
              const Text('Setelah dikirim, jawaban tidak dapat diubah.'),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, false),
            child: const Text('Kembali ke soal'),
          ),
          FilledButton(
            onPressed: unansweredRequired.isNotEmpty
                ? null
                : () => Navigator.pop(dialogContext, true),
            child: const Text('Kirim evaluasi'),
          ),
        ],
      ),
    );
    _submissionDialogOpen = false;
    if (!mounted || confirmed != true) return;
    setState(() {
      _submitting = true;
      _error = null;
    });
    for (final key in _timers.keys.toList()) {
      _timers.remove(key)?.cancel();
      if (_drafts.containsKey(key)) _saveQueued(key);
    }
    await Future.wait(
      _saveChains.values.map((future) => future.catchError((_) {})),
    );
    if (!mounted) return;
    if (_saveErrors.isNotEmpty || _drafts.isNotEmpty) {
      if (mounted) {
        setState(() {
          _error = 'Ada jawaban yang belum tersimpan. Periksa koneksi lalu coba kembali.';
          _submitting = false;
        });
      }
      return;
    }
    try {
      final evaluationId = int.parse('${_attempt!['evaluation_id']}');
      final attemptId = int.parse('${_attempt!['id']}');
      final result = await _request(
        _evaluationUri(evaluationId, '/attempts/$attemptId/submit'),
        method: 'POST',
      );
      if (!mounted) return;
      final submittedAttempt =
          result['data']?['attempt'] as Map<String, dynamic>?;
      final updatedEvaluation =
          submittedAttempt?['evaluation'] as Map<String, dynamic>?;
      setState(() {
        _attempt = submittedAttempt;
        _serverConfirmedAnswerIds
          ..clear()
          ..addAll(
            submittedAttempt == null
                ? const <String>{}
                : _confirmedAnswerIds(submittedAttempt),
          );
        if (updatedEvaluation != null) {
          _evaluation = updatedEvaluation;
          _syncListSummary(updatedEvaluation);
        }
        _submitting = false;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _error = _message(error);
        _submitting = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    backgroundColor: AksesKelasColors.paperOf(context),
    appBar: AppBar(
      backgroundColor: AksesKelasColors.surfaceOf(context),
      foregroundColor: AksesKelasColors.navyOf(context),
      title: Text(
        _showResult
            ? 'Hasil evaluasi'
            : _attempt != null
            ? 'Mengerjakan evaluasi'
            : _evaluation != null
            ? 'Detail evaluasi'
            : 'Tugas & Evaluasi',
      ),
      leading: IconButton(
        tooltip: 'Kembali',
        onPressed: _showResult
            ? _returnFromResult
            : _attempt != null
            ? () => setState(() => _attempt = null)
            : _evaluation != null
            ? () {
                if (widget.initialEvaluationId != null &&
                    Navigator.of(context).canPop()) {
                  Navigator.of(context).maybePop();
                } else {
                  setState(() => _evaluation = null);
                }
              }
            : Navigator.of(context).canPop()
            ? () => Navigator.of(context).maybePop()
            : null,
        icon: const AppIcon(name: AppIconName.arrowLeft),
      ),
    ),
    body: EditorialAnimatedCanvas(
      child: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
          ? _errorView()
          : _showResult
          ? _resultView()
          : _attempt != null
          ? _attemptView()
          : _evaluation != null
          ? _detailView()
          : _listView(),
    ),
    bottomNavigationBar: StudentNavigationBar(
      selectedSection: StudentNavigationSection.evaluations,
      onHome: () => unawaited(_navigateAfterSaving(widget.onHome)),
      onClass: () => unawaited(_navigateAfterSaving(widget.onClass)),
      onMaterials: () => unawaited(_navigateAfterSaving(widget.onMaterials)),
      onProgress: widget.onProgress == null
          ? null
          : () => unawaited(_navigateAfterSaving(widget.onProgress!)),
      onBookmarks: widget.onBookmarks == null
          ? null
          : () => unawaited(_navigateAfterSaving(widget.onBookmarks!)),
      onNotifications: widget.onNotifications == null
          ? null
          : () => unawaited(_navigateAfterSaving(widget.onNotifications!)),
      onProfile: widget.onProfile == null
          ? null
          : () => unawaited(_navigateAfterSaving(widget.onProfile!)),
      onAccessibility: widget.onAccessibility == null
          ? null
          : () => unawaited(_navigateAfterSaving(widget.onAccessibility!)),
      onEvaluations: null,
      onLogout: widget.onLogout == null ? null : _logoutAfterSaving,
    ),
  );

  Widget _errorView() => Center(
    child: Padding(
      padding: const EdgeInsets.all(24),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          const AppIcon(
            name: AppIconName.alert,
            color: Color(0xff9b2636),
            size: 28,
          ),
          const SizedBox(height: 12),
          Text(
            _error!,
            textAlign: TextAlign.center,
            style: const TextStyle(color: _navy),
          ),
          const SizedBox(height: 16),
          OutlinedButton.icon(
            onPressed: _showResult
                ? _loadResult
                : _evaluation != null
                ? _loadDetailAgain
                : _loadList,
            icon: const AppIcon(name: AppIconName.refresh),
            label: const Text('Coba lagi'),
          ),
        ],
      ),
    ),
  );

  Future<void> _loadDetailAgain() async {
    final item = _evaluation;
    if (item != null) await _openDetail(item);
  }

  Future<void> _loadResult() async {
    final evaluationId = int.tryParse('${_evaluation?['id']}');
    if (evaluationId == null) return;
    final requestId = ++_resultRequestId;
    setState(() {
      _loading = true;
      _error = null;
      _showResult = true;
    });
    try {
      final body = await _request(_evaluationUri(evaluationId, '/result'));
      final data = body['data'];
      if (!mounted || requestId != _resultRequestId) return;
      setState(() {
        _result = data is Map<String, dynamic> ? data : null;
        _loading = false;
      });
    } catch (error) {
      if (!mounted || requestId != _resultRequestId) return;
      setState(() {
        _error = _message(error);
        _loading = false;
      });
    }
  }

  void _syncListSummary(Map<String, dynamic> summary) {
    final id = summary['id'];
    if (id == null) return;
    _items = _items
        .map((item) => '${item['id']}' == '$id' ? {...item, ...summary} : item)
        .toList();
  }

  Future<void> _returnFromResult() async {
    final evaluation = _evaluation;
    _resultRequestId++;
    setState(() {
      _showResult = false;
      _result = null;
      _error = null;
    });
    if (evaluation != null) await _openDetail(evaluation);
  }

  Future<bool> _flushBeforeLeaving() async {
    if (_submitting) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Evaluasi sedang dikirim. Tunggu hingga selesai.'),
        ),
      );
      return false;
    }
    if (_attempt?['status'] != 'in_progress') return true;

    setState(() => _navigating = true);
    for (final key in _timers.keys.toList()) {
      _timers.remove(key)?.cancel();
      if (_drafts.containsKey(key)) _saveQueued(key);
    }
    await Future.wait(
      _saveChains.values.map((future) => future.catchError((_) {})),
    );
    if (!mounted) return false;

    final saved = _drafts.isEmpty && _saveErrors.isEmpty;
    setState(() => _navigating = false);
    if (!saved) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text(
            'Jawaban belum tersimpan. Coba simpan lagi sebelum berpindah.',
          ),
        ),
      );
    }
    return saved;
  }

  Future<void> _navigateAfterSaving(VoidCallback action) async {
    if (await _flushBeforeLeaving()) action();
  }

  Future<void> _logoutAfterSaving() async {
    if (await _flushBeforeLeaving()) await widget.onLogout?.call();
  }

  Widget _listView() {
    return RefreshIndicator(
      onRefresh: () {
        _page = 1;
        return _loadList();
      },
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
        children: [
          DropdownButtonFormField<String>(
            initialValue: _filter,
            decoration: const InputDecoration(labelText: 'Filter status'),
            items: const [
              DropdownMenuItem(value: '', child: Text('Semua status')),
              DropdownMenuItem(
                value: 'available',
                child: Text('Bisa dikerjakan'),
              ),
              DropdownMenuItem(
                value: 'in_progress',
                child: Text('Sedang dikerjakan'),
              ),
              DropdownMenuItem(
                value: 'submitted',
                child: Text('Sudah dikirim'),
              ),
              DropdownMenuItem(value: 'upcoming', child: Text('Akan datang')),
              DropdownMenuItem(value: 'closed', child: Text('Waktu berakhir')),
              DropdownMenuItem(value: 'expired', child: Text('Kedaluwarsa')),
              DropdownMenuItem(value: 'archived', child: Text('Diarsipkan')),
            ],
            onChanged: (value) {
              _filter = value ?? '';
              _page = 1;
              _items = [];
              _loadList();
            },
          ),
          const SizedBox(height: 16),
          if (_items.isEmpty)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 40),
              child: Column(
                children: [
                  AppIcon(
                    name: AppIconName.assignments,
                    color: _blue,
                    size: 34,
                  ),
                  SizedBox(height: 12),
                  Text(
                    'Belum ada evaluasi',
                    style: TextStyle(fontWeight: FontWeight.w700, color: _navy),
                  ),
                  SizedBox(height: 6),
                  Text(
                    'Evaluasi untuk kelas aktif Anda akan muncul di sini.',
                    textAlign: TextAlign.center,
                  ),
                ],
              ),
            ),
          for (final item in _items)
            Card(
              elevation: 0,
              color: AksesKelasColors.surfaceOf(context),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(14),
                side: BorderSide(color: AksesKelasColors.lineOf(context)),
              ),
              child: ListTile(
                minVerticalPadding: 14,
                title: Text(
                  '${item['title'] ?? 'Evaluasi'}',
                  style: TextStyle(
                    fontWeight: FontWeight.w700,
                    color: AksesKelasColors.navyOf(context),
                  ),
                ),
                subtitle: Padding(
                  padding: const EdgeInsets.only(top: 6),
                  child: Text(
                    '${item['subject']?['name'] ?? 'Mata pelajaran belum tersedia'} · ${item['class']?['name'] ?? 'Kelas belum tersedia'}\nGuru: ${item['teacher']?['name'] ?? 'Belum tersedia'} · ${item['question_count'] ?? '—'} soal · ${item['maximum_points'] ?? '—'} poin\n${_statusLabel(item['student_status'])}\nMulai ${_formatWib(item['opens_at'])} · Batas ${_formatWib(item['closes_at'])}',
                    style: const TextStyle(height: 1.5),
                  ),
                ),
                trailing: const AppIcon(
                  name: AppIconName.arrowRight,
                  color: _blue,
                ),
                onTap: () => _openDetail(item),
              ),
            ),
          if (_page < _lastPage)
            OutlinedButton.icon(
              onPressed: _loading
                  ? null
                  : () {
                      setState(() => _page++);
                      _loadList(append: true);
                    },
              icon: const AppIcon(name: AppIconName.arrowDown),
              label: const Text('Muat evaluasi berikutnya'),
            ),
        ],
      ),
    );
  }

  Widget _detailView() {
    final item = _evaluation!;
    final canEnter = item['can_start'] == true || item['can_resume'] == true;
    final hasSubmittedAttempt = item['attempt']?['submitted_at'] != null;
    final statusCode = '${item['student_status'] ?? ''}';
    final statusLabel = _statusLabel(item['student_status']);

    final surface = AksesKelasColors.surfaceOf(context);
    final paper = AksesKelasColors.paperOf(context);
    final line = AksesKelasColors.lineOf(context);
    final navy = AksesKelasColors.navyOf(context);
    final ink = AksesKelasColors.inkOf(context);
    final muted = AksesKelasColors.mutedOf(context);
    final brand = AksesKelasColors.brandOf(context);
    final brandSoft = AksesKelasColors.brandSoftOf(context);
    final tealDark = AksesKelasColors.tealDarkOf(context);

    final (statusBg, statusFg) = switch (statusCode) {
      'available' || 'in_progress' => (brandSoft, brand),
      'submitted' => (
        AksesKelasColors.successSoftOf(context),
        AksesKelasColors.successOf(context),
      ),
      'upcoming' => (
        AksesKelasColors.warningSoftOf(context),
        AksesKelasColors.warningOf(context),
      ),
      'closed' || 'expired' || 'archived' => (
        AksesKelasColors.errorSurfaceOf(context),
        AksesKelasColors.errorTextOf(context),
      ),
      _ => (paper, muted),
    };

    final subjectName =
        '${item['subject']?['name'] ?? 'Mata pelajaran'}'.toUpperCase();
    final className = '${item['class']?['name'] ?? ''}'.trim();
    final kicker = className.isNotEmpty
        ? '$subjectName · $className'
        : subjectName;
    final opensFormatted = _formatWib(item['opens_at']);
    final closesFormatted = _formatWib(item['closes_at']);

    return ListView(
      padding: const EdgeInsets.fromLTRB(18, 16, 18, 28),
      children: [
        EditorialFadeSlide(
          child: Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              color: surface,
              borderRadius: BorderRadius.circular(18),
              border: Border.all(color: line),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.center,
                  children: [
                    Expanded(
                      child: Text(
                        kicker,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          letterSpacing: 1.0,
                          color: tealDark,
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 4,
                      ),
                      decoration: BoxDecoration(
                        color: statusBg,
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Text(
                        statusLabel,
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          color: statusFg,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Text(
                  '${item['title'] ?? 'Evaluasi'}',
                  style: TextStyle(
                    fontSize: 22,
                    height: 1.2,
                    fontWeight: FontWeight.w800,
                    letterSpacing: -0.4,
                    color: navy,
                  ),
                ),
                const SizedBox(height: 14),
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.fromLTRB(14, 12, 14, 12),
                  decoration: BoxDecoration(
                    color: paper,
                    borderRadius: const BorderRadius.horizontal(
                      right: Radius.circular(10),
                    ),
                    border: Border(left: BorderSide(color: brand, width: 3)),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'PETUNJUK PENGERJAAN',
                        style: TextStyle(
                          fontSize: 10,
                          fontWeight: FontWeight.w700,
                          letterSpacing: 0.9,
                          color: muted,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        '${item['instructions'] ?? 'Jawablah setiap pertanyaan dengan cermat sesuai materi yang telah dipelajari.'}',
                        style: TextStyle(
                          fontSize: 13.5,
                          height: 1.55,
                          color: ink,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 14),
        EditorialFadeSlide(
          delayMs: 50,
          child: Container(
            clipBehavior: Clip.antiAlias,
            decoration: BoxDecoration(
              color: surface,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: line),
            ),
            child: IntrinsicHeight(
              child: Row(
                children: [
                  Expanded(
                    child: Padding(
                      padding: const EdgeInsets.all(16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'JUMLAH SOAL',
                            style: TextStyle(
                              fontSize: 10.5,
                              fontWeight: FontWeight.w700,
                              letterSpacing: 0.9,
                              color: muted,
                            ),
                          ),
                          const SizedBox(height: 6),
                          Text(
                            '${item['question_count'] ?? '—'}',
                            style: TextStyle(
                              fontSize: 26,
                              fontWeight: FontWeight.w800,
                              color: navy,
                              fontFeatures: const [
                                FontFeature.tabularFigures(),
                              ],
                            ),
                          ),
                          Text(
                            'butir pertanyaan',
                            style: TextStyle(fontSize: 11.5, color: muted),
                          ),
                        ],
                      ),
                    ),
                  ),
                  VerticalDivider(width: 1, thickness: 1, color: line),
                  Expanded(
                    child: Padding(
                      padding: const EdgeInsets.all(16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'NILAI MAKSIMUM',
                            style: TextStyle(
                              fontSize: 10.5,
                              fontWeight: FontWeight.w700,
                              letterSpacing: 0.9,
                              color: muted,
                            ),
                          ),
                          const SizedBox(height: 6),
                          Text(
                            '${item['maximum_points'] ?? '—'}',
                            style: TextStyle(
                              fontSize: 26,
                              fontWeight: FontWeight.w800,
                              color: brand,
                              fontFeatures: const [
                                FontFeature.tabularFigures(),
                              ],
                            ),
                          ),
                          Text(
                            'poin penuh',
                            style: TextStyle(fontSize: 11.5, color: muted),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
        const SizedBox(height: 14),
        EditorialFadeSlide(
          delayMs: 90,
          child: Container(
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(
              color: surface,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: line),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  '02 / JADWAL & PENGAMPU',
                  style: TextStyle(
                    fontSize: 10.5,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 1.0,
                    color: tealDark,
                  ),
                ),
                const SizedBox(height: 14),
                _detailInfoRow(
                  icon: AppIconName.user,
                  label: 'Guru pengampu',
                  value: '${item['teacher']?['name'] ?? 'Belum tersedia'}',
                  navy: navy,
                  muted: muted,
                  brand: brand,
                  brandSoft: brandSoft,
                ),
                Divider(height: 22, color: line),
                _detailInfoRow(
                  icon: AppIconName.calendar,
                  label: 'Waktu mulai',
                  value: opensFormatted,
                  navy: navy,
                  muted: muted,
                  brand: brand,
                  brandSoft: brandSoft,
                ),
                Divider(height: 22, color: line),
                _detailInfoRow(
                  icon: AppIconName.history,
                  label: 'Batas pengiriman',
                  value: closesFormatted,
                  navy: navy,
                  muted: muted,
                  brand: brand,
                  brandSoft: brandSoft,
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 18),
        if (canEnter)
          SizedBox(
            width: double.infinity,
            height: 50,
            child: FilledButton.icon(
              onPressed: _startOrResume,
              style: FilledButton.styleFrom(
                backgroundColor: brand,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(14),
                ),
              ),
              icon: const AppIcon(
                name: AppIconName.play,
                size: 18,
                color: Colors.white,
              ),
              label: Text(
                item['can_resume'] == true
                    ? 'Lanjutkan Evaluasi'
                    : 'Mulai Evaluasi',
                style: const TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ),
          )
        else if (!hasSubmittedAttempt)
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: statusBg,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: statusFg.withValues(alpha: 0.28)),
            ),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Padding(
                  padding: const EdgeInsets.only(top: 1),
                  child: AppIcon(
                    name: statusCode == 'upcoming'
                        ? AppIconName.calendar
                        : AppIconName.info,
                    size: 18,
                    color: statusFg,
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    statusCode == 'upcoming'
                        ? 'Evaluasi belum dibuka. Anda dapat mulai mengerjakan pada $opensFormatted.'
                        : 'Evaluasi ini sudah tidak dapat dikerjakan ($statusLabel).',
                    style: TextStyle(
                      fontSize: 13,
                      height: 1.45,
                      fontWeight: FontWeight.w600,
                      color: statusFg,
                    ),
                  ),
                ),
              ],
            ),
          ),
        if (hasSubmittedAttempt)
          Padding(
            padding: EdgeInsets.only(top: canEnter ? 10 : 0),
            child: SizedBox(
              width: double.infinity,
              height: 48,
              child: OutlinedButton.icon(
                onPressed: _loadResult,
                style: OutlinedButton.styleFrom(
                  side: BorderSide(color: brand),
                  foregroundColor: brand,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(14),
                  ),
                ),
                icon: AppIcon(
                  name: AppIconName.check,
                  size: 18,
                  color: brand,
                ),
                label: const Text(
                  'Lihat Status & Hasil',
                  style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w700),
                ),
              ),
            ),
          ),
      ],
    );
  }

  Widget _detailInfoRow({
    required AppIconName icon,
    required String label,
    required String value,
    required Color navy,
    required Color muted,
    required Color brand,
    required Color brandSoft,
  }) {
    return Row(
      children: [
        Container(
          width: 36,
          height: 36,
          alignment: Alignment.center,
          decoration: BoxDecoration(
            color: brandSoft,
            borderRadius: BorderRadius.circular(10),
          ),
          child: AppIcon(name: icon, size: 17, color: brand),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                label,
                style: TextStyle(
                  fontSize: 11.5,
                  fontWeight: FontWeight.w600,
                  color: muted,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                value,
                style: TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w700,
                  color: navy,
                  fontFeatures: const [FontFeature.tabularFigures()],
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _resultView() {
    final result = _result;
    if (result == null) {
      return const Center(child: Text('Status hasil belum tersedia.'));
    }
    if (result['available'] != true) {
      final message = result['status'] == 'awaiting_publication'
          ? 'Penilaian sudah lengkap. Guru masih perlu menerbitkan hasil.'
          : 'Jawaban sudah dikirim dan menunggu penilaian.';
      return RefreshIndicator(
        onRefresh: _loadResult,
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(24),
          children: [
            const Text(
              'Hasil belum tersedia',
              style: TextStyle(
                fontSize: 22,
                fontWeight: FontWeight.w700,
                color: _navy,
              ),
            ),
            const SizedBox(height: 12),
            Text(message, style: const TextStyle(height: 1.5)),
          ],
        ),
      );
    }
    final questions = (result['questions'] as List? ?? const [])
        .whereType<Map<String, dynamic>>();
    return RefreshIndicator(
      onRefresh: _loadResult,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(20),
        children: [
          Text(
            '${result['evaluation']?['subject'] ?? ''} · ${result['evaluation']?['class'] ?? ''}',
            style: const TextStyle(color: _blue),
          ),
          const SizedBox(height: 8),
          Text(
            '${result['evaluation']?['title'] ?? 'Evaluasi'}',
            style: const TextStyle(
              fontSize: 24,
              fontWeight: FontWeight.w700,
              color: _navy,
            ),
          ),
          const SizedBox(height: 20),
          _metadata(
            'Nilai',
            '${result['earned_points']} / ${result['maximum_points']}',
          ),
          _metadata('Persentase', '${result['percentage']}%'),
          _metadata('Dikirim', '${result['submitted_at'] ?? 'Belum tersedia'}'),
          _metadata(
            'Diterbitkan',
            '${result['published_at'] ?? 'Belum tersedia'}',
          ),
          const SizedBox(height: 16),
          const Text(
            'Rincian per soal',
            style: TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.w700,
              color: _navy,
            ),
          ),
          for (final question in questions)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Soal ${question['position']}: ${question['prompt']}',
                    style: const TextStyle(
                      fontWeight: FontWeight.w600,
                      height: 1.4,
                    ),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    'Nilai: ${question['earned_points']} / ${question['maximum_points']}',
                  ),
                  if ((question['feedback'] as String?)?.isNotEmpty ==
                      true) ...[
                    const SizedBox(height: 6),
                    Text(
                      'Umpan balik guru: ${question['feedback']}',
                      style: const TextStyle(height: 1.4),
                    ),
                  ],
                ],
              ),
            ),
        ],
      ),
    );
  }

  Widget _metadata(String label, String value) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 7),
    child: Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SizedBox(
          width: 128,
          child: Text(label, style: const TextStyle(color: Color(0xff526176))),
        ),
        Expanded(
          child: Text(
            value,
            style: const TextStyle(fontWeight: FontWeight.w600, color: _navy),
          ),
        ),
      ],
    ),
  );

  Widget _attemptView() {
    final attempt = _attempt!;
    final questions = (attempt['questions'] as List? ?? const [])
        .whereType<Map<String, dynamic>>()
        .toList();
    final canEdit =
        attempt['status'] == 'in_progress' && !_submitting && !_navigating;
    final requiredUnanswered = questions
        .where(
          (question) =>
              question['is_required'] == true && !_hasAnswer(question),
        )
        .length;
    final currentIndex = questions.isEmpty
        ? 0
        : _currentQuestionIndex.clamp(0, questions.length - 1);
    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
      children: [
        Text(
          '${_evaluation?['title'] ?? 'Evaluasi'}',
          style: const TextStyle(
            fontSize: 22,
            fontWeight: FontWeight.w700,
            color: _navy,
          ),
        ),
        const SizedBox(height: 8),
        Text(
          _saveErrors.isNotEmpty
              ? 'Ada jawaban yang belum tersimpan.'
              : _saving
              ? 'Menyimpan jawaban…'
              : _serverConfirmedAnswerIds.isNotEmpty
              ? 'Jawaban tersimpan di server.'
              : 'Belum ada jawaban tersimpan.',
          style: const TextStyle(color: Color(0xff526176)),
        ),
        const SizedBox(height: 14),
        if (questions.isNotEmpty)
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              for (var index = 0; index < questions.length; index++)
                OutlinedButton(
                  onPressed: () =>
                      setState(() => _currentQuestionIndex = index),
                  style: OutlinedButton.styleFrom(
                    minimumSize: const Size(44, 44),
                    backgroundColor: index == currentIndex
                        ? AksesKelasColors.brandSoftOf(context)
                        : AksesKelasColors.surfaceOf(context),
                  ),
                  child: Text(
                    '${index + 1}${questions[index]['is_required'] == true && !_hasAnswer(questions[index])
                        ? ' •'
                        : _hasAnswer(questions[index])
                        ? ' ✓'
                        : ''}',
                    semanticsLabel:
                        'Soal ${index + 1}${questions[index]['is_required'] == true && !_hasAnswer(questions[index])
                            ? ', wajib belum dijawab'
                            : _hasAnswer(questions[index])
                            ? ', sudah dijawab'
                            : ', belum dijawab'}',
                  ),
                ),
            ],
          ),
        const SizedBox(height: 12),
        if (questions.isNotEmpty)
          _questionCard(questions[currentIndex], currentIndex + 1, canEdit),
        if (questions.length > 1)
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              OutlinedButton.icon(
                onPressed: currentIndex == 0
                    ? null
                    : () => setState(() => _currentQuestionIndex--),
                icon: const AppIcon(name: AppIconName.arrowLeft),
                label: const Text('Sebelumnya'),
              ),
              Text('Soal ${currentIndex + 1} dari ${questions.length}'),
              FilledButton.icon(
                onPressed: currentIndex == questions.length - 1
                    ? null
                    : () => setState(() => _currentQuestionIndex++),
                icon: const AppIcon(name: AppIconName.arrowRight),
                label: const Text('Berikutnya'),
              ),
            ],
          ),
        if (_saveErrors.isNotEmpty && canEdit)
          OutlinedButton.icon(
            onPressed: _submitting
                ? null
                : () {
                    for (final key in _saveErrors.keys.toList()) {
                      _saveQueued(key);
                    }
                  },
            icon: const AppIcon(name: AppIconName.refresh),
            label: const Text('Coba simpan jawaban lagi'),
          ),
        if (canEdit)
          Padding(
            padding: const EdgeInsets.only(top: 12),
            child: Text(
              '$requiredUnanswered soal wajib belum dijawab.',
              style: TextStyle(color: AksesKelasColors.navyOf(context)),
            ),
          ),
        if (canEdit)
          FilledButton(
            onPressed: _submitting ? null : _submit,
            child: Text(_submitting ? 'Mengirim…' : 'Kirim evaluasi'),
          ),
        if (!canEdit)
          Padding(
            padding: const EdgeInsets.symmetric(vertical: 16),
            child: Text(
              attempt['status'] == 'submitted'
                  ? 'Jawaban berhasil dikirim. Hasil akan tersedia setelah proses penilaian.'
                  : 'Waktu pengerjaan telah berakhir. Jawaban tersimpan tetap dipertahankan.',
              style: TextStyle(color: AksesKelasColors.navyOf(context)),
            ),
          ),
        if (_error != null)
          Padding(
            padding: const EdgeInsets.only(top: 12),
            child: Text(
              _error!,
              style: TextStyle(color: AksesKelasColors.errorTextOf(context)),
            ),
          ),
      ],
    );
  }

  Widget _questionCard(Map<String, dynamic> question, int index, bool canEdit) {
    final answer = question['answer'] as Map<String, dynamic>? ?? const {};
    final options = (question['options'] as List? ?? const [])
        .whereType<Map<String, dynamic>>();
    final attachments = (question['attachments'] as List? ?? const [])
        .whereType<Map<String, dynamic>>();
    final id = int.tryParse('${question['id']}');
    return Card(
      margin: const EdgeInsets.only(bottom: 14),
      elevation: 0,
      color: AksesKelasColors.surfaceOf(context),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(14),
        side: BorderSide(color: AksesKelasColors.lineOf(context)),
      ),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Soal $index${question['is_required'] == true ? ' · Wajib dijawab' : ''}',
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w700,
                color: AksesKelasColors.brandOf(context),
              ),
            ),
            const SizedBox(height: 4),
            Text(
              'Nilai maksimum: ${question['max_points'] ?? 'Belum tersedia'} poin',
              style: const TextStyle(fontSize: 13, color: Color(0xff526176)),
            ),
            const SizedBox(height: 8),
            Text(
              '${question['prompt'] ?? ''}',
              style: const TextStyle(height: 1.5, color: _navy),
            ),
            for (final attachment in attachments)
              Padding(
                padding: const EdgeInsets.only(top: 12),
                child: Semantics(
                  label:
                      '${attachment['alt_text'] ?? 'Gambar pendukung soal $index'}',
                  image: true,
                  child: Image.network(
                    '${attachment['url']}',
                    headers: _headers,
                    height: 190,
                    fit: BoxFit.contain,
                    errorBuilder: (_, _, _) =>
                        const Text('Gambar soal belum dapat dimuat.'),
                  ),
                ),
              ),
            if (question['type'] == 'short_answer')
              TextFormField(
                key: ValueKey('answer-$id'),
                initialValue: '${answer['answer_text'] ?? ''}',
                enabled: canEdit,
                maxLength: 20000,
                maxLines: 4,
                decoration: const InputDecoration(
                  labelText: 'Jawaban Anda',
                  alignLabelWithHint: true,
                ),
                onChanged: (value) {
                  if (id != null) {
                    question['answer'] = {'answer_text': value};
                    _queueAnswer(question, {'answer_text': value});
                  }
                },
              ),
            if (question['type'] != 'short_answer')
              RadioGroup<int>(
                groupValue: int.tryParse('${answer['selected_option_id']}'),
                onChanged: (value) {
                  if (value == null || !canEdit || id == null) return;
                  question['answer'] = {'selected_option_id': value};
                  setState(() {});
                  _queueAnswer(question, {'selected_option_id': value});
                },
                child: Column(
                  children: [
                    for (final option in options)
                      RadioListTile<int>(
                        contentPadding: EdgeInsets.zero,
                        value: int.tryParse('${option['id']}') ?? 0,
                        enabled: canEdit && id != null,
                        title: Text('${option['label'] ?? ''}'),
                      ),
                  ],
                ),
              ),
          ],
        ),
      ),
    );
  }
}

class _EvaluationRequestException implements Exception {
  const _EvaluationRequestException(this.message);
  final String message;
}
