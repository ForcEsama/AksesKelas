import 'package:material_ui/material_ui.dart';

import 'app_theme.dart';
import 'student_accessibility_state.dart';

/// Lightweight Modern Editorial Education canvas for Flutter mobile pages.
///
/// Uses a static GPU-cached [RepaintBoundary] backdrop (ambient radial washes +
/// corner-masked halftone dot matrix painted once per theme/size change) so
/// scrolling and page transitions stay locked at 60/120 FPS with near-zero CPU
/// overhead. Automatically disables decorative layers in High-Contrast mode.
class EditorialAnimatedCanvas extends StatelessWidget {
  const EditorialAnimatedCanvas({required this.child, super.key});

  final Widget child;

  @override
  Widget build(BuildContext context) {
    final highContrast =
        StudentAccessibilityScope.maybeOf(context)?.preferences.contrastMode ==
        'high';
    if (highContrast) {
      return child;
    }

    final isDark = AksesKelasColors.isDark(context);

    return Stack(
      fit: StackFit.expand,
      children: [
        Positioned.fill(
          child: IgnorePointer(
            child: RepaintBoundary(
              child: CustomPaint(
                isComplex: true,
                willChange: false,
                painter: _StaticEditorialBackdropPainter(isDark: isDark),
              ),
            ),
          ),
        ),
        child,
      ],
    );
  }
}

class _StaticEditorialBackdropPainter extends CustomPainter {
  const _StaticEditorialBackdropPainter({required this.isDark});

  final bool isDark;

  @override
  void paint(Canvas canvas, Size size) {
    if (size.isEmpty) return;

    final rect = Offset.zero & size;

    // 1. Clean editorial base gradient.
    final basePaint = Paint()
      ..shader = LinearGradient(
        begin: Alignment.topLeft,
        end: Alignment.bottomRight,
        colors: isDark
            ? const [Color(0xff060d1c), Color(0xff0b1529), Color(0xff071822)]
            : const [Color(0xfff7fbff), Color(0xffedf5ff), Color(0xffeff9f9)],
      ).createShader(rect);
    canvas.drawRect(rect, basePaint);

    // 2. Brand-blue ambient wash (top-right).
    final orb1Center = Offset(size.width * 0.88, size.height * 0.14);
    final orb1Radius = size.shortestSide * 0.80;
    final orb1Paint = Paint()
      ..shader = RadialGradient(
        colors: isDark
            ? [
                const Color(0xff2563eb).withValues(alpha: 0.28),
                const Color(0xff1d4ed8).withValues(alpha: 0.10),
                Colors.transparent,
              ]
            : [
                const Color(0xff3b82f6).withValues(alpha: 0.16),
                const Color(0xff93c5fd).withValues(alpha: 0.08),
                Colors.transparent,
              ],
        stops: const [0.0, 0.48, 1.0],
      ).createShader(Rect.fromCircle(center: orb1Center, radius: orb1Radius));
    canvas.drawCircle(orb1Center, orb1Radius, orb1Paint);

    // 3. Teal ambient wash (bottom-left).
    final orb2Center = Offset(size.width * 0.12, size.height * 0.84);
    final orb2Radius = size.shortestSide * 0.76;
    final orb2Paint = Paint()
      ..shader = RadialGradient(
        colors: isDark
            ? [
                const Color(0xff2dd4bf).withValues(alpha: 0.18),
                const Color(0xff0f766e).withValues(alpha: 0.07),
                Colors.transparent,
              ]
            : [
                const Color(0xff49bbbd).withValues(alpha: 0.16),
                const Color(0xffbae6fd).withValues(alpha: 0.08),
                Colors.transparent,
              ],
        stops: const [0.0, 0.46, 1.0],
      ).createShader(Rect.fromCircle(center: orb2Center, radius: orb2Radius));
    canvas.drawCircle(orb2Center, orb2Radius, orb2Paint);

    // 4. Lightweight corner-concentrated halftone dot screen (painted once & cached).
    const spacing = 22.0;
    final dotColor = isDark
        ? const Color(0xff60a5fa)
        : const Color(0xff1d4ed8);
    final maxAlpha = isDark ? 0.18 : 0.12;
    final paint = Paint()..style = PaintingStyle.fill;

    for (double y = 10; y < size.height; y += spacing) {
      for (double x = 10; x < size.width; x += spacing) {
        final nx = x / size.width;
        final ny = y / size.height;
        final tr = 1.0 - (((1.0 - nx) * (1.0 - nx)) + (ny * ny));
        final bl = 1.0 - ((nx * nx) + ((1.0 - ny) * (1.0 - ny)));
        final strength = (tr > bl ? tr : bl).clamp(0.0, 1.0);
        if (strength <= 0.25) continue;
        final alpha = ((strength - 0.25) / 0.75) * maxAlpha;
        paint.color = dotColor.withValues(alpha: alpha);
        canvas.drawCircle(Offset(x, y), 1.15, paint);
      }
    }
  }

  @override
  bool shouldRepaint(covariant _StaticEditorialBackdropPainter oldDelegate) =>
      oldDelegate.isDark != isDark;
}

/// Subtle, zero-jank entrance reveal for editorial cards.
/// Uses a single short TweenAnimationBuilder (no persistent ticker).
class EditorialFadeSlide extends StatelessWidget {
  const EditorialFadeSlide({
    required this.child,
    this.delayMs = 0,
    super.key,
  });

  final Widget child;
  final int delayMs;

  @override
  Widget build(BuildContext context) {
    if (MediaQuery.disableAnimationsOf(context)) {
      return child;
    }
    return TweenAnimationBuilder<double>(
      tween: Tween(begin: 0.0, end: 1.0),
      duration: Duration(milliseconds: 220 + (delayMs.clamp(0, 120))),
      curve: Curves.easeOutCubic,
      builder: (context, value, widgetChild) => Opacity(
        opacity: value,
        child: Transform.translate(
          offset: Offset(0, (1.0 - value) * 8),
          child: widgetChild,
        ),
      ),
      child: child,
    );
  }
}
