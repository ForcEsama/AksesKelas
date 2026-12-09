import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;
import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';
import 'package:video_player/video_player.dart';

import 'accessibility_preferences.dart';
import 'app_icon.dart';
import 'app_theme.dart';
import 'student_accessibility_state.dart';
import 'local_speech.dart';

/// Parsed metadata for a verified external educational video inside [VIDEO PEMBELAJARAN].
class ParsedMaterialVideo {
  const ParsedMaterialVideo({
    required this.title,
    required this.provider,
    required this.url,
    required this.language,
    required this.captions,
    this.youtubeId,
    this.relevance = '',
    this.summary = '',
  });

  final String title;
  final String provider;
  final Uri url;
  final String? youtubeId;
  final String language;
  final String captions;
  final String relevance;
  final String summary;

  Uri? get thumbnailUri => youtubeId == null
      ? null
      : Uri.parse('https://img.youtube.com/vi/$youtubeId/hqdefault.jpg');

  static ParsedMaterialVideo? parse(String? raw) {
    if (raw == null || raw.trim().isEmpty) return null;
    final fields = <String, String>{};

    for (final line in raw.replaceAll('\r\n', '\n').split('\n')) {
      final separator = line.indexOf(':');
      if (separator == -1) continue;
      final key = line.substring(0, separator).trim().toLowerCase();
      final value = line.substring(separator + 1).trim();
      if (key.isNotEmpty && value.isNotEmpty) {
        fields[key] = value;
      }
    }

    final rawUrl = fields['url'] ?? '';
    final uri = Uri.tryParse(rawUrl);
    final title = fields['judul'] ?? '';
    if (uri == null ||
        title.isEmpty ||
        !const {'http', 'https'}.contains(uri.scheme.toLowerCase()) ||
        uri.host.isEmpty) {
      return null;
    }

    return ParsedMaterialVideo(
      title: title,
      provider: fields['penyedia'] ?? 'Sumber edukasi terverifikasi',
      url: uri,
      youtubeId: _extractYouTubeId(uri),
      language: fields['bahasa'] ?? 'Bahasa Indonesia',
      captions:
          fields['caption'] ??
          'Gunakan fitur CC/Subtitle di pemutar YouTube bila tersedia.',
      relevance: fields['relevansi'] ?? '',
      summary: fields['ringkasan'] ?? '',
    );
  }

  static String? _extractYouTubeId(Uri uri) {
    final host = uri.host.toLowerCase().replaceFirst(RegExp(r'^www\.'), '');
    String? id;
    if (host == 'youtube.com' || host == 'm.youtube.com') {
      id = uri.queryParameters['v'];
    } else if (host == 'youtu.be' && uri.pathSegments.isNotEmpty) {
      id = uri.pathSegments.first;
    }
    if (id != null && RegExp(r'^[A-Za-z0-9_-]{11}$').hasMatch(id)) {
      return id;
    }
    return null;
  }
}

/// Parses website-format `[SECTION]` blocks from `material['body']`.
class ParsedMaterialBody {
  const ParsedMaterialBody({required this.sections, this.video});

  final Map<String, String> sections;
  final ParsedMaterialVideo? video;

  bool get hasSimplified =>
      (sections['MODE SEDERHANA'] ?? '').trim().isNotEmpty;

  bool get hasVisualNotes =>
      (sections['SARAN VISUAL & MEDIA'] ?? '').trim().isNotEmpty;

  static final _sectionHeader = RegExp(
    r'^\[([A-Z0-9 &/\-]+)\]\s*$',
    multiLine: true,
  );

  static ParsedMaterialBody? parse(String? body) {
    final text = (body ?? '').trim();
    if (text.isEmpty) return null;

    final matches = _sectionHeader.allMatches(text).toList();
    if (matches.isEmpty) return null;

    final sections = <String, String>{};
    for (var i = 0; i < matches.length; i++) {
      final match = matches[i];
      final key = match.group(1)!.trim();
      final start = match.end;
      final end = i + 1 < matches.length ? matches[i + 1].start : text.length;
      final content = text.substring(start, end).trim();
      if (content.isNotEmpty) {
        sections[key] = content;
      }
    }

    if (sections.isEmpty) return null;

    return ParsedMaterialBody(
      sections: sections,
      video: ParsedMaterialVideo.parse(sections['VIDEO PEMBELAJARAN']),
    );
  }
}

