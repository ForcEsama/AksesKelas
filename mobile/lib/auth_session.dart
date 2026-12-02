import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:flutter/services.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;

const authTokenKey = 'akseskelas_sanctum_token';
const authValidRoles = {'admin', 'teacher', 'student'};

abstract interface class AuthTokenStore {
  Future<String?> read();

  Future<void> write(String token);

  Future<void> delete();
}

class FlutterSecureAuthTokenStore implements AuthTokenStore {
  const FlutterSecureAuthTokenStore({
    this._storage = const FlutterSecureStorage(),
  });

  final FlutterSecureStorage _storage;

  @override
  Future<String?> read() => _storage.read(key: authTokenKey);

  @override
  Future<void> write(String token) =>
      _storage.write(key: authTokenKey, value: token);

  @override
  Future<void> delete() => _storage.delete(key: authTokenKey);
}

enum SessionRestoreStatus {
  noSavedToken,
  restored,
  expired,
  invalidRole,
  timeout,
  offline,
  serverError,
  invalidResponse,
  storageError,
  unavailable,
}

class SessionRestoreResult {
  const SessionRestoreResult({
    required this.status,
    this.token,
    this.user,
    this.role,
  });

  final SessionRestoreStatus status;
  final String? token;
  final Map<String, dynamic>? user;
  final String? role;
}

class AuthSessionManager {
  AuthSessionManager({
    required String apiBaseUrl,
    AuthTokenStore? tokenStore,
    http.Client? client,
    this._requestTimeout = const Duration(seconds: 15),
  }) : _apiBaseUrl = apiBaseUrl.replaceFirst(RegExp(r'/+$'), ''),
       _tokenStore = tokenStore ?? const FlutterSecureAuthTokenStore(),
       _client = client ?? http.Client(),
       _ownsClient = client == null;

  final String _apiBaseUrl;
  final AuthTokenStore _tokenStore;
  final http.Client _client;
  final bool _ownsClient;
  final Duration _requestTimeout;

  http.Client get client => _client;

  Uri endpoint(String path) => Uri.parse('$_apiBaseUrl/$path');

  Future<SessionRestoreResult> restore() async {
    String? savedToken;

    try {
      savedToken = await _tokenStore.read();
    } on PlatformException {
      return const SessionRestoreResult(
        status: SessionRestoreStatus.storageError,
      );
    }

    if (savedToken == null || savedToken.isEmpty) {
      return const SessionRestoreResult(
        status: SessionRestoreStatus.noSavedToken,
      );
    }

    try {
      final response = await _client
          .get(
            endpoint('user'),
            headers: {
              'Authorization': 'Bearer $savedToken',
              'Accept': 'application/json',
            },
          )
          .timeout(_requestTimeout);

      if (response.statusCode == 200) {
        final decoded = jsonDecode(response.body);
        if (decoded is! Map<String, dynamic> ||
            decoded['user'] is! Map<String, dynamic>) {
          return const SessionRestoreResult(
            status: SessionRestoreStatus.invalidResponse,
          );
        }

        final user = decoded['user'] as Map<String, dynamic>;
        final role = parseRole(user['roles']);
        if (role == null) {
          await revokeToken(savedToken);
          await _tokenStore.delete();
          return const SessionRestoreResult(
            status: SessionRestoreStatus.invalidRole,
          );
        }

        return SessionRestoreResult(
          status: SessionRestoreStatus.restored,
          token: savedToken,
          user: user,
          role: role,
        );
      }

      if (response.statusCode == 401 || response.statusCode == 403) {
        await _tokenStore.delete();
        return const SessionRestoreResult(status: SessionRestoreStatus.expired);
      }

      if (response.statusCode >= 500) {
        return const SessionRestoreResult(
          status: SessionRestoreStatus.serverError,
        );
      }

      return const SessionRestoreResult(
        status: SessionRestoreStatus.unavailable,
      );
    } on TimeoutException {
      return const SessionRestoreResult(status: SessionRestoreStatus.timeout);
    } on SocketException {
      return const SessionRestoreResult(status: SessionRestoreStatus.offline);
    } on http.ClientException {
      return const SessionRestoreResult(status: SessionRestoreStatus.offline);
    } on FormatException {
      return const SessionRestoreResult(
        status: SessionRestoreStatus.invalidResponse,
      );
    } on PlatformException {
      return const SessionRestoreResult(
        status: SessionRestoreStatus.storageError,
      );
    }
  }

  String? parseRole(dynamic roles) {
    if (roles is! List || roles.length != 1) return null;
    final item = roles.first;
    final slug = item is Map<String, dynamic> ? item['slug'] : null;
    return slug is String && authValidRoles.contains(slug) ? slug : null;
  }

  Future<void> storeToken(String token) => _tokenStore.write(token);

  Future<void> clearToken() => _tokenStore.delete();

  Future<bool> revokeToken(String token) async {
    try {
      final response = await _client
          .post(
            endpoint('logout'),
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer $token',
            },
          )
          .timeout(const Duration(seconds: 10));

      return response.statusCode >= 200 && response.statusCode < 300 ||
          response.statusCode == 401;
    } on TimeoutException {
      return false;
    } on SocketException {
      return false;
    } on http.ClientException {
      return false;
    }
  }

  Future<bool> logout(String? token) async {
    var revoked = token == null;

    try {
      if (token != null) revoked = await revokeToken(token);
    } finally {
      await _tokenStore.delete();
    }

    return revoked;
  }

  void dispose() {
    if (_ownsClient) _client.close();
  }
}
