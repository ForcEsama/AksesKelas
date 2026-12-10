import 'dart:convert';

import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';
import 'package:http/http.dart' as http;

import 'app_icon.dart';
import 'app_theme.dart';

/// Teacher-facing material workspace backed by the same Laravel endpoints as Website.
class TeacherStudioPage extends StatefulWidget {
  const TeacherStudioPage({
    super.key,
    required this.apiBaseUrl,
    required this.token,
    required this.onLogout,
    this.client,
    this.initialClassId,
  });

  final String apiBaseUrl;
  final String token;
  final VoidCallback onLogout;
  final http.Client? client;
  final Object? initialClassId;

  @override
  State<TeacherStudioPage> createState() => _TeacherStudioPageState();
}

class _TeacherStudioPageState extends State<TeacherStudioPage> {
  static const _documentPicker = MethodChannel('akseskelas/document_picker');
  late final http.Client _client = widget.client ?? http.Client();
  final _title = TextEditingController();
  final _description = TextEditingController();
  final _body = TextEditingController();
  final _simplified = TextEditingController();
  List<Map<String, dynamic>> _materials = [];
  List<Map<String, dynamic>> _mappings = [];
  bool _loading = true;
  bool _busy = false;
  String? _error;
  String _statusFilter = '';

  String get _root => widget.apiBaseUrl.replaceFirst(RegExp(r'/+$'), '');
  Map<String, String> get _headers => {
    'Accept': 'application/json',
    'Authorization': 'Bearer ${widget.token}',
    'Content-Type': 'application/json',
  };

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _title.dispose();
    _description.dispose();
    _body.dispose();
    _simplified.dispose();
    if (widget.client == null) _client.close();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final responses = await Future.wait([
        _client.get(
          Uri.parse('$_root/teacher/material-mappings'),
          headers: _headers,
        ),
        _client.get(
          Uri.parse('$_root/teacher/materials').replace(
            queryParameters: {
              'per_page': '50',
              if (widget.initialClassId != null)
                'class_id': '${widget.initialClassId}',
              if (_statusFilter.isNotEmpty) 'status': _statusFilter,
            },
          ),
          headers: _headers,
        ),
      ]);
      if (responses.any((r) => r.statusCode == 401)) {
        widget.onLogout();
        return;
      }
      for (final response in responses) {
        if (response.statusCode != 200) {
          throw Exception(
            'Server belum dapat memuat ruang materi (${response.statusCode}).',
          );
        }
      }
      final mappingData =
          (jsonDecode(responses[0].body) as Map<String, dynamic>)['data'];
      final materialData =
          (jsonDecode(responses[1].body) as Map<String, dynamic>)['data'];
      if (!mounted) return;
      setState(() {
        _mappings = (mappingData as List)
            .whereType<Map<String, dynamic>>()
            .toList();
        _materials = ((materialData as Map<String, dynamic>)['data'] as List)
            .whereType<Map<String, dynamic>>()
            .toList();
      });
    } catch (error) {
      if (mounted) {
        setState(
          () => _error = error.toString().replaceFirst('Exception: ', ''),
        );
      }
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<Map<String, dynamic>> _request(
    String method,
    String path, [
    Map<String, dynamic>? payload,
  ]) async {
    final uri = Uri.parse('$_root/teacher/$path');
    final response = switch (method) {
      'POST' => await _client.post(
        uri,
        headers: _headers,
        body: jsonEncode(payload ?? {}),
      ),
      'PATCH' => await _client.patch(
        uri,
        headers: _headers,
        body: jsonEncode(payload ?? {}),
      ),
      _ => await _client.get(uri, headers: _headers),
    };
    if (response.statusCode == 401) {
      widget.onLogout();
      throw Exception('Sesi Guru tidak lagi dapat digunakan.');
    }
    final result = jsonDecode(response.body) as Map<String, dynamic>;
    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw Exception(
        result['message']?.toString() ??
            'Permintaan gagal (${response.statusCode}).',
      );
    }
    return result;
  }

  Future<void> _showAccessibilityFindings(Object? materialId) async {
    try {
      final result = await _request(
        'POST',
        'materials/$materialId/accessibility-check',
      );
      final data = result['data'] as Map<String, dynamic>;
      final findings = (data['findings'] as List? ?? [])
          .whereType<Map<String, dynamic>>()
          .toList();
      if (!mounted) return;
      await showDialog<void>(
        context: context,
        builder: (context) => AlertDialog(
          title: const Text('Temuan otomatis'),
          content: SizedBox(
            width: 480,
            child: SingleChildScrollView(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (findings.isEmpty)
                    const Text(
                      'Tidak ada temuan otomatis pada pemeriksaan terbatas ini.',
                    ),
                  for (final item in findings)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 14),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            '${item['severity']}: ${item['title']}',
                            style: const TextStyle(fontWeight: FontWeight.w700),
                          ),
                          Text(item['location']?.toString() ?? ''),
                          Text('Saran: ${item['suggestion'] ?? ''}'),
                        ],
                      ),
                    ),
                  const SizedBox(height: 8),
                  const Text(
                    'Pemeriksaan ini bukan sertifikasi WCAG. Tinjauan manusia tetap diperlukan.',
                  ),
                ],
              ),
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
    } catch (error) {
      _message(error.toString());
    }
  }

  Future<void> _showMaterial(Map<String, dynamic> summary) async {
    final materialId = summary['id'];
    if (materialId == null) return;
    try {
      final response = await _request('GET', 'materials/$materialId');
      final material = response['data'] as Map<String, dynamic>;
      if (!mounted) return;
      await showModalBottomSheet<void>(
        context: context,
        isScrollControlled: true,
        useSafeArea: true,
        builder: (sheetContext) => DraggableScrollableSheet(
          expand: false,
          initialChildSize: .75,
          builder: (context, scrollController) => ListView(
            controller: scrollController,
            padding: const EdgeInsets.all(20),
            children: [
              Text(
                material['title']?.toString() ?? 'Materi',
                style: Theme.of(context).textTheme.headlineSmall,
              ),
              Text(
                '${material['subject']?['name'] ?? 'Mata pelajaran'} · ${material['status'] ?? '—'}',
              ),
              if (material['published_at'] != null)
                Text('Diterbitkan: ${material['published_at']}'),
              if (material['description']?.toString().isNotEmpty == true)
                Padding(
                  padding: const EdgeInsets.only(top: 12),
                  child: Text(material['description'].toString()),
                ),
              if (material['content_type'] == 'text' &&
                  material['body'] != null)
                Padding(
                  padding: const EdgeInsets.only(top: 12),
                  child: SelectableText(material['body'].toString()),
                ),
              if (material['external_url']?.toString().isNotEmpty == true)
                SelectableText(material['external_url'].toString()),
              const SizedBox(height: 12),
              const Text(
                'Lampiran',
                style: TextStyle(fontWeight: FontWeight.w700),
              ),
              for (final attachment
                  in (material['attachments'] as List? ?? const [])
                      .whereType<Map<String, dynamic>>())
                ListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text(
                    attachment['original_name']?.toString() ?? 'Lampiran',
                  ),
                  subtitle: Text(
                    '${attachment['mime_type'] ?? 'Jenis tidak tersedia'} · ${attachment['file_size'] ?? '—'} byte',
                  ),
                  trailing: material['status'] == 'draft'
                      ? IconButton(
                          tooltip: 'Nonaktifkan lampiran',
                          onPressed: _busy
                              ? null
                              : () async {
                                  final yes = await showDialog<bool>(
                                    context: sheetContext,
                                    builder: (context) => AlertDialog(
                                      title: const Text(
                                        'Nonaktifkan lampiran?',
                                      ),
                                      content: const Text(
                                        'Lampiran akan dinonaktifkan melalui aturan server.',
                                      ),
                                      actions: [
                                        TextButton(
                                          onPressed: () =>
                                              Navigator.pop(context, false),
                                          child: const Text('Batal'),
                                        ),
                                        FilledButton(
                                          onPressed: () =>
                                              Navigator.pop(context, true),
                                          child: const Text('Lanjutkan'),
                                        ),
                                      ],
                                    ),
                                  );
                                  if (yes != true) return;
                                  try {
                                    await _request(
                                      'DELETE',
                                      'materials/$materialId/attachments/${attachment['id']}',
                                    );
                                    if (sheetContext.mounted) {
                                      Navigator.pop(sheetContext);
                                    }
                                    await _load();
                                  } catch (error) {
                                    _message(error.toString());
                                  }
                                },
                          icon: const Icon(Icons.remove_circle_outline),
                        )
                      : null,
                ),
              if ((material['attachments'] as List? ?? const []).isEmpty)
                const Text('Belum ada lampiran.'),
              if (material['status'] == 'draft' &&
                  const {
                    'pdf',
                    'image',
                    'video',
                  }.contains(material['content_type']))
                OutlinedButton.icon(
                  onPressed: _busy
                      ? null
                      : () async {
                          try {
                            await _uploadAttachment(
                              materialId,
                              material['content_type'].toString(),
                            );
                            if (sheetContext.mounted) {
                              Navigator.pop(sheetContext);
                            }
                            await _load();
                          } catch (error) {
                            _message(error.toString());
                          }
                        },
                  icon: const Icon(Icons.attach_file),
                  label: const Text('Tambah lampiran'),
                ),
              const SizedBox(height: 12),
              if (material['content_type'] == 'text' &&
                  material['status'] != 'archived')
                FilledButton(
                  onPressed: () {
                    Navigator.pop(sheetContext);
                    _editMaterial(material);
                  },
                  child: const Text('Ubah materi teks'),
                ),
              if (material['status'] == 'draft')
                FilledButton(
                  onPressed: _busy
                      ? null
                      : () async {
                          try {
                            await _request(
                              'POST',
                              'materials/$materialId/publish',
                            );
                            if (sheetContext.mounted) {
                              Navigator.pop(sheetContext);
                            }
                            await _load();
                            _message('Materi diterbitkan.');
                          } catch (error) {
                            _message(error.toString());
                          }
                        },
                  child: const Text('Terbitkan materi'),
                ),
              if (material['status'] == 'published')
                OutlinedButton(
                  onPressed: _busy
                      ? null
                      : () async {
                          try {
                            await _request(
                              'POST',
                              'materials/$materialId/archive',
                            );
                            if (sheetContext.mounted) {
                              Navigator.pop(sheetContext);
                            }
                            await _load();
                            _message('Materi diarsipkan.');
                          } catch (error) {
                            _message(error.toString());
                          }
                        },
                  child: const Text('Arsipkan materi'),
                ),
            ],
          ),
        ),
      );
    } catch (error) {
      _message(error.toString());
    }
  }

  Future<void> _uploadAttachment(Object materialId, String contentType) async {
    final picked = await _documentPicker.invokeMapMethod<String, dynamic>(
      'pickAttachment',
      {'contentType': contentType},
    );
    if (picked == null) return;
    final name = picked['name']?.toString() ?? 'lampiran';
    final mime = picked['mime']?.toString() ?? '';
    final bytes = picked['bytes'];
    if (bytes is! Uint8List ||
        bytes.isEmpty ||
        bytes.length > 10 * 1024 * 1024) {
      throw Exception('Berkas tidak valid atau melebihi 10 MB.');
    }
    final allowed = switch (contentType) {
      'pdf' => mime == 'application/pdf',
      'image' => {'image/jpeg', 'image/png'}.contains(mime),
      'video' => mime == 'video/mp4',
      _ => false,
    };
    if (!allowed) {
      throw Exception('Format berkas tidak sesuai dengan jenis materi.');
    }
    final request =
        http.MultipartRequest(
            'POST',
            Uri.parse('$_root/teacher/materials/$materialId/attachments'),
          )
          ..headers.addAll({
            'Accept': 'application/json',
            'Authorization': 'Bearer ${widget.token}',
          })
          ..files.add(
            http.MultipartFile.fromBytes('file', bytes, filename: name),
          );
    final streamed = await _client
        .send(request)
        .timeout(const Duration(seconds: 35));
    if (streamed.statusCode == 401) {
      widget.onLogout();
      throw Exception('Sesi Guru tidak lagi dapat digunakan.');
    }
    final response = await http.Response.fromStream(streamed);
    Map<String, dynamic> result;
    try {
      result = jsonDecode(response.body) as Map<String, dynamic>;
    } on FormatException {
      result = {};
    }
    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw Exception(
        result['message']?.toString() ??
            'Unggah lampiran gagal (${response.statusCode}).',
      );
    }
    _message('Lampiran tersimpan.');
  }

  Future<void> _createDraft() async {
    if (_mappings.isEmpty) return;
    var selectedMappingId = _mappings.first['id'].toString();
    _title.clear();
    _description.clear();
    _body.clear();
    final approved = await showDialog<bool>(
      context: context,
      builder: (context) => StatefulBuilder(
        builder: (context, setDialogState) => AlertDialog(
          title: const Text('Draft materi'),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                DropdownButtonFormField<String>(
                  initialValue: selectedMappingId,
                  decoration: const InputDecoration(
                    labelText: 'Kelas dan mata pelajaran',
                  ),
                  items: [
                    for (final mapping in _mappings)
                      DropdownMenuItem(
                        value: mapping['id'].toString(),
                        child: Text(
                          '${mapping['class_name'] ?? 'Kelas'} · ${mapping['subject'] ?? 'Mata pelajaran'}',
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                  ],
                  onChanged: (value) {
                    if (value != null) {
                      setDialogState(() => selectedMappingId = value);
                    }
                  },
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: _title,
                  autofocus: true,
                  decoration: const InputDecoration(labelText: 'Judul materi'),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: _description,
                  minLines: 2,
                  maxLines: 4,
                  decoration: const InputDecoration(labelText: 'Deskripsi'),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: _body,
                  minLines: 6,
                  maxLines: 12,
                  decoration: const InputDecoration(labelText: 'Konten teks'),
                ),
                const SizedBox(height: 8),
                OutlinedButton.icon(
                  onPressed: () async {
                    try {
                      final extracted = await _extractDocument();
                      if (extracted != null) {
                        _body.text = extracted;
                        setDialogState(() {});
                      }
                    } catch (error) {
                      _message(error.toString());
                    }
                  },
                  icon: const Icon(Icons.upload_file),
                  label: const Text('Ekstrak PDF/DOCX ke draft'),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context, false),
              child: const Text('Batal'),
            ),
            FilledButton(
              onPressed: () => Navigator.pop(context, true),
              child: const Text('Simpan draft'),
            ),
          ],
        ),
      ),
    );
    if (approved != true ||
        _title.text.trim().isEmpty ||
        _body.text.trim().isEmpty) {
      return;
    }
    setState(() => _busy = true);
    try {
      await _request('POST', 'materials', {
        'class_subject_id': int.parse(selectedMappingId),
        'title': _title.text.trim(),
        'description': _description.text.trim(),
        'content_type': 'text',
        'body': _body.text,
      });
      await _load();
    } catch (error) {
      _message(error.toString());
    }
    if (mounted) setState(() => _busy = false);
  }

  Future<String?> _extractDocument() async {
    final picked = await _documentPicker.invokeMapMethod<String, dynamic>(
      'pickDocument',
    );
    if (picked == null) return null;
    final name = picked['name']?.toString() ?? 'document';
    final extension = name.split('.').last.toLowerCase();
    if (!{'pdf', 'docx'}.contains(extension)) {
      throw Exception('Pilih dokumen PDF atau DOCX.');
    }
    final bytes = picked['bytes'];
    if (bytes is! Uint8List ||
        bytes.isEmpty ||
        bytes.length > 10 * 1024 * 1024) {
      throw Exception('Dokumen tidak valid atau melebihi 10 MB.');
    }
    final request =
        http.MultipartRequest(
            'POST',
            Uri.parse('$_root/teacher/materials/extract'),
          )
          ..headers.addAll({
            'Accept': 'application/json',
            'Authorization': 'Bearer ${widget.token}',
          })
          ..files.add(
            http.MultipartFile.fromBytes('document', bytes, filename: name),
          );
    final streamed = await _client
        .send(request)
        .timeout(const Duration(seconds: 35));
    if (streamed.statusCode == 401) {
      widget.onLogout();
      throw Exception('Sesi Guru tidak lagi dapat digunakan.');
    }
    final response = await http.Response.fromStream(streamed);
    final result = jsonDecode(response.body) as Map<String, dynamic>;
    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw Exception(
        result['message']?.toString() ?? 'Ekstraksi dokumen gagal.',
      );
    }
    return (result['data'] as Map<String, dynamic>)['text']?.toString();
  }

  Future<void> _editMaterial(Map<String, dynamic> material) async {
    _title.text = material['title']?.toString() ?? '';
    _description.text = material['description']?.toString() ?? '';
    _body.text = material['body']?.toString() ?? '';
    final inclusive = material['inclusive_content'] as Map<String, dynamic>?;
    _simplified.text = inclusive?['simplified_body']?.toString() ?? '';
    final materialId = material['id'];
    var externalApproved = false;
    final result = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      builder: (context) => StatefulBuilder(
        builder: (context, setSheet) => Padding(
          padding: EdgeInsets.fromLTRB(
            20,
            20,
            20,
            MediaQuery.viewInsetsOf(context).bottom + 20,
          ),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(
                  'Ubah materi draft',
                  style: Theme.of(context).textTheme.titleLarge,
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: _title,
                  decoration: const InputDecoration(labelText: 'Judul materi'),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: _description,
                  minLines: 2,
                  maxLines: 4,
                  decoration: const InputDecoration(labelText: 'Deskripsi'),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: _body,
                  minLines: 6,
                  maxLines: 14,
                  decoration: const InputDecoration(
                    labelText: 'Isi materi asli',
                  ),
                ),
                const SizedBox(height: 12),
                OutlinedButton(
                  onPressed: () async {
                    try {
                      await _request('PATCH', 'materials/$materialId', {
                        'title': _title.text.trim(),
                        'description': _description.text.trim(),
                        'body': _body.text,
                      });
                      setSheet(() {});
                      _message('Isi asli tersimpan sebagai draft.');
                    } catch (e) {
                      _message(e.toString());
                    }
                  },
                  child: const Text('Simpan perubahan draft'),
                ),
                CheckboxListTile(
                  value: externalApproved,
                  onChanged: (value) =>
                      setSheet(() => externalApproved = value ?? false),
                  title: const Text(
                    'Saya menyetujui pengiriman teks materi ini ke penyedia AI eksternal',
                  ),
                  subtitle: const Text(
                    'Persetujuan berlaku untuk permintaan simplifikasi ini saja. Konten asli tidak ditimpa.',
                  ),
                  controlAffinity: ListTileControlAffinity.leading,
                  contentPadding: EdgeInsets.zero,
                ),
                FilledButton(
                  onPressed: externalApproved
                      ? () async {
                          try {
                            await _request(
                              'POST',
                              'materials/$materialId/simplification',
                              {'external_processing_approved': true},
                            );
                            if (context.mounted) {
                              Navigator.pop(context, 'refresh');
                            }
                          } catch (e) {
                            _message(e.toString());
                          }
                        }
                      : null,
                  child: const Text('Buat draft simplifikasi AI'),
                ),
                if (inclusive?['revision_id'] != null) ...[
                  const SizedBox(height: 12),
                  const Text(
                    'Perbandingan · Asli / Simplifikasi',
                    style: TextStyle(fontWeight: FontWeight.w700),
                  ),
                  Text('ASLI\n${material['body'] ?? ''}'),
                  TextField(
                    controller: _simplified,
                    minLines: 5,
                    maxLines: 12,
                    decoration: const InputDecoration(
                      labelText: 'Tinjau dan edit hasil simplifikasi',
                    ),
                  ),
                  ValueListenableBuilder<TextEditingValue>(
                    valueListenable: _simplified,
                    builder: (context, value, _) => Card(
                      color: AksesKelasColors.paper,
                      child: Padding(
                        padding: const EdgeInsets.all(16),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text(
                              'Pratinjau baca Siswa · Mode Sederhana',
                              style: TextStyle(fontWeight: FontWeight.w700),
                            ),
                            const SizedBox(height: 8),
                            Text(
                              value.text.isEmpty
                                  ? 'Pratinjau muncul setelah tersedia hasil tinjauan.'
                                  : value.text,
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                  OutlinedButton(
                    onPressed: () async {
                      try {
                        await _request(
                          'POST',
                          'materials/$materialId/simplification/${inclusive!['revision_id']}/save',
                          {'simplified_body': _simplified.text},
                        );
                        await _load();
                        setSheet(() {});
                      } catch (e) {
                        _message(e.toString());
                      }
                    },
                    child: const Text('Simpan hasil tinjauan'),
                  ),
                ],
                OutlinedButton(
                  onPressed: () => _showAccessibilityFindings(materialId),
                  child: const Text('Periksa aksesibilitas'),
                ),
                if (inclusive?['revision_id'] != null)
                  FilledButton(
                    onPressed: () async {
                      try {
                        await _request(
                          'POST',
                          'materials/$materialId/simplification/${inclusive!['revision_id']}/approve',
                        );
                        if (material['status'] == 'draft') {
                          await _request(
                            'POST',
                            'materials/$materialId/publish',
                          );
                        }
                        await _load();
                        if (context.mounted) Navigator.pop(context);
                      } catch (e) {
                        _message(e.toString());
                      }
                    },
                    child: Text(
                      material['status'] == 'draft'
                          ? 'Setujui dan publikasikan'
                          : 'Setujui versi siswa',
                    ),
                  ),
              ],
            ),
          ),
        ),
      ),
    );
    if (result != null) await _load();
  }

  void _message(String value) {
    if (mounted) {
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(value)));
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: const Text('Studio Konten Inklusif'),
      actions: [
        IconButton(
          tooltip: 'Keluar',
          onPressed: widget.onLogout,
          icon: const Icon(Icons.logout),
        ),
      ],
    ),
    body: RefreshIndicator(
      onRefresh: _load,
      child: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
          ? ListView(
              children: [
                Padding(
                  padding: const EdgeInsets.all(24),
                  child: Column(
                    children: [
                      Text(_error!),
                      TextButton(
                        onPressed: _load,
                        child: const Text('Coba lagi'),
                      ),
                    ],
                  ),
                ),
              ],
            )
          : ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Text(
                  'Materi kelas yang ditugaskan',
                  style: Theme.of(context).textTheme.headlineSmall,
                ),
                const SizedBox(height: 8),
                const Text(
                  'Simpan draft, tinjau hasil bantuan AI, jalankan pemeriksaan aksesibilitas, lalu setujui publikasi secara eksplisit.',
                ),
                const SizedBox(height: 16),
                DropdownButtonFormField<String>(
                  initialValue: _statusFilter,
                  decoration: const InputDecoration(labelText: 'Filter status'),
                  items: const [
                    DropdownMenuItem(value: '', child: Text('Semua status')),
                    DropdownMenuItem(value: 'draft', child: Text('Draft')),
                    DropdownMenuItem(
                      value: 'published',
                      child: Text('Diterbitkan'),
                    ),
                    DropdownMenuItem(
                      value: 'archived',
                      child: Text('Diarsipkan'),
                    ),
                  ],
                  onChanged: (value) {
                    setState(() => _statusFilter = value ?? '');
                    _load();
                  },
                ),
                const SizedBox(height: 8),
                FilledButton.icon(
                  onPressed: _busy || _mappings.isEmpty ? null : _createDraft,
                  icon: const Icon(Icons.add),
                  label: const Text('Buat draft teks'),
                ),
                if (_mappings.isEmpty)
                  const Padding(
                    padding: EdgeInsets.symmetric(vertical: 20),
                    child: Text(
                      'Belum ada penugasan kelas dan mata pelajaran aktif.',
                    ),
                  ),
                const SizedBox(height: 12),
                for (final material in _materials)
                  Card(
                    child: ListTile(
                      title: Text(
                        material['title']?.toString() ?? 'Materi tanpa judul',
                      ),
                      subtitle: Text(
                        '${material['subject']?['name'] ?? 'Mata pelajaran'} · ${material['status'] ?? 'draft'}',
                      ),
                      trailing: const AppIcon(
                        name: AppIconName.arrowRight,
                        size: 18,
                      ),
                      onTap: () => _showMaterial(material),
                    ),
                  ),
              ],
            ),
    ),
  );
}
