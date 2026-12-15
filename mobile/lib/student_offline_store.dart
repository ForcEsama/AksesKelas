import 'dart:convert';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;

/// App-private, account-scoped offline material cache and retryable sync queue
/// implementing limited offline learning & synchronization (BRD BR-18).
class StudentOfflineStore {
  StudentOfflineStore._();

  static const _storage = FlutterSecureStorage();
  static const _maxOfflineMaterials = 20;
  static final Map<String, Map<String, dynamic>> _memMaterials = {};
  static final Map<String, List<Map<String, dynamic>>> _memQueue = {};

  static String _matKey(String token, String materialId) =>
      'ak_offline_mat_${token.hashCode}_$materialId';

  static String _indexKey(String token) =>
      'ak_offline_idx_${token.hashCode}';

  static String _queueKey(String token) =>
      'ak_offline_queue_${token.hashCode}';

  static Future<bool> isSaved(String token, String materialId) async {
    final key = _matKey(token, materialId);
    if (_memMaterials.containsKey(key)) return true;
    try {
      final raw = await _storage.read(key: key);
      return raw != null && raw.isNotEmpty;
    } catch (_) {
      return false;
    }
  }

  static Future<void> saveMaterial(
    String token,
    String materialId,
    Map<String, dynamic> material,
  ) async {
    final snapshot = <String, dynamic>{
      'id': material['id'],
      'title': material['title'],
      'description': material['description'],
      'content_type': material['content_type'],
      'body': material['body'],
      'simplified_body': material['simplified_body'],
      'external_url': material['external_url'],
      'published_at': material['published_at'],
      'subject': material['subject'],
      'is_bookmarked': material['is_bookmarked'],
      'is_completed': material['is_completed'],
      'attachments': const <dynamic>[],
      'offline_saved_at': DateTime.now().toIso8601String(),
    };
    final key = _matKey(token, materialId);
    _memMaterials[key] = snapshot;
    try {
      await _storage.write(key: key, value: jsonEncode(snapshot));
      final idxRaw = await _storage.read(key: _indexKey(token));
      final ids = idxRaw != null
          ? (jsonDecode(idxRaw) as List).map((e) => '$e').toList()
          : <String>[];
      ids.remove(materialId);
      ids.insert(0, materialId);
      while (ids.length > _maxOfflineMaterials) {
        final evicted = ids.removeLast();
        _memMaterials.remove(_matKey(token, evicted));
        await _storage.delete(key: _matKey(token, evicted));
      }
      await _storage.write(key: _indexKey(token), value: jsonEncode(ids));
    } catch (_) {
      // Keep in-memory copy when platform secure storage is unavailable.
    }
  }

  static Future<void> removeMaterial(String token, String materialId) async {
    final key = _matKey(token, materialId);
    _memMaterials.remove(key);
    try {
      await _storage.delete(key: key);
      final idxRaw = await _storage.read(key: _indexKey(token));
      if (idxRaw != null) {
        final ids = (jsonDecode(idxRaw) as List).map((e) => '$e').toList()
          ..remove(materialId);
        await _storage.write(key: _indexKey(token), value: jsonEncode(ids));
      }
    } catch (_) {}
  }

  static Future<Map<String, dynamic>?> getMaterial(
    String token,
    String materialId,
  ) async {
    final key = _matKey(token, materialId);
    if (_memMaterials.containsKey(key)) {
      return Map<String, dynamic>.from(_memMaterials[key]!);
    }
    try {
      final raw = await _storage.read(key: key);
      if (raw == null || raw.isEmpty) return null;
      final decoded = jsonDecode(raw);
      if (decoded is Map<String, dynamic>) {
        _memMaterials[key] = decoded;
        return Map<String, dynamic>.from(decoded);
      }
    } catch (_) {}
    return null;
  }

  /// Queues an approved offline action (e.g. material progress or bookmark) for
  /// idempotent retry once network connectivity is restored.
  static Future<void> enqueueAction(
    String token, {
    required String path,
    required Map<String, dynamic> payload,
  }) async {
    final qKey = _queueKey(token);
    final list = List<Map<String, dynamic>>.from(_memQueue[qKey] ?? const []);
    list.removeWhere((item) => item['path'] == path);
    list.add({
      'path': path,
      'payload': payload,
      'queued_at': DateTime.now().toIso8601String(),
    });
    _memQueue[qKey] = list;
    try {
      await _storage.write(key: qKey, value: jsonEncode(list));
    } catch (_) {}
  }

  /// Flushes any queued offline actions silently against the authenticated API.
  static Future<int> flushQueue({
    required String token,
    required http.Client client,
    required String apiRoot,
  }) async {
    final qKey = _queueKey(token);
    var items = List<Map<String, dynamic>>.from(_memQueue[qKey] ?? const []);
    if (items.isEmpty) {
      try {
        final raw = await _storage.read(key: qKey);
        if (raw != null && raw.isNotEmpty) {
          items = (jsonDecode(raw) as List)
              .whereType<Map<String, dynamic>>()
              .toList();
        }
      } catch (_) {}
    }
    if (items.isEmpty) return 0;

    final root = apiRoot.replaceFirst(RegExp(r'/+$'), '');
    final remaining = <Map<String, dynamic>>[];
    var synced = 0;

    for (final item in items) {
      final path = '${item['path'] ?? ''}';
      if (path.isEmpty) continue;
      try {
        final res = await client
            .post(
              Uri.parse('$root$path'),
              headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'Authorization': 'Bearer $token',
              },
              body: jsonEncode(item['payload'] ?? const <String, dynamic>{}),
            )
            .timeout(const Duration(seconds: 10));
        if (res.statusCode >= 200 && res.statusCode < 300) {
          synced++;
        } else if (res.statusCode >= 500) {
          remaining.add(item);
        }
      } catch (_) {
        remaining.add(item);
      }
    }

    _memQueue[qKey] = remaining;
    try {
      await _storage.write(key: qKey, value: jsonEncode(remaining));
    } catch (_) {}
    return synced;
  }
}
