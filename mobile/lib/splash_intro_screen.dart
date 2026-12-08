import 'dart:async';
import 'dart:math' as math;

import 'package:material_ui/material_ui.dart';

import 'app_theme.dart';

/// Choreographed Modern Editorial Education splash intro with animated
/// architectural geometry, emblem entrance, and masked typography reveal.
class AksesKelasSplashScreen extends StatefulWidget {
  const AksesKelasSplashScreen({
    required this.onCompleted,
    this.duration = const Duration(milliseconds: 1350),
    super.key,
  });

  final VoidCallback onCompleted;
  final Duration duration;

  @override
  State<AksesKelasSplashScreen> createState() => _AksesKelasSplashScreenState();
}

class _AksesKelasSplashScreenState extends State<AksesKelasSplashScreen>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;
  late final Animation<double> _backdropProgress;
  late final Animation<double> _logoScale;
  late final Animation<double> _logoOpacity;
  late final Animation<double> _titleOpacity;
  late final Animation<Offset> _titleSlide;
  late final Animation<double> _ruleWidth;
  late final Animation<double> _subtitleOpacity;
  late final Animation<Offset> _subtitleSlide;
  late final Animation<double> _pillarsOpacity;
  Timer? _fallbackTimer;
  bool _completed = false;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: widget.duration,
    );

    _backdropProgress = CurvedAnimation(
      parent: _controller,
      curve: const Interval(0.0, 0.72, curve: Curves.easeOutCubic),
    );
    _logoScale = Tween<double>(begin: 0.76, end: 1.0).animate(
      CurvedAnimation(
        parent: _controller,
        curve: const Interval(0.06, 0.42, curve: Curves.easeOutBack),
      ),
    );
    _logoOpacity = CurvedAnimation(
      parent: _controller,
      curve: const Interval(0.06, 0.34, curve: Curves.easeOut),
    );
    _titleOpacity = CurvedAnimation(
      parent: _controller,
      curve: const Interval(0.28, 0.56, curve: Curves.easeOut),
    );
    _titleSlide = Tween<Offset>(
      begin: const Offset(0, 0.55),
      end: Offset.zero,
    ).animate(
      CurvedAnimation(
        parent: _controller,
        curve: const Interval(0.28, 0.60, curve: Curves.easeOutCubic),
      ),
    );
    _ruleWidth = CurvedAnimation(
      parent: _controller,
      curve: const Interval(0.42, 0.68, curve: Curves.easeOutCubic),
    );
    _subtitleOpacity = CurvedAnimation(
      parent: _controller,
      curve: const Interval(0.46, 0.74, curve: Curves.easeOut),
    );
    _subtitleSlide = Tween<Offset>(
      begin: const Offset(0, 0.3),
      end: Offset.zero,
    ).animate(
      CurvedAnimation(
        parent: _controller,
        curve: const Interval(0.46, 0.76, curve: Curves.easeOutCubic),
      ),
    );
    _pillarsOpacity = CurvedAnimation(
      parent: _controller,
      curve: const Interval(0.58, 0.84, curve: Curves.easeOut),
    );

    _controller.addStatusListener((status) {
      if (status == AnimationStatus.completed && !_completed) {
        _finish();
      }
    });
    _fallbackTimer = Timer(
      widget.duration + const Duration(milliseconds: 150),
      _finish,
    );
    _controller.forward();
  }

  void _finish() {
    if (_completed) return;
    _completed = true;
    _fallbackTimer?.cancel();
    if (mounted) {
      widget.onCompleted();
    }
  }

  @override
  void dispose() {
    _fallbackTimer?.cancel();
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final reduceMotion = MediaQuery.disableAnimationsOf(context);

    return Scaffold(
      backgroundColor: AksesKelasColors.navy,
      body: Stack(
        fit: StackFit.expand,
        children: [
          const DecoratedBox(
            decoration: BoxDecoration(
              gradient: LinearGradient(
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
                colors: [
                  Color(0xff0f1b42),
                  AksesKelasColors.navy,
                  AksesKelasColors.brandDark,
                ],
                stops: [0.0, 0.52, 1.0],
              ),
            ),
          ),
          AnimatedBuilder(
            animation: _backdropProgress,
            builder: (context, _) => CustomPaint(
              painter: _EditorialBackdropPainter(
                progress: reduceMotion ? 1.0 : _backdropProgress.value,
              ),
            ),
          ),
          SafeArea(
            child: Column(
              children: [
                Padding(
                  padding: const EdgeInsets.fromLTRB(24, 18, 24, 0),
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const Text(
                        'AKSESKELAS',
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          letterSpacing: 2.0,
                          color: Colors.white60,
                        ),
                      ),
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 10,
                          vertical: 4,
                        ),
                        decoration: BoxDecoration(
                          border: Border.all(
                            color: Colors.white.withValues(alpha: 0.2),
                          ),
                          borderRadius: BorderRadius.circular(99),
                        ),
                        child: const Text(
                          'SMP · FASE D',
                          style: TextStyle(
                            fontSize: 10,
                            fontWeight: FontWeight.w600,
                            letterSpacing: 1.1,
                            color: Colors.white70,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                Expanded(
                  child: Center(
                    child: Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 28),
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          _buildLogoEmblem(reduceMotion),
                          const SizedBox(height: 24),
                          ClipRect(
                            child: reduceMotion
                                ? _wordmarkText()
                                : FadeTransition(
                                    opacity: _titleOpacity,
                                    child: SlideTransition(
                                      position: _titleSlide,
                                      child: _wordmarkText(),
                                    ),
                                  ),
                          ),
                          const SizedBox(height: 14),
                          AnimatedBuilder(
                            animation: _ruleWidth,
                            builder: (context, _) => Container(
                              height: 2.5,
                              width:
                                  44 * (reduceMotion ? 1.0 : _ruleWidth.value),
                              decoration: BoxDecoration(
                                color: AksesKelasColors.teal,
                                borderRadius: BorderRadius.circular(99),
                              ),
                            ),
                          ),
                          const SizedBox(height: 14),
                          reduceMotion
                              ? _taglineText()
                              : FadeTransition(
                                  opacity: _subtitleOpacity,
                                  child: SlideTransition(
                                    position: _subtitleSlide,
                                    child: _taglineText(),
                                  ),
                                ),
                          const SizedBox(height: 22),
                          reduceMotion
                              ? _pillarsRow()
                              : FadeTransition(
                                  opacity: _pillarsOpacity,
                                  child: _pillarsRow(),
                                ),
                        ],
                      ),
                    ),
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.fromLTRB(28, 0, 28, 28),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      SizedBox(
                        width: 148,
                        child: AnimatedBuilder(
                          animation: _controller,
                          builder: (context, _) => ClipRRect(
                            borderRadius: BorderRadius.circular(99),
                            child: LinearProgressIndicator(
                              value: reduceMotion ? null : _controller.value,
                              minHeight: 3,
                              backgroundColor: Colors.white.withValues(
                                alpha: 0.16,
                              ),
                              color: AksesKelasColors.teal,
                              semanticsLabel: 'Memuat AksesKelas',
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(height: 12),
                      const Text(
                        'Menyiapkan ruang belajar Anda...',
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w500,
                          color: Colors.white70,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildLogoEmblem(bool reduceMotion) {
    final emblem = Container(
      width: 92,
      height: 92,
      padding: const EdgeInsets.all(15),
      decoration: BoxDecoration(
        color: AksesKelasColors.surface,
        borderRadius: BorderRadius.circular(24),
        border: Border.all(
          color: Colors.white.withValues(alpha: 0.9),
          width: 1.5,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.22),
            blurRadius: 28,
            offset: const Offset(0, 12),
          ),
        ],
      ),
      child: Image.asset(
        'assets/images/logo/akseskelas-icon.png',
        fit: BoxFit.contain,
        semanticLabel: 'Logo AksesKelas',
      ),
    );

    if (reduceMotion) return emblem;

    return FadeTransition(
      opacity: _logoOpacity,
      child: ScaleTransition(scale: _logoScale, child: emblem),
    );
  }

  Widget _wordmarkText() => const Text(
    'AksesKelas',
    style: TextStyle(
      fontSize: 34,
      height: 1.08,
      fontWeight: FontWeight.w700,
      letterSpacing: -0.8,
      color: Colors.white,
    ),
  );

  Widget _taglineText() => const Text(
    'Pembelajaran Digital Inklusif',
    textAlign: TextAlign.center,
    style: TextStyle(
      fontSize: 15,
      height: 1.45,
      fontWeight: FontWeight.w500,
      color: Color(0xffdbeafe),
    ),
  );

  Widget _pillarsRow() => Wrap(
    alignment: WrapAlignment.center,
    spacing: 8,
    runSpacing: 8,
    children: const [
      _SplashPill(label: 'Aksesibel'),
      _SplashPill(label: 'Terstruktur'),
      _SplashPill(label: 'Inklusif'),
    ],
  );
}

class _SplashPill extends StatelessWidget {
  const _SplashPill({required this.label});
  final String label;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 5),
    decoration: BoxDecoration(
      color: Colors.white.withValues(alpha: 0.1),
      borderRadius: BorderRadius.circular(99),
      border: Border.all(color: Colors.white.withValues(alpha: 0.18)),
    ),
    child: Text(
      label,
      style: const TextStyle(
        fontSize: 11,
        fontWeight: FontWeight.w600,
        letterSpacing: 0.3,
        color: Colors.white,
      ),
    ),
  );
}

class _EditorialBackdropPainter extends CustomPainter {
  const _EditorialBackdropPainter({required this.progress});
  final double progress;

  @override
  void paint(Canvas canvas, Size size) {
    final center = Offset(size.width * 0.5, size.height * 0.44);

    // Subtle Swiss architectural grid lines
    final gridPaint = Paint()
      ..color = Colors.white.withValues(alpha: 0.05 * progress)
      ..strokeWidth = 1;

    final step = (size.width / 6).clamp(52.0, 84.0);
    for (var x = step; x < size.width; x += step) {
      canvas.drawLine(Offset(x, 0), Offset(x, size.height), gridPaint);
    }
    for (var y = step; y < size.height; y += step) {
      canvas.drawLine(Offset(0, y), Offset(size.width, y), gridPaint);
    }

    // Animated concentric editorial arcs around the emblem focal point
    final outerArcPaint = Paint()
      ..color = Colors.white.withValues(alpha: 0.12 * progress)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.2
      ..strokeCap = StrokeCap.round;

    final innerArcPaint = Paint()
      ..color = AksesKelasColors.teal.withValues(alpha: 0.32 * progress)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.6
      ..strokeCap = StrokeCap.round;

    final baseRadius = math.min(size.width, size.height) * 0.29;
    canvas.drawArc(
      Rect.fromCircle(center: center, radius: baseRadius * 1.42),
      -math.pi * 0.78,
      math.pi * 1.48 * progress,
      false,
      outerArcPaint,
    );
    canvas.drawArc(
      Rect.fromCircle(center: center, radius: baseRadius),
      -math.pi * 0.35,
      math.pi * 1.65 * progress,
      false,
      innerArcPaint,
    );

    // Subtle diagonal editorial rule at bottom-left corner
    final accentPaint = Paint()
      ..color = AksesKelasColors.teal.withValues(alpha: 0.16 * progress)
      ..strokeWidth = 1.5;
    canvas.drawLine(
      Offset(0, size.height * 0.84),
      Offset(size.width * 0.36 * progress, size.height),
      accentPaint,
    );
  }

  @override
  bool shouldRepaint(covariant _EditorialBackdropPainter oldDelegate) =>
      oldDelegate.progress != progress;
}