/// Swiss editorial numbered section container matching the website's `editorialRow`.
class EditorialSectionBlock extends StatelessWidget {
  const EditorialSectionBlock({
    required this.index,
    required this.kicker,
    required this.title,
    required this.child,
    super.key,
  });

  final String index;
  final String kicker;
  final String title;
  final Widget child;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.fromLTRB(16, 22, 16, 22),
    decoration: BoxDecoration(
      border: Border(
        bottom: BorderSide(color: AksesKelasColors.lineOf(context)),
      ),
    ),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          '$index / ${kicker.toUpperCase()}',
          style: TextStyle(
            color: AksesKelasColors.tealDarkOf(context),
            fontSize: 11,
            fontWeight: FontWeight.w700,
            letterSpacing: 1.2,
          ),
        ),
        const SizedBox(height: 5),
        Text(
          title,
          style: TextStyle(
            color: AksesKelasColors.navyOf(context),
            fontSize: 19,
            height: 1.2,
            fontWeight: FontWeight.w700,
            letterSpacing: -0.35,
          ),
        ),
        const SizedBox(height: 14),
        child,
      ],
    ),
  );
}

/// Renders structured editorial prose matching the website's `renderEditorialBlocks`:
/// subheadings, indented bullets, numbered lists, example callouts, and `Label: value` lines.
class EditorialProseBlocks extends StatelessWidget {
  const EditorialProseBlocks({
    required this.text,
    this.onSelectedText,
    super.key,
  });

  final String text;
  final ValueChanged<String>? onSelectedText;

  static final _bulletPattern = RegExp(r'^[-*•]\s+(.+)$');
  static final _numberedPattern = RegExp(r'^(\d+[.)]|[a-zA-Z][.)])\s+(.+)$');
  static final _headingPattern = RegExp(
    r'^(?:[A-Z]\.\s+.+|\d+\.\s+[^.]{2,72}|(?:Konsep|Pengertian|Rumus|Langkah|Ringkasan|Kesimpulan|Catatan|Latihan|Referensi|Ciri|Jenis|Struktur|Unsur|Tujuan|Sifat)[^.]{0,60}:?)$',
  );
  static final _examplePattern = RegExp(
    r'^(?:Contoh(?:\s+\d+|\s+soal|\s+penerapan)?|Kasus|Ilustrasi)\s*[:\-]',
    caseSensitive: false,
  );
  static final _labelLinePattern = RegExp(r'^([^:\n]{2,34}):\s+(.+)$');

