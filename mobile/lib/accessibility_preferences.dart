import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;

const accessibilityPreferenceDefaults = <String, Object>{
  'font_size': 'default',
  'font_family': 'poppins',
  'contrast_mode': 'standard',
  'line_spacing': 'normal',
  'paragraph_spacing': 'normal',
  'preferred_material_format': 'automatic',
  'audio_playback_speed': 1.0,
};

class AccessibilityPreferences {
  const AccessibilityPreferences({
    required this.fontSize,
    required this.fontFamily,
    required this.contrastMode,
    required this.lineSpacing,
    required this.paragraphSpacing,
    required this.preferredMaterialFormat,
    required this.audioPlaybackSpeed,
  });

  factory AccessibilityPreferences.defaults() =>
      AccessibilityPreferences.fromJson(accessibilityPreferenceDefaults);

  factory AccessibilityPreferences.fromJson(Map<String, dynamic> json) {
    final merged = {...accessibilityPreferenceDefaults, ...json};
    final speedValue = merged['audio_playback_speed'];
    final speed = speedValue is num
        ? speedValue.toDouble()
        : double.tryParse('$speedValue');
    if (speed == null ||
        !const [0.75, 1.0, 1.25, 1.5, 1.75, 2.0].contains(speed)) {
      throw const FormatException('Kecepatan audio dari server tidak valid.');
    }

    return AccessibilityPreferences(
      fontSize: _enumValue('font_size', merged['font_size'], const {
        'default',
        'large',
        'larger',
      }),
      fontFamily: _enumValue('font_family', merged['font_family'], const {
        'poppins',
        'system',
      }),
      contrastMode: _enumValue('contrast_mode', merged['contrast_mode'], const {
        'standard',
        'high',
      }),
      lineSpacing: _enumValue('line_spacing', merged['line_spacing'], const {
        'normal',
        'relaxed',
        'wide',
      }),
      paragraphSpacing: _enumValue(
        'paragraph_spacing',
        merged['paragraph_spacing'],
        const {'normal', 'relaxed', 'wide'},
      ),
      preferredMaterialFormat: _enumValue(
        'preferred_material_format',
        merged['preferred_material_format'],
        const {'automatic', 'text', 'audio', 'visual', 'simplified'},
      ),
      audioPlaybackSpeed: speed,
    );
  }

  final String fontSize;
  final String fontFamily;
  final String contrastMode;
  final String lineSpacing;
  final String paragraphSpacing;
  final String preferredMaterialFormat;
  final double audioPlaybackSpeed;

  Map<String, dynamic> toJson() => {
    'font_size': fontSize,
    'font_family': fontFamily,
    'contrast_mode': contrastMode,
    'line_spacing': lineSpacing,
    'paragraph_spacing': paragraphSpacing,
    'preferred_material_format': preferredMaterialFormat,
    'audio_playback_speed': audioPlaybackSpeed,
  };

  AccessibilityPreferences copyWith({
    String? fontSize,
    String? fontFamily,
    String? contrastMode,
    String? lineSpacing,
    String? paragraphSpacing,
    String? preferredMaterialFormat,
    double? audioPlaybackSpeed,
  }) => AccessibilityPreferences(
    fontSize: fontSize ?? this.fontSize,
    fontFamily: fontFamily ?? this.fontFamily,
    contrastMode: contrastMode ?? this.contrastMode,
    lineSpacing: lineSpacing ?? this.lineSpacing,
    paragraphSpacing: paragraphSpacing ?? this.paragraphSpacing,
    preferredMaterialFormat:
        preferredMaterialFormat ?? this.preferredMaterialFormat,
    audioPlaybackSpeed: audioPlaybackSpeed ?? this.audioPlaybackSpeed,
  );

  bool sameAs(AccessibilityPreferences other) =>
      fontSize == other.fontSize &&
      fontFamily == other.fontFamily &&
      contrastMode == other.contrastMode &&
      lineSpacing == other.lineSpacing &&
      paragraphSpacing == other.paragraphSpacing &&
      preferredMaterialFormat == other.preferredMaterialFormat &&
      audioPlaybackSpeed == other.audioPlaybackSpeed;

