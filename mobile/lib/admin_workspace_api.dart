import 'dart:convert';

import 'package:http/http.dart' as http;

class AdminSessionExpired implements Exception {}

class AdminApiException implements Exception {
  const AdminApiException(this.statusCode, this.message);

  final int statusCode;
  final String message;

  @override
  String toString() => message;
}

/// Authenticated access to the existing Administrator API surface.
class AdminWorkspaceApi {
  AdminWorkspaceApi({
    required String apiBaseUrl,
    required this.token,
    http.Client? client,
  }) : _root = apiBaseUrl.replaceFirst(RegExp(r'/+$'), ''),
       _client = client ?? http.Client(),
       _ownsClient = client == null;

  final String _root;
  final String token;
  final http.Client _client;
  final bool _ownsClient;

  Future<Map<String, dynamic>> request(
    String method,
    String path, {
    Map<String, Object?>? query,
    Map<String, Object?>? body,
  }) async {
    final uri =
        Uri.parse(
          path.startsWith('/') ? '$_root$path' : '$_root/admin/$path',
        ).replace(
          queryParameters: query?.map((key, value) => MapEntry(key, '$value')),
        );
    final headers = {
      'Accept': 'application/json',
      'Authorization': 'Bearer $token',
      if (body != null) 'Content-Type': 'application/json',
    };
    final response = switch (method) {
      'POST' => await _client.post(
        uri,
        headers: headers,
        body: jsonEncode(body),
      ),
      'PUT' => await _client.put(uri, headers: headers, body: jsonEncode(body)),
      'PATCH' => await _client.patch(
        uri,
        headers: headers,
        body: jsonEncode(body),
      ),
      'DELETE' => await _client.delete(
        uri,
        headers: headers,
        body: body == null ? null : jsonEncode(body),
      ),
      _ => await _client.get(uri, headers: headers),
    };

    Map<String, dynamic> decoded;
    try {
      decoded = jsonDecode(response.body) as Map<String, dynamic>;
    } on FormatException {
      decoded = {};
    } on TypeError {
      decoded = {};
    }
    if (response.statusCode == 401) throw AdminSessionExpired();
    if (response.statusCode < 200 || response.statusCode >= 300) {
      final errors = decoded['errors'];
      final fieldMessage = errors is Map
          ? errors.values
                .expand((value) => value is List ? value : [value])
                .firstOrNull
          : null;
      throw AdminApiException(
        response.statusCode,
        fieldMessage?.toString() ??
            decoded['message']?.toString() ??
            'Permintaan gagal (HTTP ${response.statusCode}).',
      );
    }
    final data = decoded['data'];
    if (data is Map<String, dynamic>) return data;
    return {'items': data is List ? data : []};
  }

  void close() {
    if (_ownsClient) _client.close();
  }
}

extension _FirstOrNull<T> on Iterable<T> {
  T? get firstOrNull => isEmpty ? null : first;
}

List<Map<String, dynamic>> adminRows(Object? value) =>
    value is List ? value.whereType<Map<String, dynamic>>().toList() : const [];