  @override
  Widget build(BuildContext context) {
    final preferences =
        StudentAccessibilityScope.maybeOf(context)?.preferences ??
        AccessibilityPreferences.defaults();
    final highContrast = preferences.contrastMode == 'high';
    final lineHeight = switch (preferences.lineSpacing) {
      'relaxed' => 1.75,
      'wide' => 2.0,
      _ => 1.62,
    };
    final blockGap = switch (preferences.paragraphSpacing) {
      'relaxed' => 16.0,
      'wide' => 22.0,
      _ => 12.0,
    };
    final baseStyle = DefaultTextStyle.of(context).style.copyWith(
      height: lineHeight,
      color: highContrast ? Colors.black : AksesKelasColors.inkOf(context),
    );

    final lines = text
        .replaceAll('\r\n', '\n')
        .split('\n')
        .map((l) => l.trim())
        .where((l) => l.isNotEmpty)
        .toList();

    final widgets = <Widget>[];
    var i = 0;

    while (i < lines.length) {
      final line = lines[i];
      final isFirst = widgets.isEmpty;

      // Example callout block
      if (_examplePattern.hasMatch(line)) {
        final exampleLines = <String>[line];
        i++;
        while (i < lines.length &&
            !_bulletPattern.hasMatch(lines[i]) &&
            !_isSubheading(lines[i]) &&
            !_examplePattern.hasMatch(lines[i])) {
          exampleLines.add(lines[i]);
          i++;
        }
        widgets.add(
          Container(
            width: double.infinity,
            margin: EdgeInsets.only(top: isFirst ? 0 : blockGap),
            padding: const EdgeInsets.fromLTRB(14, 12, 14, 12),
            decoration: BoxDecoration(
              color: highContrast
                  ? Colors.white
                  : AksesKelasColors.surfaceOf(context),
              border: Border(
                left: BorderSide(
                  color: highContrast
                      ? Colors.black
                      : AksesKelasColors.brandOf(context),
                  width: 3,
                ),
              ),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                for (var j = 0; j < exampleLines.length; j++) ...[
                  if (j > 0) const SizedBox(height: 6),
                  _richLabeledLine(
                    exampleLines[j],
                    baseStyle,
                    highContrast: highContrast,
                    onSelectedText: onSelectedText,
                  ),
                ],
              ],
            ),
          ),
        );
        continue;
      }

      // Bullet point
      final bulletMatch = _bulletPattern.firstMatch(line);
      if (bulletMatch != null) {
        widgets.add(
          Padding(
            padding: EdgeInsets.only(top: isFirst ? 0 : 7, left: 6),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Padding(
                  padding: const EdgeInsets.only(top: 9, right: 10),
                  child: Container(
                    width: 6,
                    height: 6,
                    decoration: BoxDecoration(
                      color: highContrast
                          ? Colors.black
                          : AksesKelasColors.brandOf(context),
                      shape: BoxShape.circle,
                    ),
                  ),
                ),
                Expanded(
                  child: _richLabeledLine(
                    bulletMatch.group(1)!,
                    baseStyle,
                    highContrast: highContrast,
                    onSelectedText: onSelectedText,
                  ),
                ),
              ],
            ),
          ),
        );
        i++;
        continue;
      }

      // Subheading
      if (_isSubheading(line)) {
        final headingText = line.endsWith(':')
            ? line.substring(0, line.length - 1)
            : line;
        widgets.add(
          Padding(
            padding: EdgeInsets.only(top: isFirst ? 0 : blockGap + 8),
            child: Container(
              width: double.infinity,
              padding: const EdgeInsets.only(bottom: 6),
              decoration: BoxDecoration(
                border: Border(
                  bottom: BorderSide(
                    color: highContrast
                        ? Colors.black
                        : AksesKelasColors.lineOf(context),
                  ),
                ),
              ),
              child: SelectableText(
                headingText,
                onSelectionChanged: (selection, _) =>
                    onSelectedText?.call(selection.textInside(headingText)),
                style: baseStyle.copyWith(
                  fontSize: (baseStyle.fontSize ?? 15) + 1.5,
                  fontWeight: FontWeight.w700,
                  letterSpacing: -0.2,
                  color: highContrast
                      ? Colors.black
                      : AksesKelasColors.navyOf(context),
                ),
              ),
            ),
          ),
        );
        i++;
        continue;
      }

      // Numbered list item
      final numberedMatch = _numberedPattern.firstMatch(line);
      if (numberedMatch != null) {
        widgets.add(
          Padding(
            padding: EdgeInsets.only(top: isFirst ? 0 : 8, left: 4),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SizedBox(
                  width: 28,
                  child: Text(
                    numberedMatch.group(1)!,
                    style: baseStyle.copyWith(
                      fontWeight: FontWeight.w700,
                      color: highContrast
                          ? Colors.black
                          : AksesKelasColors.brand,
                    ),
                  ),
                ),
                Expanded(
                  child: _richLabeledLine(
                    numberedMatch.group(2)!,
                    baseStyle,
                    highContrast: highContrast,
                    onSelectedText: onSelectedText,
                  ),
                ),
              ],
            ),
          ),
        );
        i++;
        continue;
      }

      // Standard paragraph
      widgets.add(
        Padding(
          padding: EdgeInsets.only(top: isFirst ? 0 : blockGap),
          child: _richLabeledLine(
            line,
            baseStyle,
            highContrast: highContrast,
            onSelectedText: onSelectedText,
          ),
        ),
      );
      i++;
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: widgets,
    );
  }

  bool _isSubheading(String line) =>
      (line.endsWith(':') && line.length <= 76) ||
      (_headingPattern.hasMatch(line) && line.length <= 76);

  Widget _richLabeledLine(
    String line,
    TextStyle baseStyle, {
    required bool highContrast,
    ValueChanged<String>? onSelectedText,
  }) {
    final match = _labelLinePattern.firstMatch(line);
    if (match != null && !line.startsWith('http')) {
      return SelectableText.rich(
        TextSpan(
          style: baseStyle,
          children: [
            TextSpan(
              text: '${match.group(1)}: ',
              style: baseStyle.copyWith(
                fontWeight: FontWeight.w700,
                color: highContrast ? Colors.black : AksesKelasColors.navy,
              ),
            ),
            TextSpan(text: match.group(2)),
          ],
        ),
        onSelectionChanged: (selection, _) =>
            onSelectedText?.call(selection.textInside(line)),
      );
    }
    return SelectableText(
      line,
      style: baseStyle,
      onSelectionChanged: (selection, _) =>
          onSelectedText?.call(selection.textInside(line)),
    );
  }
}

