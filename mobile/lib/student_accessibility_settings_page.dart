import 'dart:async';
import 'dart:io';

import 'package:material_ui/material_ui.dart';
import 'package:http/http.dart' as http;

import 'accessibility_preferences.dart';
import 'app_icon.dart';
import 'app_theme.dart';
import 'student_navigation_bar.dart';
import 'student_accessibility_state.dart';

const _settingsBlue = AksesKelasColors.brand;
const _settingsNavy = AksesKelasColors.navy;
const _settingsMuted = AksesKelasColors.muted;

class StudentAccessibilitySettingsPage extends StatefulWidget {
  const StudentAccessibilitySettingsPage({
    required this.token,
    required this.preferencesEndpoint,
    required this.resetEndpoint,
    required this.onHome,
    required this.onClass,
    required this.onMaterials,
    required this.onLogout,
    this.onSessionInvalid,
    this.client,
    this.sharedState,
    this.onEvaluations,
    this.bottomBar,
    super.key,
  });

  final String token;
  final Uri preferencesEndpoint;
  final Uri resetEndpoint;
  final VoidCallback onHome;
  final VoidCallback onClass;
  final VoidCallback onMaterials;
  final Future<void> Function() onLogout;
  final Future<void> Function()? onSessionInvalid;
  final http.Client? client;
  final StudentAccessibilityState? sharedState;
  final VoidCallback? onEvaluations;
  final Widget? bottomBar;

  @override
  State<StudentAccessibilitySettingsPage> createState() =>
      _StudentAccessibilitySettingsPageState();
}

