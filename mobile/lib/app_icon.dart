import 'package:material_ui/material_ui.dart';
import 'package:lucide_flutter/lucide_flutter.dart';

/// Shared Lucide icon vocabulary for Android, aligned with the Website registry.
enum AppIconName {
  accessibility,
  activity,
  alert,
  arrowLeft,
  arrowRight,
  arrowDown,
  assignments,
  book,
  bookmark,
  calendar,
  check,
  classGroup,
  cloudOff,
  eye,
  eyeOff,
  externalLink,
  flask,
  graduationCap,
  home,
  close,
  history,
  info,
  library,
  lock,
  logout,
  mail,
  moon,
  more,
  pause,
  play,
  notifications,
  progress,
  refresh,
  school,
  settings,
  shield,
  sparkles,
  sports,
  sun,
  user,
  users,
  language,
  calculator,
}

/// Draws a Lucide symbol; the containing control supplies its accessible name.
class AppIcon extends StatelessWidget {
  const AppIcon({required this.name, this.size = 20, this.color, super.key});

  final AppIconName name;
  final double size;
  final Color? color;

  IconData get _icon => switch (name) {
    AppIconName.accessibility => LucideIcons.accessibility,
    AppIconName.activity => LucideIcons.listChecks,
    AppIconName.alert => LucideIcons.circleAlert,
    AppIconName.arrowLeft => LucideIcons.arrowLeft,
    AppIconName.arrowRight => LucideIcons.chevronRight,
    AppIconName.arrowDown => LucideIcons.arrowDown,
    AppIconName.assignments => LucideIcons.clipboardList,
    AppIconName.book => LucideIcons.bookOpen,
    AppIconName.bookmark => LucideIcons.bookmark,
    AppIconName.calendar => LucideIcons.calendarDays,
    AppIconName.check => LucideIcons.circleCheck,
    AppIconName.classGroup => LucideIcons.bookOpen,
    AppIconName.cloudOff => LucideIcons.wifiOff,
    AppIconName.eye => LucideIcons.eye,
    AppIconName.eyeOff => LucideIcons.eyeOff,
    AppIconName.externalLink => LucideIcons.externalLink,
    AppIconName.flask => LucideIcons.flaskConical,
    AppIconName.graduationCap => LucideIcons.graduationCap,
    AppIconName.home => LucideIcons.house,
    AppIconName.close => LucideIcons.x,
    AppIconName.history => LucideIcons.history,
    AppIconName.info => LucideIcons.info,
    AppIconName.library => LucideIcons.library,
    AppIconName.lock => LucideIcons.lockKeyhole,
    AppIconName.logout => LucideIcons.logOut,
    AppIconName.mail => LucideIcons.mail,
    AppIconName.moon => LucideIcons.moon,
    AppIconName.more => LucideIcons.ellipsis,
    AppIconName.pause => LucideIcons.pause,
    AppIconName.play => LucideIcons.play,
    AppIconName.notifications => LucideIcons.bell,
    AppIconName.progress => LucideIcons.chartNoAxesCombined,
    AppIconName.refresh => LucideIcons.rotateCw,
    AppIconName.school => LucideIcons.school,
    AppIconName.settings => LucideIcons.settings2,
    AppIconName.shield => LucideIcons.shieldCheck,
    AppIconName.sparkles => LucideIcons.sparkles,
    AppIconName.sports => LucideIcons.trophy,
    AppIconName.sun => LucideIcons.sun,
    AppIconName.user => LucideIcons.userRound,
    AppIconName.users => LucideIcons.usersRound,
    AppIconName.language => LucideIcons.languages,
    AppIconName.calculator => LucideIcons.calculator,
  };

  @override
  Widget build(BuildContext context) => Icon(_icon, size: size, color: color);
}