/// Verified educational video card matching the website's `renderVideoCard`.
class EditorialVideoCard extends StatelessWidget {
  const EditorialVideoCard({
    required this.video,
    required this.onOpenUrl,
    super.key,
  });

  final ParsedMaterialVideo? video;
  final void Function(Uri uri) onOpenUrl;

  @override
  Widget build(BuildContext context) {
    final current = video;
    if (current == null) {
      return Container(
        width: double.infinity,
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: AksesKelasColors.surfaceOf(context),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: AksesKelasColors.lineOf(context)),
        ),
        child: Text(
          'Video pembelajaran terverifikasi belum tersedia untuk materi ini. Gunakan Mode Standar, Mode Sederhana, atau Audio (TTS) untuk mempelajari materi.',
          style: TextStyle(
            color: AksesKelasColors.mutedOf(context),
            fontSize: 13,
            height: 1.55,
          ),
        ),
      );
    }

    final thumb = current.thumbnailUri;

    return Container(
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(
        color: AksesKelasColors.surfaceOf(context),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: AksesKelasColors.lineOf(context)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (thumb != null)
            InkWell(
              onTap: () => onOpenUrl(current.url),
              child: AspectRatio(
                aspectRatio: 16 / 9,
                child: Stack(
                  fit: StackFit.expand,
                  children: [
                    Image.network(
                      thumb.toString(),
                      fit: BoxFit.cover,
                      errorBuilder: (_, _, _) => const ColoredBox(
                        color: AksesKelasColors.navy,
                        child: Center(
                          child: AppIcon(
                            name: AppIconName.play,
                            color: Colors.white70,
                            size: 40,
                          ),
                        ),
                      ),
                    ),
                    ColoredBox(color: Colors.black.withValues(alpha: 0.28)),
                    Center(
                      child: Container(
                        width: 58,
                        height: 58,
                        decoration: BoxDecoration(
                          color: AksesKelasColors.brand,
                          shape: BoxShape.circle,
                          border: Border.all(color: Colors.white, width: 2),
                        ),
                        child: const Icon(
                          Icons.play_arrow_rounded,
                          color: Colors.white,
                          size: 34,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'SUMBER VIDEO TERVERIFIKASI · ${current.provider.toUpperCase()}',
                  style: TextStyle(
                    color: AksesKelasColors.tealDarkOf(context),
                    fontSize: 10.5,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 0.9,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  current.title,
                  style: TextStyle(
                    color: AksesKelasColors.navyOf(context),
                    fontSize: 16,
                    fontWeight: FontWeight.w700,
                    height: 1.3,
                  ),
                ),
                if (current.relevance.isNotEmpty) ...[
                  const SizedBox(height: 6),
                  Text(
                    current.relevance,
                    style: TextStyle(
                      color: AksesKelasColors.inkOf(context),
                      fontSize: 13,
                      height: 1.55,
                    ),
                  ),
                ],
                const SizedBox(height: 12),
                const Divider(height: 1),
                const SizedBox(height: 12),
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Bahasa',
                            style: TextStyle(
                              fontSize: 11,
                              color: AksesKelasColors.mutedOf(context),
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            current.language,
                            style: TextStyle(
                              fontSize: 12.5,
                              fontWeight: FontWeight.w600,
                              color: AksesKelasColors.navyOf(context),
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text(
                            'Teks / Caption',
                            style: TextStyle(
                              fontSize: 11,
                              color: AksesKelasColors.muted,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            current.captions,
                            style: const TextStyle(
                              fontSize: 12.5,
                              fontWeight: FontWeight.w600,
                              color: AksesKelasColors.navy,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                if (current.summary.isNotEmpty) ...[
                  const SizedBox(height: 12),
                  const Divider(height: 1),
                  const SizedBox(height: 12),
                  const Text(
                    'RINGKASAN ISI VIDEO',
                    style: TextStyle(
                      fontSize: 10.5,
                      fontWeight: FontWeight.w700,
                      letterSpacing: 0.8,
                      color: AksesKelasColors.muted,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    current.summary,
                    style: const TextStyle(
                      fontSize: 13,
                      height: 1.55,
                      color: AksesKelasColors.ink,
                    ),
                  ),
                ],
                const SizedBox(height: 14),
                OutlinedButton.icon(
                  onPressed: () => onOpenUrl(current.url),
                  icon: const AppIcon(name: AppIconName.externalLink, size: 16),
                  label: const Text('Buka video di sumber asli'),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// Local Android speech controls for real material content and readable sections.
class EditorialLocalSpeechPanel extends StatefulWidget {
  const EditorialLocalSpeechPanel({
    required this.text,
    required this.sections,
    required this.selectedText,
    required this.initialSpeed,
    required this.audioEndpoint,
    required this.token,
    required this.client,
    this.onSessionInvalid,
    super.key,
  });

  final String text;
  final Map<String, String> sections;
  final String selectedText;
  final double initialSpeed;
  final Uri audioEndpoint;
  final String token;
  final http.Client client;
  final Future<void> Function()? onSessionInvalid;

  @override
  State<EditorialLocalSpeechPanel> createState() =>
      _EditorialLocalSpeechPanelState();
}

class _AudioPlaybackFailure implements Exception {
  const _AudioPlaybackFailure({
    this.unauthorized = false,
    required this.message,
  });

  final bool unauthorized;
  final String message;
}

class _EditorialLocalSpeechPanelState extends State<EditorialLocalSpeechPanel> {
  static const _speeds = [0.75, 1.0, 1.25, 1.5, 1.75, 2.0];
  late double _speed;
  String _section = 'all';
  String _activeText = '';
  String _status = 'Siap diputar';
  StreamSubscription<String>? _speechSubscription;
  bool _playing = false;
  bool _paused = false;
  bool _failed = false;
  bool _loading = false;
  String _voice = 'female';
  VideoPlayerController? _audioController;
  File? _audioFile;
  int _playRequest = 0;

  @override
  void initState() {
    super.initState();
    _speed = _speeds.contains(widget.initialSpeed) ? widget.initialSpeed : 1.0;
    _speechSubscription = LocalSpeech.events.listen((event) {
      if (!mounted) {
        return;
      }
      if (event == 'completed') {
        setState(() {
          _playing = false;
          _paused = false;
          _loading = false;
          _status = 'Pembacaan selesai.';
        });
      }
      if (event == 'error') {
        setState(() {
          _playing = false;
          _loading = false;
          _failed = true;
          _status = 'Pembacaan gagal pada mesin suara perangkat.';
        });
      }
    }, onError: (_) {});
  }

  @override
  void dispose() {
    _playRequest++;
    _audioController?.removeListener(_onAudioChanged);
    _audioController?.dispose();
    final cachedFile = _audioFile;
    if (cachedFile != null) {
      unawaited(cachedFile.delete().then<void>((_) {}, onError: (Object _) {}));
    }
    _speechSubscription?.cancel();
    unawaited(LocalSpeech.stop());
    super.dispose();
  }

  @override
  void didUpdateWidget(covariant EditorialLocalSpeechPanel oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.token != widget.token ||
        oldWidget.audioEndpoint != widget.audioEndpoint) {
      unawaited(_stopPlayback());
    }
  }

  void _onAudioChanged() {
    final controller = _audioController;
    if (!mounted || controller == null || !controller.value.isInitialized) {
      return;
    }
    if (controller.value.hasError) {
      setState(() {
        _failed = true;
        _playing = false;
        _status =
            'Audio server gagal diputar. Coba lagi atau gunakan suara lokal.';
      });
    } else if (controller.value.isCompleted) {
      setState(() {
        _playing = false;
        _paused = false;
        _status = 'Pembacaan selesai.';
      });
    } else if (controller.value.isPlaying && !_playing) {
      setState(() {
        _playing = true;
        _paused = false;
        _status = 'Memutar audio materi.';
      });
    }
  }

  Future<void> _releaseAudio() async {
    final controller = _audioController;
    _audioController = null;
    controller?.removeListener(_onAudioChanged);
    if (controller != null) await controller.dispose();
    final file = _audioFile;
    _audioFile = null;
    if (file != null && await file.exists()) await file.delete();
  }

  Future<void> _stopPlayback() async {
    _playRequest++;
    await LocalSpeech.stop();
    await _releaseAudio();
    if (mounted) {
      setState(() {
        _playing = false;
        _paused = false;
        _loading = false;
      });
    }
  }

  Future<void> _playEdge(String text, int requestId) async {
    final response = text == widget.text
        ? await widget.client
              .get(
                widget.audioEndpoint.replace(
                  queryParameters: {'voice': _voice},
                ),
                headers: {
                  'Authorization': 'Bearer ${widget.token}',
                  'Accept': 'audio/mpeg, application/json',
                },
              )
              .timeout(const Duration(seconds: 100))
        : await widget.client
              .post(
                widget.audioEndpoint,
                headers: {
                  'Authorization': 'Bearer ${widget.token}',
                  'Accept': 'audio/mpeg, application/json',
                  'Content-Type': 'application/json',
                },
                body: jsonEncode({'voice': _voice, 'text': text}),
              )
              .timeout(const Duration(seconds: 100));

    if (response.statusCode == 401) {
      if (widget.onSessionInvalid != null) {
        await widget.onSessionInvalid!.call();
      }
      throw const _AudioPlaybackFailure(
        unauthorized: true,
        message: 'Sesi berakhir. Silakan masuk kembali.',
      );
    }
    if ([403, 404, 409, 422].contains(response.statusCode)) {
      throw const _AudioPlaybackFailure(
        unauthorized: true,
        message: 'Materi ini tidak dapat dibacakan dengan layanan audio.',
      );
    }
    if (response.statusCode != 200 ||
        !response.headers['content-type'].toString().contains('audio/mpeg')) {
      throw const _AudioPlaybackFailure(
        message: 'Audio server belum tersedia.',
      );
    }
    if (response.bodyBytes.length > 10 * 1024 * 1024) {
      throw const _AudioPlaybackFailure(
        message: 'Berkas audio melewati batas ukuran.',
      );
    }
    if (requestId != _playRequest || !mounted) return;

    final file = File(
      '${Directory.systemTemp.path}${Platform.pathSeparator}akseskelas_tts_${DateTime.now().microsecondsSinceEpoch}.mp3',
    );
    await file.writeAsBytes(response.bodyBytes, flush: true);
    _audioFile = file;
    final controller = VideoPlayerController.file(file);
    _audioController = controller;
    try {
      await controller.initialize();
      if (requestId != _playRequest || !mounted) {
        await _releaseAudio();
        return;
      }
      controller.addListener(_onAudioChanged);
      await controller.setPlaybackSpeed(_speed);
      await controller.play();
    } catch (_) {
      await _releaseAudio();
      throw const _AudioPlaybackFailure(
        message: 'Audio server tidak dapat diputar.',
      );
    }
    setState(() {
      _loading = false;
      _playing = true;
      _paused = false;
      _failed = false;
      _status = 'Memutar audio server. Materi ini diizinkan untuk pemrosesan suara eksternal.';
    });
  }

  Future<void> _playLocal(String text) async {
    await _releaseAudio();
    await LocalSpeech.speak(text, _speed);
    if (mounted) {
      setState(() {
        _playing = true;
        _paused = false;
        _failed = false;
        _loading = false;
        _status = 'Menggunakan suara lokal perangkat.';
      });
    }
  }

  Future<void> _play(String text) async {
    if (text.trim().isEmpty) {
      setState(() => _status = 'Tidak ada teks yang dapat dibacakan.');
      return;
    }
    final requestId = ++_playRequest;
    _activeText = text;
    await LocalSpeech.stop();
    await _releaseAudio();
    if (mounted) {
      setState(() {
        _loading = true;
        _failed = false;
        _status = 'Menyiapkan audio…';
      });
    }
    try {
      await _playEdge(text, requestId);
    } on _AudioPlaybackFailure catch (failure) {
      if (failure.unauthorized) {
        if (mounted) {
          setState(() {
            _loading = false;
            _failed = true;
            _status = failure.message;
          });
        }
        return;
      }
      if (requestId != _playRequest || !mounted) {
        return;
      }
      try {
        await _playLocal(text);
      } on PlatformException {
        if (mounted) {
          setState(() {
            _loading = false;
            _failed = true;
            _status = 'Audio server dan suara lokal tidak tersedia.';
          });
        }
      } on MissingPluginException {
        if (mounted) {
          setState(() {
            _loading = false;
            _failed = true;
            _status = 'Audio server dan pembaca lokal tidak tersedia.';
          });
        }
      }
    } on TimeoutException {
      if (requestId == _playRequest && mounted) await _fallbackLocal(text);
    } on SocketException {
      if (requestId == _playRequest && mounted) await _fallbackLocal(text);
    } on http.ClientException {
      if (requestId == _playRequest && mounted) await _fallbackLocal(text);
    } on PlatformException {
      if (mounted) {
        setState(() {
          _playing = false;
          _failed = true;
          _status = 'Pembaca suara Bahasa Indonesia tidak tersedia pada perangkat ini.';
        });
      }
    } on MissingPluginException {
      if (mounted) {
        setState(() {
          _playing = false;
          _failed = true;
          _status = 'Pembaca suara lokal belum tersedia di platform ini.';
        });
      }
    }
  }

  Future<void> _fallbackLocal(String text) async {
    try {
      await _playLocal(text);
    } on PlatformException {
      if (mounted) {
        setState(() {
          _loading = false;
          _failed = true;
          _status = 'Audio server dan suara lokal tidak tersedia.';
        });
      }
    } on MissingPluginException {
      if (mounted) {
        setState(() {
          _loading = false;
          _failed = true;
          _status = 'Audio server dan pembaca lokal tidak tersedia.';
        });
      }
    }
  }

  Future<void> _pauseOrResume() async {
    try {
      if (_paused) {
        if (_audioController != null) {
          await _audioController!.play();
        } else {
          await LocalSpeech.resume();
        }
        if (mounted) {
          setState(() {
            _paused = false;
            _playing = true;
            _status = 'Melanjutkan bacaan.';
          });
        }
      } else {
        if (_audioController != null) {
          await _audioController!.pause();
        } else {
          await LocalSpeech.pause();
        }
        if (mounted) {
          setState(() {
            _paused = true;
            _playing = false;
            _status = 'Bacaan dijeda.';
          });
        }
      }
    } on PlatformException {
      if (mounted) {
        setState(() {
          _failed = true;
          _status = 'Pembaca suara tidak tersedia.';
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) => Container(
    width: double.infinity,
    padding: const EdgeInsets.all(16),
    decoration: BoxDecoration(
      color: AksesKelasColors.paper,
      borderRadius: BorderRadius.circular(12),
      border: Border.all(color: AksesKelasColors.line),
    ),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Text(
          'Audio server hanya digunakan untuk materi yang secara khusus diizinkan. Jika layanan tidak tersedia atau materi tidak diizinkan, aplikasi mencoba suara lokal pada perangkat.',
          style: TextStyle(
            fontSize: 13.5,
            height: 1.55,
            color: AksesKelasColors.ink,
          ),
        ),
        const SizedBox(height: 10),
        Semantics(
          liveRegion: true,
          child: Text(
            _status,
            style: const TextStyle(
              fontSize: 12,
              fontWeight: FontWeight.w600,
              color: AksesKelasColors.tealDark,
            ),
          ),
        ),
        if (_loading) ...[
          const SizedBox(height: 10),
          const LinearProgressIndicator(),
        ],
        const SizedBox(height: 14),
        DropdownButtonFormField<String>(
          initialValue: _voice,
          decoration: const InputDecoration(labelText: 'Suara server'),
          items: const [
            DropdownMenuItem(value: 'female', child: Text('Gadis')),
            DropdownMenuItem(value: 'male', child: Text('Ardi')),
          ],
          onChanged: (value) {
            if (value == null || value == _voice) return;
            unawaited(_stopPlayback());
            setState(() {
              _voice = value;
              _status = 'Suara server berubah.';
            });
          },
        ),
        const SizedBox(height: 14),
        DropdownButtonFormField<String>(
          initialValue: _section,
          decoration: const InputDecoration(labelText: 'Bagian bacaan'),
          items: [
            const DropdownMenuItem(value: 'all', child: Text('Seluruh materi')),
            for (final key in widget.sections.keys)
              DropdownMenuItem(value: key, child: Text(key)),
          ],
          onChanged: (value) => setState(() => _section = value ?? 'all'),
        ),
        const SizedBox(height: 12),
        Wrap(
          spacing: 8,
          runSpacing: 8,
          children: [
            for (final speed in _speeds)
              ChoiceChip(
                label: Text('${speed.toStringAsFixed(2)}×'),
                selected: (_speed - speed).abs() < 0.01,
                onSelected: (_) {
                  setState(() => _speed = speed);
                  final controller = _audioController;
                  if (controller != null && controller.value.isInitialized) {
                    controller.setPlaybackSpeed(speed);
                  } else if (_playing) {
                    _play(_activeText);
                  }
                },
              ),
          ],
        ),
        const SizedBox(height: 12),
        if (widget.sections.isNotEmpty)
          Wrap(
            spacing: 8,
            children: [
              OutlinedButton(
                onPressed: () {
                  final keys = widget.sections.keys.toList();
                  final i = keys.indexOf(_section);
                  setState(() => _section = i <= 0 ? keys.first : keys[i - 1]);
                },
                child: const Text('Bagian sebelumnya'),
              ),
              OutlinedButton(
                onPressed: () {
                  final keys = widget.sections.keys.toList();
                  final i = keys.indexOf(_section);
                  setState(
                    () => _section = i < 0 || i >= keys.length - 1
                        ? keys.last
                        : keys[i + 1],
                  );
                },
                child: const Text('Bagian berikutnya'),
              ),
            ],
          ),
        OutlinedButton(
          onPressed: widget.selectedText.trim().isEmpty
              ? null
              : () => _play(widget.selectedText),
          child: const Text('Bacakan teks terpilih'),
        ),
        Wrap(
          spacing: 8,
          runSpacing: 8,
          children: [
            FilledButton(
              onPressed: _loading
                  ? null
                  : () => _play(
                      _section == 'all'
                          ? widget.text
                          : widget.sections[_section] ?? '',
                    ),
              child: const Text('Putar bacaan'),
            ),
            OutlinedButton(
              onPressed: _playing || _paused ? _pauseOrResume : null,
              child: Text(_paused ? 'Lanjutkan' : 'Jeda'),
            ),
            OutlinedButton(
              onPressed: _activeText.isEmpty
                  ? null
                  : () => _play(
                      _section == 'all'
                          ? widget.text
                          : widget.sections[_section] ?? '',
                    ),
              child: const Text('Ulangi bagian'),
            ),
            OutlinedButton(
              onPressed: _stopPlayback,
              child: const Text('Hentikan'),
            ),
          ],
        ),
        if (_failed)
          TextButton(
            onPressed: () =>
                _play(_activeText.isEmpty ? widget.text : _activeText),
            child: const Text('Coba lagi'),
          ),
      ],
    ),
  );
}
