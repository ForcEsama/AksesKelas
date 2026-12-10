import 'dart:convert';

import 'package:http/http.dart' as http;

/// Small authenticated client for the existing, role-scoped Teacher API.
class TeacherWorkspaceApi {
  TeacherWorkspaceApi({
    required String apiBaseUrl,
    required this.token,
    required this.client,
  }) : root = apiBaseUrl.replaceFirst(RegExp(r'/+$'), '');

  final String root;
  final String token;
  final http.Client client;

  Future<Map<String, dynamic>> request(
    String method,
    String path, {
    Map<String, dynamic>? query,
    Map<String, dynamic>? body,
  }) async {
    final uri = Uri.parse('$root/teacher/$path').replace(
      queryParameters: query?.map((key, value) => MapEntry(key, '$value')),
    );
    final headers = {
      'Accept': 'application/json',
      'Authorization': 'Bearer $token',
      if (body != null) 'Content-Type': 'application/json',
    };
    final response = switch (method) {
      'POST' => await client.post(
        uri,
        headers: headers,
        body: jsonEncode(body ?? {}),
      ),
      'PATCH' => await client.patch(
        uri,
        headers: headers,
        body: jsonEncode(body ?? {}),
      ),
      'DELETE' => await client.delete(uri, headers: headers),
      _ => await client.get(uri, headers: headers),
    };
    Map<String, dynamic> decoded;
    try {
      decoded = jsonDecode(response.body) as Map<String, dynamic>;
    } on FormatException {
      decoded = {};
    } on TypeError {
      decoded = {};
    }
    if (response.statusCode == 401) {
      throw TeacherSessionExpired();
    }
    if (response.statusCode < 200 || response.statusCode >= 300) {
      final message = decoded['message']?.toString();
      throw TeacherApiException(
        response.statusCode,
        message?.isNotEmpty == true
            ? message!
            : 'Permintaan gagal (${response.statusCode}).',
      );
    }
    final data = decoded['data'];
    return data is Map<String, dynamic> ? data : {'items': data ?? []};
  }
}

class TeacherApiException implements Exception {
  const TeacherApiException(this.statusCode, this.message);

  final int statusCode;
  final String message;

  @override
  String toString() => message;
}

class TeacherSessionExpired implements Exception {}

List<Map<String, dynamic>> teacherItems(dynamic value) =>
    value is List ? value.whereType<Map<String, dynamic>>().toList() : const [];
