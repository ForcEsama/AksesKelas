import 'package:material_ui/material_ui.dart';

import 'app_icon.dart';
import 'app_theme.dart';
import 'app_theme_controller.dart';

enum StudentNavigationSection {
  home,
  classRoom,
  materials,
  progress,
  evaluations,
  bookmarks,
  notifications,
  profile,
  accessibility,
}

/// Student navigation keeps unfinished destinations visible but unavailable.
class StudentNavigationBar extends StatelessWidget {
  const StudentNavigationBar({
    required this.selectedSection,
    required this.onHome,
    required this.onClass,
    required this.onMaterials,
    this.onProgress,
    this.onEvaluations,
    this.onBookmarks,
    this.onNotifications,
    this.onProfile,
    this.onAccessibility,
    this.onLogout,
    super.key,
  });

  final StudentNavigationSection selectedSection;
  final VoidCallback onHome;
  final VoidCallback onClass;
  final VoidCallback onMaterials;
  final VoidCallback? onProgress;
  final VoidCallback? onEvaluations;
  final VoidCallback? onBookmarks;
  final VoidCallback? onNotifications;
  final VoidCallback? onProfile;
  final VoidCallback? onAccessibility;
  final Future<void> Function()? onLogout;

  static const _secondaryItems = <(AppIconName, String)>[
    (AppIconName.assignments, 'Tugas & Evaluasi'),
    (AppIconName.bookmark, 'Bookmark'),
    (AppIconName.notifications, 'Notifikasi'),
    (AppIconName.user, 'Profil Saya'),
    (AppIconName.accessibility, 'Pengaturan Aksesibilitas'),
  ];