class _StudentAccessibilitySettingsPageState
    extends State<StudentAccessibilitySettingsPage> {
  late http.Client? _client;
  late AccessibilityPreferencesRepository? _repository;
  AccessibilityPreferences? _saved;
  AccessibilityPreferences? _draft;
  String? _error;
  String? _notice;
  bool _loading = true;
  bool _saving = false;
  bool _resetting = false;
  int _requestVersion = 0;

  bool get _busy => _saving || _resetting;
  bool get _dirty =>
      _saved != null && _draft != null && !_draft!.sameAs(_saved!);

  @override
  void initState() {
    super.initState();
    _createRepository();
    final shared = widget.sharedState;
    if (shared != null && shared.hasConfirmedPreferences) {
      _saved = shared.preferences;
      _draft = shared.preferences;
      _loading = false;
    } else {
      _loadPreferences();
    }
  }

  @override
  void didUpdateWidget(covariant StudentAccessibilitySettingsPage oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.token != widget.token ||
        oldWidget.preferencesEndpoint != widget.preferencesEndpoint ||
        oldWidget.resetEndpoint != widget.resetEndpoint) {
      _requestVersion++;
      _saved = null;
      _draft = null;
      _notice = null;
      _error = null;
      _loading = true;
      _loadPreferences();
    }
  }

  void _createRepository() {
    if (widget.sharedState != null) {
      _client = null;
      _repository = null;
      return;
    }
    _client = widget.client ?? http.Client();
    _repository = AccessibilityPreferencesRepository(client: _client!);
  }

  @override
  void dispose() {
    _requestVersion++;
    if (widget.client == null) _client?.close();
    super.dispose();
  }

  Future<void> _loadPreferences() async {
    final version = ++_requestVersion;
    final token = widget.token;
    setState(() {
      _loading = true;
      _error = null;
      _notice = null;
    });

    try {
      final preferences = widget.sharedState == null
          ? await _repository!.fetch(widget.preferencesEndpoint, token)
          : await widget.sharedState!.refresh();
      if (!mounted || version != _requestVersion) return;
      setState(() {
        _saved = preferences;
        _draft = preferences;
        _loading = false;
      });
    } on AccessibilityPreferencesApiException catch (error) {
      if (!mounted || version != _requestVersion) return;
      if (error.statusCode == 401 && widget.onSessionInvalid != null) {
        setState(() {
          _loading = false;
          _error = error.message;
        });
        await widget.onSessionInvalid!();
        return;
      }
      setState(() {
        _loading = false;
        _error = error.statusCode == 403
            ? 'Akun ini tidak memiliki akses ke pengaturan aksesibilitas.'
            : error.message;
      });
    } on TimeoutException catch (error) {
      _setLoadError(version, accessibilityNetworkMessage(error));
    } on SocketException catch (error) {
      _setLoadError(version, accessibilityNetworkMessage(error));
    } on http.ClientException catch (error) {
      _setLoadError(version, accessibilityNetworkMessage(error));
    } on FormatException catch (error) {
      _setLoadError(version, accessibilityNetworkMessage(error));
    } catch (error) {
      _setLoadError(version, accessibilityNetworkMessage(error));
    }
  }

  void _setLoadError(int version, String message) {
    if (!mounted || version != _requestVersion) return;
    setState(() {
      _loading = false;
      _error = message;
    });
  }

  Future<void> _refreshPreferences() async {
    if (_dirty) {
      final discard = await showDialog<bool>(
        context: context,
        builder: (context) => AlertDialog(
          title: const Text('Muat preferensi terbaru?'),
          content: const Text(
            'Perubahan yang belum disimpan akan diganti dengan data terbaru dari server.',
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context, false),
              child: const Text('Pertahankan draft'),
            ),
            FilledButton(
              onPressed: () => Navigator.pop(context, true),
              child: const Text('Muat ulang'),
            ),
          ],
        ),
      );
      if (discard != true || !mounted) return;
    }
    await _loadPreferences();
  }

  void _change(AccessibilityPreferences value) {
    setState(() {
      _draft = value;
      _notice = null;
      _error = null;
    });
  }

  Future<void> _save() async {
    final draft = _draft;
    if (draft == null || _busy || !_dirty) return;
    final version = ++_requestVersion;
    final token = widget.token;
    setState(() {
      _saving = true;
      _error = null;
      _notice = null;
    });

    try {
      final saved = widget.sharedState == null
          ? await _repository!.update(
              widget.preferencesEndpoint,
              token,
              draft,
              baseline: _saved,
            )
          : await widget.sharedState!.update(draft);
      if (!mounted || version != _requestVersion) return;
      setState(() {
        _saved = saved;
        _draft = saved;
        _saving = false;
        _notice = 'Pengaturan aksesibilitas berhasil disimpan.';
      });
    } on AccessibilityPreferencesApiException catch (error) {
      if (!mounted || version != _requestVersion) return;
      if (error.statusCode == 401 && widget.onSessionInvalid != null) {
        setState(() {
          _saving = false;
          _error = error.message;
        });
        await widget.onSessionInvalid!();
        return;
      }
      setState(() {
        _saving = false;
        _error = error.statusCode == 403
            ? 'Akun ini tidak memiliki akses untuk menyimpan pengaturan.'
            : error.message;
      });
    } on TimeoutException catch (error) {
      _setSaveError(version, accessibilityNetworkMessage(error));
    } on SocketException catch (error) {
      _setSaveError(version, accessibilityNetworkMessage(error));
    } on http.ClientException catch (error) {
      _setSaveError(version, accessibilityNetworkMessage(error));
    } on FormatException catch (error) {
      _setSaveError(version, accessibilityNetworkMessage(error));
    } catch (error) {
      _setSaveError(version, accessibilityNetworkMessage(error));
    }
  }

  void _setSaveError(int version, String message) {
    if (!mounted || version != _requestVersion) return;
    setState(() {
      _saving = false;
      _error = message;
    });
  }

  Future<void> _confirmReset() async {
    if (_busy) return;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Atur ulang pengaturan?'),
        content: const Text(
          'Semua preferensi akan dikembalikan ke nilai awal pada akun Anda.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Atur ulang'),
          ),
        ],
      ),
    );
    if (confirmed == true && mounted) await _reset();
  }

  Future<void> _reset() async {
    if (_busy) return;
    final version = ++_requestVersion;
    final token = widget.token;
    setState(() {
      _resetting = true;
      _error = null;
      _notice = null;
    });

    try {
      final reset = widget.sharedState == null
          ? await _repository!.reset(widget.resetEndpoint, token)
          : await widget.sharedState!.reset();
      if (!mounted || version != _requestVersion) return;
      setState(() {
        _saved = reset;
        _draft = reset;
        _resetting = false;
        _notice = 'Pengaturan dikembalikan ke nilai awal.';
      });
    } on AccessibilityPreferencesApiException catch (error) {
      if (!mounted || version != _requestVersion) return;
      if (error.statusCode == 401 && widget.onSessionInvalid != null) {
        setState(() {
          _resetting = false;
          _error = error.message;
        });
        await widget.onSessionInvalid!();
        return;
      }
      setState(() {
        _resetting = false;
        _error = error.statusCode == 403
            ? 'Akun ini tidak memiliki akses untuk mengatur ulang pengaturan.'
            : error.message;
      });
    } on TimeoutException catch (error) {
      _setResetError(version, accessibilityNetworkMessage(error));
    } on SocketException catch (error) {
      _setResetError(version, accessibilityNetworkMessage(error));
    } on http.ClientException catch (error) {
      _setResetError(version, accessibilityNetworkMessage(error));
    } on FormatException catch (error) {
      _setResetError(version, accessibilityNetworkMessage(error));
    } catch (error) {
      _setResetError(version, accessibilityNetworkMessage(error));
    }
  }

  void _setResetError(int version, String message) {
    if (!mounted || version != _requestVersion) return;
    setState(() {
      _resetting = false;
      _error = message;
    });
  }

  Widget _selectField({
    required String label,
    required String value,
    required Map<String, String> options,
    required ValueChanged<String?> onChanged,
  }) => DropdownButtonFormField<String>(
    initialValue: value,
    isExpanded: true,
    decoration: InputDecoration(
      labelText: label,
      filled: true,
      fillColor: AksesKelasColors.surfaceOf(context),
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(10),
        borderSide: BorderSide(color: AksesKelasColors.lineOf(context)),
      ),
    ),
    items: [
      for (final entry in options.entries)
        DropdownMenuItem(value: entry.key, child: Text(entry.value)),
    ],
    onChanged: _busy ? null : onChanged,
  );

  Widget _sectionCard({required String title, required Widget child}) =>
      Container(
        width: double.infinity,
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: AksesKelasColors.surfaceOf(context),
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: AksesKelasColors.lineOf(context)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              title,
              style: TextStyle(
                color: AksesKelasColors.navyOf(context),
                fontSize: 17,
                fontWeight: FontWeight.w700,
              ),
            ),
            const SizedBox(height: 14),
            child,
          ],
        ),
      );

  Widget _preview(AccessibilityPreferences preferences) {
    final scale = switch (preferences.fontSize) {
      'large' => 1.25,
      'larger' => 1.5,
      _ => 1.0,
    };
    final lineHeight = switch (preferences.lineSpacing) {
      'relaxed' => 1.8,
      'wide' => 2.1,
      _ => 1.55,
    };
    final paragraphGap = switch (preferences.paragraphSpacing) {
      'relaxed' => 20.0,
      'wide' => 28.0,
      _ => 12.0,
    };
    final highContrast = preferences.contrastMode == 'high';
    final ink = highContrast ? Colors.black : AksesKelasColors.navyOf(context);
    final background =
        highContrast ? Colors.white : AksesKelasColors.paperOf(context);
    final fontFamily = preferences.fontFamily == 'system'
        ? 'Roboto'
        : AksesKelasTheme.fontFamily;
    final bodyStyle = TextStyle(
      color: ink,
      fontFamily: fontFamily,
      fontFamilyFallback: AksesKelasTheme.fontFallback,
      fontSize: 15 * scale,
      height: lineHeight,
    );

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: background,
        border: Border.all(
          color: highContrast ? Colors.black : AksesKelasColors.lineOf(context),
          width: highContrast ? 2 : 1,
        ),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Pratinjau tampilan',
            style: TextStyle(
              color: highContrast ? Colors.black : AksesKelasColors.navyOf(context),
              fontSize: 17,
              fontWeight: FontWeight.w700,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            'Contoh materi · perubahan belum disimpan',
            style: TextStyle(
              color: highContrast ? Colors.black87 : AksesKelasColors.mutedOf(context),
              fontSize: 12,
            ),
          ),
          const SizedBox(height: 14),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: highContrast ? Colors.white : AksesKelasColors.surfaceOf(context),
              border: Border.all(
                color: highContrast ? Colors.black : AksesKelasColors.lineOf(context),
                width: highContrast ? 2 : 1,
              ),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Pengenalan Pecahan',
                  style: TextStyle(
                    color: ink,
                    fontFamily: fontFamily,
                    fontSize: 18 * scale,
                    fontWeight: FontWeight.w700,
                    height: lineHeight,
                  ),
                ),
                SizedBox(height: paragraphGap),
                Text(
                  'Pecahan merupakan bagian dari suatu keseluruhan. Pecahan terdiri dari pembilang dan penyebut.',
                  style: bodyStyle,
                ),
                SizedBox(height: paragraphGap),
                Text(
                  'Jika sebuah kue dibagi menjadi empat bagian sama besar, setiap bagian bernilai satu per empat.',
                  style: bodyStyle,
                ),
              ],
            ),
          ),
          const SizedBox(height: 10),
          const Text(
            'Pratinjau ini tidak mengubah tampilan halaman lain. Preferensi audio dan materi sederhana hanya disimpan.',
            style: TextStyle(color: _settingsMuted, fontSize: 12, height: 1.5),
          ),
        ],
      ),
    );
  }

  Widget _content(AccessibilityPreferences preferences) => RefreshIndicator(
    onRefresh: _refreshPreferences,
    child: ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 20),
      children: [
        Text(
          'Sesuaikan tampilan dan pengalaman belajar Anda.',
          style: TextStyle(color: _settingsMuted, fontSize: 14, height: 1.5),
        ),
        const SizedBox(height: 16),
        if (_error != null)
          Semantics(
            liveRegion: true,
            child: Container(
              margin: const EdgeInsets.only(bottom: 14),
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: const Color(0xfffff0f1),
                border: Border.all(color: const Color(0xffefb9c0)),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Text(
                _error!,
                style: const TextStyle(color: Color(0xff8f1d31)),
              ),
            ),
          ),
        if (_notice != null)
          Semantics(
            liveRegion: true,
            child: Container(
              margin: const EdgeInsets.only(bottom: 14),
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: const Color(0xffeaf7ef),
                border: Border.all(color: const Color(0xffa6d9b5)),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Text(
                _notice!,
                style: const TextStyle(color: Color(0xff14532d)),
              ),
            ),
          ),
        _sectionCard(
          title: 'Preferensi tampilan',
          child: Column(
            children: [
              _selectField(
                label: 'Ukuran teks',
                value: preferences.fontSize,
                options: const {
                  'default': 'Normal',
                  'large': 'Besar',
                  'larger': 'Ekstra besar',
                },
                onChanged: (value) => value == null
                    ? null
                    : _change(preferences.copyWith(fontSize: value)),
              ),
              const SizedBox(height: 12),
              _selectField(
                label: 'Jenis huruf',
                value: preferences.fontFamily,
                options: const {
                  'poppins': 'Plus Jakarta Sans',
                  'system': 'Font sistem',
                },
                onChanged: (value) => value == null
                    ? null
                    : _change(preferences.copyWith(fontFamily: value)),
              ),
              const SizedBox(height: 12),
              _selectField(
                label: 'Kontras',
                value: preferences.contrastMode,
                options: const {
                  'standard': 'Standar',
                  'high': 'Kontras tinggi',
                },
                onChanged: (value) => value == null
                    ? null
                    : _change(preferences.copyWith(contrastMode: value)),
              ),
              const SizedBox(height: 12),
              _selectField(
                label: 'Jarak antarbaris',
                value: preferences.lineSpacing,
                options: const {
                  'normal': 'Normal',
                  'relaxed': 'Renggang',
                  'wide': 'Sangat renggang',
                },
                onChanged: (value) => value == null
                    ? null
                    : _change(preferences.copyWith(lineSpacing: value)),
              ),
              const SizedBox(height: 12),
              _selectField(
                label: 'Jarak antarparagraf',
                value: preferences.paragraphSpacing,
                options: const {
                  'normal': 'Normal',
                  'relaxed': 'Renggang',
                  'wide': 'Sangat renggang',
                },
                onChanged: (value) => value == null
                    ? null
                    : _change(preferences.copyWith(paragraphSpacing: value)),
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        _sectionCard(
          title: 'Preferensi pembelajaran',
          child: Column(
            children: [
              _selectField(
                label: 'Format materi pilihan',
                value: preferences.preferredMaterialFormat,
                options: const {
                  'automatic': 'Otomatis',
                  'text': 'Teks',
                  'audio': 'Audio',
                  'visual': 'Visual',
                  'simplified': 'Materi sederhana',
                },
                onChanged: (value) => value == null
                    ? null
                    : _change(
                        preferences.copyWith(preferredMaterialFormat: value),
                      ),
              ),
              const SizedBox(height: 12),
              _selectField(
                label: 'Kecepatan audio',
                value: preferences.audioPlaybackSpeed.toStringAsFixed(2),
                options: const {
                  '0.75': '0,75×',
                  '1.00': '1,00×',
                  '1.25': '1,25×',
                  '1.50': '1,50×',
                  '1.75': '1,75×',
                  '2.00': '2,00×',
                },
                onChanged: (value) => value == null
                    ? null
                    : _change(
                        preferences.copyWith(
                          audioPlaybackSpeed: double.parse(value),
                        ),
                      ),
              ),
              const SizedBox(height: 10),
              const Align(
                alignment: Alignment.centerLeft,
                child: Text(
                  'Format audio dan materi sederhana disimpan sebagai preferensi. Audio, TTS, dan konversi materi belum tersedia untuk fitur ini.',
                  style: TextStyle(
                    color: _settingsMuted,
                    fontSize: 12,
                    height: 1.5,
                  ),
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        MediaQuery(
          data: MediaQuery.of(context).copyWith(
            textScaler: MediaQueryData.fromView(View.of(context)).textScaler,
          ),
          child: _preview(preferences),
        ),
        const SizedBox(height: 16),
      ],
    ),
  );

  @override
  Widget build(BuildContext context) {
    final preferences = _draft;
    return Scaffold(
      backgroundColor: AksesKelasColors.paperOf(context),
      appBar: AppBar(
        backgroundColor: AksesKelasColors.surfaceOf(context),
        foregroundColor: AksesKelasColors.navyOf(context),
        title: const Text(
          'Pengaturan Aksesibilitas',
          style: TextStyle(fontSize: 17, fontWeight: FontWeight.w700),
        ),
        leading: IconButton(
          tooltip: 'Kembali',
          onPressed: () => Navigator.maybePop(context),
          icon: const AppIcon(name: AppIconName.arrowLeft),
        ),
        actions: [
          IconButton(
            tooltip: 'Muat preferensi terbaru',
            onPressed: _loading || _busy ? null : _refreshPreferences,
            icon: AppIcon(
              name: AppIconName.refresh,
              color: AksesKelasColors.brandOf(context),
            ),
          ),
        ],
      ),
      body: _loading && preferences == null
          ? const Center(child: CircularProgressIndicator(color: _settingsBlue))
          : preferences == null
          ? Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Semantics(
                      liveRegion: true,
                      child: Text(_error ?? 'Pengaturan belum tersedia.'),
                    ),
                    const SizedBox(height: 12),
                    OutlinedButton.icon(
                      onPressed: _loading ? null : _loadPreferences,
                      icon: const AppIcon(name: AppIconName.refresh),
                      label: const Text('Coba lagi'),
                    ),
                  ],
                ),
              ),
            )
          : _content(preferences),
      bottomNavigationBar: preferences == null
          ? null
          : SafeArea(
              top: false,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Padding(
                    padding: const EdgeInsets.fromLTRB(12, 8, 12, 10),
                    child: Row(
                      children: [
                        Expanded(
                          child: OutlinedButton(
                            onPressed: _busy ? null : _confirmReset,
                            style: OutlinedButton.styleFrom(
                              minimumSize: const Size.fromHeight(48),
                              foregroundColor: _settingsNavy,
                              side: const BorderSide(color: Color(0xffd9e5e4)),
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(10),
                              ),
                            ),
                            child: _resetting
                                ? const SizedBox.square(
                                    dimension: 18,
                                    child: CircularProgressIndicator(
                                      strokeWidth: 2,
                                    ),
                                  )
                                : const Text('Atur ulang'),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: FilledButton(
                            onPressed: _busy || !_dirty ? null : _save,
                            style: FilledButton.styleFrom(
                              minimumSize: const Size.fromHeight(48),
                              backgroundColor: _settingsBlue,
                              foregroundColor: Colors.white,
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(10),
                              ),
                            ),
                            child: _saving
                                ? const SizedBox.square(
                                    dimension: 18,
                                    child: CircularProgressIndicator(
                                      strokeWidth: 2,
                                      color: Colors.white,
                                    ),
                                  )
                                : const Text('Simpan pengaturan'),
                          ),
                        ),
                      ],
                    ),
                  ),
                  widget.bottomBar ??
                  StudentNavigationBar(
                    selectedSection: StudentNavigationSection.accessibility,
                    onHome: widget.onHome,
                    onClass: widget.onClass,
                    onMaterials: widget.onMaterials,
                    onAccessibility: () {
                      _refreshPreferences();
                    },
                    onEvaluations: widget.onEvaluations,
                    onLogout: widget.onLogout,
                  ),
                ],
              ),
            ),
    );
  }
}