  Map<String, dynamic> changesFrom(AccessibilityPreferences confirmed) {
    final values = toJson();
    final previous = confirmed.toJson();
    return {
      for (final entry in values.entries)
        if (entry.value != previous[entry.key]) entry.key: entry.value,
    };
  }

  static String _enumValue(String field, Object? value, Set<String> allowed) {
    if (value is String && allowed.contains(value)) return value;
    throw FormatException('Nilai $field dari server tidak valid.');
  }
}

class AccessibilityPreferencesApiException implements Exception {
  const AccessibilityPreferencesApiException(this.statusCode, this.message);

  final int statusCode;
  final String message;
}

class AccessibilityPreferencesRepository {
  AccessibilityPreferencesRepository({
    required this._client,
    this.timeout = const Duration(seconds: 15),
  });

  final http.Client _client;
  final Duration timeout;

  Future<AccessibilityPreferences> fetch(Uri endpoint, String token) =>
      _send(endpoint, token, method: 'GET');

  Future<AccessibilityPreferences> update(
    Uri endpoint,
    String token,
    AccessibilityPreferences preferences, {
    AccessibilityPreferences? baseline,
  }) => _send(
    endpoint,
    token,
    method: 'PATCH',
    body: baseline == null
        ? preferences.toJson()
        : preferences.changesFrom(baseline),
  );

  Future<AccessibilityPreferences> reset(Uri endpoint, String token) =>
      _send(endpoint, token, method: 'POST', body: const {});

  Future<AccessibilityPreferences> _send(
    Uri endpoint,
    String token, {
    required String method,
    Map<String, dynamic>? body,
  }) async {
    final headers = <String, String>{
      'Accept': 'application/json',
      'Authorization': 'Bearer $token',
      if (body != null) 'Content-Type': 'application/json',
    };
    final response = await switch (method) {
      'GET' => _client.get(endpoint, headers: headers).timeout(timeout),
      'PATCH' =>
        _client
            .patch(endpoint, headers: headers, body: jsonEncode(body))
            .timeout(timeout),
      'POST' =>
        _client
            .post(endpoint, headers: headers, body: jsonEncode(body))
            .timeout(timeout),
      _ => throw ArgumentError.value(method, 'method'),
    };

    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw AccessibilityPreferencesApiException(
        response.statusCode,
        _errorMessage(response),
      );
    }

    final decoded = jsonDecode(response.body);
    if (decoded is! Map<String, dynamic> ||
        decoded['data'] is! Map<String, dynamic>) {
      throw const FormatException(
        'Format preferensi aksesibilitas dari server tidak valid.',
      );
    }
    return AccessibilityPreferences.fromJson(
      decoded['data'] as Map<String, dynamic>,
    );
  }

  String _errorMessage(http.Response response) {
    try {
      final decoded = jsonDecode(response.body);
      if (decoded is Map<String, dynamic>) {
        final errors = decoded['errors'];
        if (errors is Map<String, dynamic>) {
          for (final messages in errors.values) {
            if (messages is List && messages.isNotEmpty) {
              return '$messages'.replaceAll(RegExp(r'^\[|\]$'), '');
            }
          }
        }
        if (decoded['message'] is String) return decoded['message'] as String;
      }
    } on FormatException {
      // Use a status-specific message when the server did not return JSON.
    }

    return switch (response.statusCode) {
      401 => 'Sesi telah berakhir. Silakan masuk kembali.',
      403 => 'Akun ini tidak memiliki akses ke pengaturan tersebut.',
      404 => 'Layanan pengaturan aksesibilitas tidak ditemukan.',
      422 => 'Periksa kembali nilai preferensi yang dipilih.',
      >= 500 => 'Server mengalami kendala. Coba lagi beberapa saat.',
      _ => 'Pengaturan belum dapat diproses (HTTP ${response.statusCode}).',
    };
  }
}

String accessibilityNetworkMessage(Object error) => switch (error) {
  TimeoutException() => 'Koneksi ke server terlalu lama. Coba lagi.',
  SocketException() =>
    'Tidak dapat menjangkau server. Periksa koneksi internet.',
  http.ClientException() => 'Koneksi HTTP gagal. Periksa koneksi internet.',
  FormatException() => 'Respons pengaturan aksesibilitas tidak dapat dibaca.',
  _ => 'Pengaturan belum dapat dimuat. Coba lagi.',
};
