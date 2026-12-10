import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:material_ui/material_ui.dart';
import 'package:http/http.dart' as http;

import 'app_icon.dart';

class StudentRecommendationsPage extends StatefulWidget {
  const StudentRecommendationsPage({
    super.key,
    required this.token,
    required this.endpoint,
    required this.onOpenMaterial,
    this.onSessionInvalid,
    this.client,
  });

  final String token;
  final Uri endpoint;
  final void Function(Map<String, dynamic> material) onOpenMaterial;
  final Future<void> Function()? onSessionInvalid;
  final http.Client? client;

  @override
  State<StudentRecommendationsPage> createState() =>
      _StudentRecommendationsPageState();
}

class _StudentRecommendationsPageState
    extends State<StudentRecommendationsPage> {
  http.Client? _ownedClient;
  Map<String, dynamic> _data = {};
  String? _error;
  String? _subjectId;
  bool _loading = true;

  http.Client get _client => widget.client ?? (_ownedClient ??= http.Client());

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    final uri = widget.endpoint.replace(
      queryParameters: _subjectId == null ? {} : {'subject_id': _subjectId!},
    );
    try {
      final response = await _client
          .get(
            uri,
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer ${widget.token}',
            },
          )
          .timeout(const Duration(seconds: 15));
      if (response.statusCode == 401) {
        await widget.onSessionInvalid?.call();
        if (widget.onSessionInvalid != null) return;
      }
      if (response.statusCode != 200) {
        throw _RecommendationFailure(
          'Rekomendasi belum dapat dimuat (HTTP ${response.statusCode}).',
        );
      }
      final decoded = jsonDecode(response.body) as Map<String, dynamic>;
      if (mounted) {
        setState(() => _data = decoded['data'] as Map<String, dynamic>? ?? {});
      }
    } on TimeoutException {
      if (mounted) {
        setState(() => _error = 'Koneksi ke server terlalu lama.');
      }
    } on SocketException {
      if (mounted) {
        setState(
          () => _error =
              'Server tidak dapat dijangkau. Periksa koneksi lalu coba lagi.',
        );
      }
    } on http.ClientException {
      if (mounted) {
        setState(
          () => _error = 'Koneksi HTTP gagal. Periksa jaringan lalu coba lagi.',
        );
      }
    } on FormatException {
      if (mounted) {
        setState(() => _error = 'Respons rekomendasi tidak dapat dibaca.');
      }
    } on _RecommendationFailure catch (failure) {
      if (mounted) {
        setState(() => _error = failure.message);
      }
    } finally {
      if (mounted) {
        setState(() => _loading = false);
      }
    }
  }

  List<Map<String, dynamic>> get _sections => (_data['sections'] as Map? ?? {})
      .entries
      .map((entry) => MapEntry(entry.key.toString(), entry.value))
      .where((entry) => entry.value is List && (entry.value as List).isNotEmpty)
      .map(
        (entry) => {
          'key': entry.key,
          'items': (entry.value as List)
              .whereType<Map<String, dynamic>>()
              .toList(),
        },
      )
      .toList();

  @override
  void dispose() {
    _ownedClient?.close();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final subjects = (_data['subjects'] as List? ?? [])
        .whereType<Map<String, dynamic>>()
        .toList();
    return Scaffold(
      appBar: AppBar(title: const Text('Rekomendasi belajar')),
      body: RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.fromLTRB(16, 16, 16, 32),
          children: [
            Text(
              'Saran berdasarkan kelas dan progres Anda. Pilihan materi tetap milik Anda.',
              style: Theme.of(context).textTheme.bodyMedium,
            ),
            const SizedBox(height: 16),
            DropdownButtonFormField<String?>(
              initialValue: _subjectId,
              isExpanded: true,
              decoration: const InputDecoration(
                labelText: 'Mata pelajaran',
                border: OutlineInputBorder(),
              ),
              items: [
                const DropdownMenuItem<String?>(
                  value: null,
                  child: Text('Semua mata pelajaran'),
                ),
                for (final subject in subjects)
                  DropdownMenuItem<String?>(
                    value: '${subject['id']}',
                    child: Text('${subject['name'] ?? 'Mata pelajaran'}'),
                  ),
              ],
              onChanged: (value) {
                setState(() => _subjectId = value);
                _load();
              },
            ),
            const SizedBox(height: 12),
            if (_loading)
              const Center(
                child: Padding(
                  padding: EdgeInsets.all(32),
                  child: CircularProgressIndicator(),
                ),
              ),
            if (!_loading && _error != null)
              _ErrorCard(message: _error!, onRetry: _load),
            if (!_loading && _error == null && _sections.isEmpty)
              const _EmptyState(
                text: 'Belum ada materi yang dapat disarankan. Materi terbit untuk kelas aktif akan muncul di sini.',
              ),
            if (!_loading && _error == null)
              for (final section in _sections) ...[
                Padding(
                  padding: const EdgeInsets.only(top: 18, bottom: 8),
                  child: Text(
                    _sectionTitle('${section['key']}'),
                    style: Theme.of(context).textTheme.titleMedium
                        ?.copyWith(fontWeight: FontWeight.w700),
                  ),
                ),
                for (final item
                    in section['items'] as List<Map<String, dynamic>>)
                  Card(
                    margin: const EdgeInsets.only(bottom: 10),
                    child: ListTile(
                      contentPadding: const EdgeInsets.symmetric(
                        horizontal: 16,
                        vertical: 8,
                      ),
                      title: Text(
                        '${item['title'] ?? 'Materi'}',
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                      ),
                      subtitle: Padding(
                        padding: const EdgeInsets.only(top: 6),
                        child: Text(
                          '${item['subject_name'] ?? 'Mata pelajaran'} · ${item['reason'] ?? 'Materi kelas aktif'}\nProgres: ${item['is_completed'] == true ? 'Selesai' : 'Belum selesai'}${item['simplified_available'] == true ? '\nVersi sederhana dari Guru tersedia' : ''}',
                        ),
                      ),
                      trailing: const AppIcon(name: AppIconName.arrowRight),
                      onTap: () => widget.onOpenMaterial(item),
                    ),
                  ),
              ],
          ],
        ),
      ),
    );
  }

  String _sectionTitle(String key) => switch (key) {
    'continue_learning' => 'Lanjutkan belajar',
    'recommended' => 'Disarankan untuk Anda',
    'recently_published' => 'Baru diterbitkan',
    'review' => 'Tinjau kembali',
    'simplified' => 'Versi sederhana tersedia',
    'bookmarked' => 'Materi tersimpan',
    _ => 'Materi belajar',
  };
}

class _RecommendationFailure implements Exception {
  const _RecommendationFailure(this.message);
  final String message;
}

class _ErrorCard extends StatelessWidget {
  const _ErrorCard({required this.message, required this.onRetry});
  final String message;
  final Future<void> Function() onRetry;
  @override
  Widget build(BuildContext context) => Card(
    child: Padding(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(message),
          const SizedBox(height: 12),
          OutlinedButton(onPressed: onRetry, child: const Text('Coba lagi')),
        ],
      ),
    ),
  );
}

class _EmptyState extends StatelessWidget {
  const _EmptyState({required this.text});
  final String text;
  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 36),
    child: Text(text, textAlign: TextAlign.center),
  );
}
