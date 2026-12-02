import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:material_ui/material_ui.dart';
import 'package:video_player/video_player.dart';

import 'app_icon.dart';

const _videoDarkBlue = Color(0xff25243f);
const _videoMediumBlue = Color(0xff287f83);

class MaterialVideoState {
  const MaterialVideoState({
    this.initialized = false,
    this.playing = false,
    this.error = false,
    this.aspectRatio = 16 / 9,
  });

  final bool initialized;
  final bool playing;
  final bool error;
  final double aspectRatio;
}

abstract interface class MaterialVideoController {
  ValueListenable<MaterialVideoState> get state;

  Future<void> initialize();

  Future<void> play();

  Future<void> pause();

  Widget buildVideo();

  Future<void> dispose();
}

typedef MaterialVideoControllerFactory = MaterialVideoController Function(
  Uri uri,
  Map<String, String> headers,
);

class PluginMaterialVideoController implements MaterialVideoController {
  PluginMaterialVideoController(Uri uri, Map<String, String> headers)
    : _controller = VideoPlayerController.networkUrl(
        uri,
        httpHeaders: headers,
      ) {
    _controller.addListener(_updateState);
  }

  final VideoPlayerController _controller;
  final ValueNotifier<MaterialVideoState> _state = ValueNotifier(
    const MaterialVideoState(),
  );

  @override
  ValueListenable<MaterialVideoState> get state => _state;

  void _updateState() {
    final value = _controller.value;
    _state.value = MaterialVideoState(
      initialized: value.isInitialized,
      playing: value.isPlaying,
      error: value.hasError,
      aspectRatio: value.aspectRatio > 0 ? value.aspectRatio : 16 / 9,
    );
  }

  @override
  Future<void> initialize() async {
    try {
      await _controller.initialize();
    } catch (_) {
      _state.value = const MaterialVideoState(error: true);
    }
  }

  @override
  Future<void> play() => _controller.play();

  @override
  Future<void> pause() => _controller.pause();

  @override
  Widget buildVideo() => VideoPlayer(_controller);

  @override
  Future<void> dispose() async {
    _controller.removeListener(_updateState);
    await _controller.dispose();
    _state.dispose();
  }
}

class StudentMaterialVideoPlayer extends StatefulWidget {
  const StudentMaterialVideoPlayer({
    required this.controllerFactory,
    required this.uri,
    required this.headers,
    required this.onRetry,
    super.key,
  });

  final MaterialVideoControllerFactory controllerFactory;
  final Uri uri;
  final Map<String, String> headers;
  final VoidCallback onRetry;

  @override
  State<StudentMaterialVideoPlayer> createState() =>
      _StudentMaterialVideoPlayerState();
}

class _StudentMaterialVideoPlayerState
    extends State<StudentMaterialVideoPlayer> {
  late MaterialVideoController _controller;

  @override
  void initState() {
    super.initState();
    _createController();
  }

  @override
  void didUpdateWidget(covariant StudentMaterialVideoPlayer oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.uri != widget.uri ||
        oldWidget.controllerFactory != widget.controllerFactory) {
      unawaited(_controller.dispose());
      _createController();
    }
  }

  void _createController() {
    _controller = widget.controllerFactory(widget.uri, widget.headers);
    unawaited(_controller.initialize());
  }

  @override
  void dispose() {
    unawaited(_controller.dispose());
    super.dispose();
  }

  @override
  Widget build(BuildContext context) =>
      ValueListenableBuilder<MaterialVideoState>(
        valueListenable: _controller.state,
        builder: (context, video, _) {
          if (video.error) {
            return _VideoMessage(onRetry: widget.onRetry);
          }

          if (!video.initialized) {
            return const AspectRatio(
              aspectRatio: 16 / 9,
              child: ColoredBox(
                color: Color(0xffeaf4f7),
                child: Center(
                  child: CircularProgressIndicator(color: _videoMediumBlue),
                ),
              ),
            );
          }

          return Column(
            children: [
              AspectRatio(
                aspectRatio: video.aspectRatio,
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(10),
                  child: _controller.buildVideo(),
                ),
              ),
              Align(
                alignment: Alignment.centerRight,
                child: IconButton(
                  tooltip: video.playing ? 'Jeda video' : 'Putar video',
                  onPressed: video.playing
                      ? _controller.pause
                      : _controller.play,
                  icon: AppIcon(
                    name: video.playing ? AppIconName.pause : AppIconName.play,
                    color: _videoDarkBlue,
                    size: 22,
                  ),
                ),
              ),
            ],
          );
        },
      );
}

class _VideoMessage extends StatelessWidget {
  const _VideoMessage({required this.onRetry});

  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) => Container(
    constraints: const BoxConstraints(minHeight: 150),
    padding: const EdgeInsets.all(16),
    decoration: BoxDecoration(
      color: const Color(0xfff3f8fa),
      borderRadius: BorderRadius.circular(10),
    ),
    child: Column(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        const AppIcon(name: AppIconName.alert, color: _videoDarkBlue),
        const SizedBox(height: 8),
        const Text(
          'Video tidak dapat diputar. Periksa koneksi, lalu coba lagi.',
          textAlign: TextAlign.center,
          style: TextStyle(color: _videoDarkBlue),
        ),
        TextButton(onPressed: onRetry, child: const Text('Coba lagi')),
      ],
    ),
  );
}
