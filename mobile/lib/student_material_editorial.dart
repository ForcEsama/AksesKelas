import 'package:material_ui/material_ui.dart';
import 'package:video_player/video_player.dart';

import 'accessibility_preferences.dart';
import 'app_icon.dart';
import 'app_theme.dart';
import 'student_accessibility_state.dart';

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
  const ParsedMaterialBody({
    required this.sections,
    this.video,
  });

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
      border: Border(bottom: BorderSide(color: AksesKelasColors.lineOf(context))),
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
  const EditorialProseBlocks({required this.text, super.key});

  final String text;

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
              color: highContrast ? Colors.white : AksesKelasColors.surfaceOf(context),
              border: Border(
                left: BorderSide(
                  color: highContrast ? Colors.black : AksesKelasColors.brandOf(context),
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
                    color: highContrast ? Colors.black : AksesKelasColors.lineOf(context),
                  ),
                ),
              ),
              child: SelectableText(
                headingText,
                style: baseStyle.copyWith(
                  fontSize: (baseStyle.fontSize ?? 15) + 1.5,
                  fontWeight: FontWeight.w700,
                  letterSpacing: -0.2,
                  color: highContrast ? Colors.black : AksesKelasColors.navyOf(context),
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
          child: _richLabeledLine(line, baseStyle, highContrast: highContrast),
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
      );
    }
    return SelectableText(line, style: baseStyle);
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

/// Indonesian Neural TTS Audio player backed by Laravel's protected
/// `GET /api/student/materials/{material}/audio?voice=female|male` endpoint.
class EditorialAudioTtsPanel extends StatefulWidget {
  const EditorialAudioTtsPanel({
    required this.detailEndpoint,
    required this.token,
    required this.initialSpeed,
    super.key,
  });

  final Uri detailEndpoint;
  final String token;
  final double initialSpeed;

  @override
  State<EditorialAudioTtsPanel> createState() => _EditorialAudioTtsPanelState();
}

class _EditorialAudioTtsPanelState extends State<EditorialAudioTtsPanel> {
  static const _speeds = [0.75, 1.0, 1.25, 1.5, 1.75, 2.0];
  static const _voiceLabels = {
    'female': 'Gadis (Perempuan)',
    'male': 'Ardi (Laki-laki)',
  };

  VideoPlayerController? _controller;
  String _voice = 'female';
  String? _loadedVoice;
  late double _speed;
  bool _preparing = false;
  String _status = 'Siap diputar';

  @override
  void initState() {
    super.initState();
    _speed = _speeds.contains(widget.initialSpeed) ? widget.initialSpeed : 1.0;
  }

  @override
  void dispose() {
    _disposeController();
    super.dispose();
  }

  void _disposeController() {
    final active = _controller;
    if (active != null) {
      active.removeListener(_onPlayerUpdate);
      active.dispose();
      _controller = null;
      _loadedVoice = null;
    }
  }

  Uri _audioUri(String voice) {
    final normalizedPath = widget.detailEndpoint.path.replaceFirst(
      RegExp(r'/+$'),
      '',
    );
    return widget.detailEndpoint.replace(
      path: '$normalizedPath/audio',
      queryParameters: {'voice': voice},
    );
  }

  void _onPlayerUpdate() {
    final controller = _controller;
    if (!mounted || controller == null) return;
    final value = controller.value;

    if (value.hasError) {
      setState(() {
        _status = 'Audio materi belum dapat diputar. Periksa koneksi lalu coba lagi.';
      });
      return;
    }

    if (value.isInitialized &&
        value.duration > Duration.zero &&
        value.position >= value.duration &&
        !value.isPlaying) {
      setState(() => _status = 'Pembacaan selesai.');
      return;
    }

    setState(() {});
  }

  Future<void> _playOrLoad() async {
    if (_preparing) return;

    if (_controller != null &&
        _loadedVoice == _voice &&
        _controller!.value.isInitialized) {
      await _controller!.setPlaybackSpeed(_speed);
      await _controller!.play();
      if (mounted) {
        setState(() {
          _status =
              'Memutar suara ${_voiceLabels[_voice]} (${_speed.toStringAsFixed(2)}×)';
        });
      }
      return;
    }

    setState(() {
      _preparing = true;
      _status =
          'Menyiapkan audio Bahasa Indonesia (${_voiceLabels[_voice]})...';
    });

    _disposeController();

    try {
      final controller = VideoPlayerController.networkUrl(
        _audioUri(_voice),
        httpHeaders: {
          'Authorization': 'Bearer ${widget.token}',
          'Accept': 'audio/mpeg, application/json',
        },
      );
      _controller = controller;
      _loadedVoice = _voice;
      controller.addListener(_onPlayerUpdate);

      await controller.initialize();
      await controller.setPlaybackSpeed(_speed);
      await controller.play();

      if (mounted) {
        setState(() {
          _preparing = false;
          _status =
              'Memutar suara ${_voiceLabels[_voice]} (${_speed.toStringAsFixed(2)}×)';
        });
      }
    } catch (_) {
      _disposeController();
      if (mounted) {
        setState(() {
          _preparing = false;
          _status =
              'Audio materi belum dapat dibuat saat ini. Periksa koneksi server lalu coba lagi.';
        });
      }
    }
  }

  Future<void> _togglePauseResume() async {
    final controller = _controller;
    if (controller == null || !controller.value.isInitialized) return;

    if (controller.value.isPlaying) {
      await controller.pause();
      if (mounted) setState(() => _status = 'Dijeda.');
    } else {
      await controller.setPlaybackSpeed(_speed);
      await controller.play();
      if (mounted) {
        setState(() {
          _status =
              'Memutar suara ${_voiceLabels[_loadedVoice ?? _voice]} (${_speed.toStringAsFixed(2)}×)';
        });
      }
    }
  }

