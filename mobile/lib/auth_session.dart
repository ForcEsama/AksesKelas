import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:flutter/services.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;

const authTokenKey = 'akseskelas_sanctum_token';
const authUserKey = 'akseskelas_cached_user';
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
    FlutterSecureStorage? userStorage,
    http.Client? client,
    this._requestTimeout = const Duration(seconds: 12),
  }) : _apiBaseUrl = apiBaseUrl.replaceFirst(RegExp(r'/+$'), ''),
       _tokenStore = tokenStore ?? const FlutterSecureAuthTokenStore(),
       _userStorage = tokenStore == null
           ? (userStorage ?? const FlutterSecureStorage())
           : userStorage,
       _client = client ?? http.Client(),
       _ownsClient = client == null;

  final String _apiBaseUrl;
  final AuthTokenStore _tokenStore;
  final FlutterSecureStorage? _userStorage;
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

        await storeCachedUser(user);

        return SessionRestoreResult(
          status: SessionRestoreStatus.restored,
          token: savedToken,
          user: user,
          role: role,
        );
      }

      if (response.statusCode == 401 || response.statusCode == 403) {
        await _tokenStore.delete();
        await clearCachedUser();
        return const SessionRestoreResult(status: SessionRestoreStatus.expired);
      }

      if (response.statusCode >= 500) {
        return await _fallbackToCachedSession(
          savedToken,
          SessionRestoreStatus.serverError,
        );
      }

      return const SessionRestoreResult(
        status: SessionRestoreStatus.unavailable,
      );
    } on TimeoutException {
      return _fallbackToCachedSession(savedToken, SessionRestoreStatus.timeout);
    } on SocketException {
      return _fallbackToCachedSession(savedToken, SessionRestoreStatus.offline);
    } on http.ClientException {
      return _fallbackToCachedSession(savedToken, SessionRestoreStatus.offline);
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

  Future<void> clearToken() async {
    await _tokenStore.delete();
    await clearCachedUser();
  }

  Future<void> storeCachedUser(Map<String, dynamic> user) async {
    final storage = _userStorage;
    if (storage == null) return;
    try {
      await storage.write(key: authUserKey, value: jsonEncode(user));
    } on PlatformException {
      // Ignore cache write errors; token remains valid.
    } on MissingPluginException {
      // Ignore in widget tests without secure storage bindings.
    }
  }

  Future<void> clearCachedUser() async {
    final storage = _userStorage;
    if (storage == null) return;
    try {
      await storage.delete(key: authUserKey);
    } on PlatformException {
      // Ignore cache delete errors.
    } on MissingPluginException {
      // Ignore in widget tests.
    }
  }

  Future<SessionRestoreResult> _fallbackToCachedSession(
    String savedToken,
    SessionRestoreStatus fallbackStatus,
  ) async {
    final storage = _userStorage;
    if (storage == null) {
      return SessionRestoreResult(status: fallbackStatus);
    }
    try {
      final raw = await storage.read(key: authUserKey);
      if (raw == null || raw.isEmpty) {
        return SessionRestoreResult(status: fallbackStatus);
      }
      final decoded = jsonDecode(raw);
      if (decoded is! Map<String, dynamic>) {
        return SessionRestoreResult(status: fallbackStatus);
      }
      final role = parseRole(decoded['roles']);
      if (role == null) {
        return SessionRestoreResult(status: fallbackStatus);
      }
      return SessionRestoreResult(
        status: SessionRestoreStatus.restored,
        token: savedToken,
        user: decoded,
        role: role,
      );
    } on PlatformException {
      return SessionRestoreResult(status: fallbackStatus);
    } on MissingPluginException {
      return SessionRestoreResult(status: fallbackStatus);
    } on FormatException {
      return SessionRestoreResult(status: fallbackStatus);
    }
  }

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
      await clearCachedUser();
    }

    return revoked;
  }

  void dispose() {
    if (_ownsClient) _client.close();
  }
}