  void _showMore(BuildContext context) {
    final themeController = AppThemeScope.maybeOf(context);
    final colorScheme = Theme.of(context).colorScheme;
    showModalBottomSheet<void>(
      context: context,
      showDragHandle: true,
      backgroundColor: colorScheme.surface,
      builder: (sheetContext) => SafeArea(
        child: SizedBox(
          height: MediaQuery.sizeOf(context).height * 0.78,
          child: ListView(
            padding: const EdgeInsets.fromLTRB(16, 4, 16, 16),
            children: [
              const Padding(
                padding: EdgeInsets.fromLTRB(8, 4, 8, 12),
                child: Text(
                  'Fitur lainnya',
                  style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
                ),
              ),
              for (final (icon, label) in _secondaryItems)
                if (icon == AppIconName.assignments && onEvaluations != null)
                  ListTile(
                    selected: selectedSection == StudentNavigationSection.evaluations,
                    selectedTileColor: AksesKelasColors.brandSoft,
                    leading: const AppIcon(name: AppIconName.assignments, color: AksesKelasColors.brand),
                    title: Text(label),
                    onTap: () {
                      Navigator.pop(sheetContext);
                      onEvaluations!();
                    },
                    minLeadingWidth: 28,
                  )
                else if (icon == AppIconName.bookmark && onBookmarks != null)
                  ListTile(
                    selected:
                        selectedSection == StudentNavigationSection.bookmarks,
                    selectedTileColor: AksesKelasColors.brandSoft,
                    leading: const AppIcon(
                      name: AppIconName.bookmark,
                      color: AksesKelasColors.brand,
                    ),
                    title: Text(label),
                    onTap: () {
                      Navigator.pop(sheetContext);
                      onBookmarks!();
                    },
                    minLeadingWidth: 28,
                  )
                else if (icon == AppIconName.notifications &&
                    onNotifications != null)
                  ListTile(
                    selected:
                        selectedSection ==
                        StudentNavigationSection.notifications,
                    selectedTileColor: AksesKelasColors.brandSoft,
                    leading: const AppIcon(
                      name: AppIconName.notifications,
                      color: AksesKelasColors.brand,
                    ),
                    title: Text(label),
                    onTap: () {
                      Navigator.pop(sheetContext);
                      onNotifications!();
                    },
                    minLeadingWidth: 28,
                  )
                else if (icon == AppIconName.user && onProfile != null)
                  ListTile(
                    selected:
                        selectedSection == StudentNavigationSection.profile,
                    selectedTileColor: AksesKelasColors.brandSoft,
                    leading: const AppIcon(
                      name: AppIconName.user,
                      color: AksesKelasColors.brand,
                    ),
                    title: Text(label),
                    onTap: () {
                      Navigator.pop(sheetContext);
                      onProfile!();
                    },
                    minLeadingWidth: 28,
                  )
                else if (icon == AppIconName.accessibility &&
                    onAccessibility != null)
                  ListTile(
                    selected:
                        selectedSection ==
                        StudentNavigationSection.accessibility,
                    selectedTileColor: AksesKelasColors.brandSoft,
                    leading: AppIcon(
                      name: icon,
                      color: AksesKelasColors.brand,
                    ),
                    title: Text(label),
                    onTap: () {
                      Navigator.pop(sheetContext);
                      onAccessibility!();
                    },
                    minLeadingWidth: 28,
                  )
                else
                  Semantics(
                    enabled: false,
                    child: ListTile(
                      enabled: false,
                      leading: AppIcon(
                        name: icon,
                        color: const Color(0xff8793a4),
                      ),
                      title: Text(label),
                      trailing: const Text(
                        'Segera Hadir',
                        style: TextStyle(
                          fontSize: 12,
                          color: Color(0xff69748c),
                        ),
                      ),
                      minLeadingWidth: 28,
                    ),
                  ),
              if (themeController != null)
                ListTile(
                  leading: AppIcon(
                    name: themeController.isDark
                        ? AppIconName.sun
                        : AppIconName.moon,
                    color: colorScheme.primary,
                  ),
                  title: Text(
                    themeController.isDark ? 'Mode Terang' : 'Mode Gelap',
                  ),
                  onTap: () {
                    Navigator.pop(sheetContext);
                    themeController.toggle();
                  },
                  minLeadingWidth: 28,
                ),
              if (onLogout != null) ...[
                const Divider(height: 16),
                ListTile(
                  leading: AppIcon(
                    name: AppIconName.logout,
                    color: colorScheme.onSurface,
                  ),
                  title: const Text('Keluar'),
                  onTap: () async {
                    Navigator.pop(sheetContext);
                    await onLogout!();
                  },
                  minLeadingWidth: 28,
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) => DecoratedBox(
    decoration: BoxDecoration(
      color: AksesKelasColors.surfaceOf(context),
      border: Border(top: BorderSide(color: AksesKelasColors.lineOf(context))),
    ),
    child: Material(
      color: Colors.transparent,
      child: SafeArea(
      top: false,
      child: SizedBox(
        height: 64,
        child: Row(
          children: [
            _NavigationItem(
              icon: AppIconName.home,
              label: 'Beranda',
              selected: selectedSection == StudentNavigationSection.home,
              onTap: onHome,
            ),
            _NavigationItem(
              icon: AppIconName.book,
              label: 'Kelas Saya',
              selected: selectedSection == StudentNavigationSection.classRoom,
              onTap: onClass,
            ),
            _NavigationItem(
              icon: AppIconName.library,
              label: 'Materi',
              selected: selectedSection == StudentNavigationSection.materials,
              onTap: onMaterials,
            ),
            _NavigationItem(
              icon: AppIconName.progress,
              label: 'Progres',
              selected: selectedSection == StudentNavigationSection.progress,
              disabled: onProgress == null,
              onTap: onProgress,
            ),
            _NavigationItem(
              icon: AppIconName.more,
              label: 'Lainnya',
              onTap: () => _showMore(context),
            ),
          ],
        ),
      ),
    ),
    ),
  );
}

class _NavigationItem extends StatelessWidget {
  const _NavigationItem({
    required this.icon,
    required this.label,
    this.selected = false,
    this.disabled = false,
    this.onTap,
  });

  final AppIconName icon;
  final String label;
  final bool selected;
  final bool disabled;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final brandColor = AksesKelasColors.brandOf(context);
    final mutedColor = AksesKelasColors.mutedOf(context);
    final inkColor = AksesKelasColors.inkOf(context);
    final foreground = disabled
        ? mutedColor
        : selected
        ? brandColor
        : mutedColor;
    final labelColor = selected
        ? brandColor
        : disabled
        ? mutedColor
        : inkColor;
    final content = SizedBox(
      height: 60,
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          AppIcon(name: icon, color: foreground, size: 21),
          const SizedBox(height: 3),
          Text(
            label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              color: labelColor,
              fontSize: 10,
              fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
            ),
          ),
          if (disabled) ...[
            const SizedBox(height: 2),
            const Text(
              'Segera Hadir',
              maxLines: 1,
              overflow: TextOverflow.clip,
              style: TextStyle(
                color: Color(0xff526b75),
                fontSize: 9,
                height: 1,
                fontWeight: FontWeight.w500,
              ),
            ),
          ],
        ],
      ),
    );

    return Expanded(
      child: disabled
          ? Semantics(
              button: true,
              enabled: false,
              label: '$label, Segera Hadir',
              child: ExcludeSemantics(child: content),
            )
          : Semantics(
              button: true,
              enabled: true,
              selected: selected,
              label: label,
              child: ExcludeSemantics(
                child: InkWell(onTap: onTap, child: content),
              ),
            ),
    );
  }
}