  Future<void> _repeat() async {
    final controller = _controller;
    if (controller == null || !controller.value.isInitialized) return;
    await controller.seekTo(Duration.zero);
    await controller.setPlaybackSpeed(_speed);
    await controller.play();
    if (mounted) {
      setState(() {
        _status =
            'Memutar ulang ${_voiceLabels[_loadedVoice ?? _voice]} (${_speed.toStringAsFixed(2)}×)';
      });
    }
  }

  Future<void> _setSpeed(double nextSpeed) async {
    setState(() => _speed = nextSpeed);
    final controller = _controller;
    if (controller != null && controller.value.isInitialized) {
      await controller.setPlaybackSpeed(nextSpeed);
      if (controller.value.isPlaying && mounted) {
        setState(() {
          _status =
              'Memutar suara ${_voiceLabels[_loadedVoice ?? _voice]} (${_speed.toStringAsFixed(2)}×)';
        });
      }
    }
  }

  String _formatDuration(Duration value) {
    final minutes = value.inMinutes.remainder(60).toString().padLeft(2, '0');
    final seconds = value.inSeconds.remainder(60).toString().padLeft(2, '0');
    return '$minutes:$seconds';
  }

  @override
  Widget build(BuildContext context) {
    final value = _controller?.value;
    final initialized = value?.isInitialized ?? false;
    final isPlaying = value?.isPlaying ?? false;
    final position = initialized ? value!.position : Duration.zero;
    final duration = initialized ? value!.duration : Duration.zero;
    final progress = duration.inMilliseconds > 0
        ? (position.inMilliseconds / duration.inMilliseconds).clamp(0.0, 1.0)
        : 0.0;

    return Container(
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
            'Dengarkan isi materi dengan suara Bahasa Indonesia yang sama seperti versi website. Audio tidak diputar otomatis.',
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
              'STATUS: ${_status.toUpperCase()}',
              style: const TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w700,
                letterSpacing: 0.8,
                color: AksesKelasColors.tealDark,
              ),
            ),
          ),
          const SizedBox(height: 16),
          const Text(
            'PILIH SUARA',
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w700,
              letterSpacing: 0.8,
              color: AksesKelasColors.navy,
            ),
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              for (final entry in _voiceLabels.entries) ...[
                if (entry.key == 'male') const SizedBox(width: 8),
                Expanded(
                  child: _VoiceChoiceChip(
                    label: entry.value,
                    selected: _voice == entry.key,
                    onTap: () {
                      if (_voice == entry.key) return;
                      _controller?.pause();
                      setState(() {
                        _voice = entry.key;
                        _status =
                            'Suara dipilih (${entry.value}). Tekan Putar bacaan untuk mendengarkan.';
                      });
                    },
                  ),
                ),
              ],
            ],
          ),
          const SizedBox(height: 14),
          const Text(
            'KECEPATAN',
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w700,
              letterSpacing: 0.8,
              color: AksesKelasColors.navy,
            ),
          ),
          const SizedBox(height: 8),
          Wrap(
            spacing: 6,
            runSpacing: 6,
            children: [
              for (final speed in _speeds)
                ChoiceChip(
                  label: Text('${speed.toStringAsFixed(2)}×'),
                  selected: (_speed - speed).abs() < 0.01,
                  onSelected: (_) => _setSpeed(speed),
                  selectedColor: AksesKelasColors.brandSoft,
                  labelStyle: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                    color: (_speed - speed).abs() < 0.01
                        ? AksesKelasColors.brand
                        : AksesKelasColors.navy,
                  ),
                  side: BorderSide(
                    color: (_speed - speed).abs() < 0.01
                        ? AksesKelasColors.brand
                        : AksesKelasColors.line,
                  ),
                ),
            ],
          ),
          if (initialized && duration > Duration.zero) ...[
            const SizedBox(height: 16),
            ClipRRect(
              borderRadius: BorderRadius.circular(99),
              child: LinearProgressIndicator(
                value: progress,
                minHeight: 4,
                backgroundColor: AksesKelasColors.line,
                color: AksesKelasColors.brand,
              ),
            ),
            const SizedBox(height: 6),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  _formatDuration(position),
                  style: const TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                    color: AksesKelasColors.muted,
                  ),
                ),
                Text(
                  _formatDuration(duration),
                  style: const TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                    color: AksesKelasColors.muted,
                  ),
                ),
              ],
            ),
          ],
          const SizedBox(height: 16),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              FilledButton(
                onPressed: _preparing ? null : _playOrLoad,
                child: Text(_preparing ? 'Menyiapkan...' : 'Putar bacaan'),
              ),
              OutlinedButton(
                onPressed: initialized ? _togglePauseResume : null,
                child: Text(isPlaying ? 'Jeda' : 'Lanjutkan'),
              ),
              OutlinedButton(
                onPressed: initialized ? _repeat : null,
                child: const Text('Ulangi dari awal'),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _VoiceChoiceChip extends StatelessWidget {
  const _VoiceChoiceChip({
    required this.label,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Material(
    color: selected ? AksesKelasColors.brandSoft : AksesKelasColors.surface,
    shape: RoundedRectangleBorder(
      borderRadius: BorderRadius.circular(10),
      side: BorderSide(
        color: selected ? AksesKelasColors.brand : AksesKelasColors.line,
        width: selected ? 1.5 : 1,
      ),
    ),
    child: InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(10),
      child: ConstrainedBox(
        constraints: const BoxConstraints(minHeight: 44),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
          child: Center(
            child: Text(
              label,
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 12.5,
                fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
                color: selected ? AksesKelasColors.navy : AksesKelasColors.ink,
              ),
            ),
          ),
        ),
      ),
    ),
  );
}
