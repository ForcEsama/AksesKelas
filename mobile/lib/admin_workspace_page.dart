import 'dart:async';

import 'package:material_ui/material_ui.dart';
import 'package:http/http.dart' as http;

import 'admin_workspace_api.dart';
import 'app_icon.dart';
import 'app_theme.dart';

class AdminWorkspacePage extends StatefulWidget {
  const AdminWorkspacePage({
    super.key,
    required this.apiBaseUrl,
    required this.token,
    required this.user,
    required this.onLogout,
    required this.onSessionInvalid,
    this.client,
  });

  final String apiBaseUrl;
  final String token;
  final Map<String, dynamic> user;
  final Future<void> Function() onLogout;
  final VoidCallback onSessionInvalid;
  final http.Client? client;

  @override
  State<AdminWorkspacePage> createState() => _AdminWorkspacePageState();
}

class _AdminWorkspacePageState extends State<AdminWorkspacePage> {
  final GlobalKey<ScaffoldState> _scaffoldKey = GlobalKey<ScaffoldState>();
  final GlobalKey<FormState> _configurationFormKey = GlobalKey<FormState>();
  late final AdminWorkspaceApi _api;
  String _section = 'overview';
  int _page = 1;
  int _lastPage = 1;
  String _search = '';
  String _activeFilter = '';
  String _placementFilter = '';
  String _placementYear = '';
  String _placementClass = '';
  String _assignmentYear = '';
  String _assignmentClass = '';
  String _assignmentSubject = '';
  String _auditSearch = '';
  String _auditOutcome = '';
  String _auditScope = 'all';
  int? _configurationSchoolId;
  String _emergencySearch = '';
  String _emergencyType = '';
  String _emergencyStatus = 'all';
  final _notificationTitle = TextEditingController();
  final _notificationBody = TextEditingController();
  final _notificationReason = TextEditingController();
  final _notificationClassIds = TextEditingController();
  final _transferReason = TextEditingController();
  int? _notificationSchoolId;
  int? _transferRecipientId;
  Map<String, dynamic>? _transferPreview;
  bool _transferConfirmed = false;
  String _notificationScope = 'all_school';
  int? _editingNotificationId;
  late Future<Map<String, dynamic>> _future;
  bool _busy = false;
  String? _updatedProfileName;

  static const _sections = <String, (String, AppIconName)>{
    'overview': ('Ringkasan', AppIconName.home),
    'students': ('Siswa', AppIconName.users),
    'teachers': ('Guru', AppIconName.graduationCap),
    'academic-years': ('Tahun ajaran', AppIconName.calendar),
    'classes': ('Kelas', AppIconName.classGroup),
    'subjects': ('Mata pelajaran', AppIconName.book),
    'placements': ('Penempatan siswa', AppIconName.users),
    'assignments': ('Penugasan guru', AppIconName.assignments),
    'monitoring-students': ('Pantau siswa', AppIconName.activity),
    'monitoring-teachers': ('Pantau guru', AppIconName.activity),
    'profile': ('Profil saya', AppIconName.user),
    'security': ('Keamanan akun', AppIconName.shield),
    'audit-log': ('Log audit', AppIconName.history),
    'sessions': ('Sesi saya', AppIconName.lock),
    'system-config': ('Konfigurasi sistem', AppIconName.settings),
    'emergency-content': ('Kontrol konten darurat', AppIconName.lock),
    'emergency-activity': ('Aktivitas darurat', AppIconName.history),
    'emergency-notifications': (
      'Notifikasi darurat',
      AppIconName.notifications,
    ),
    'administrator-transfer': ('Pengalihan administrator', AppIconName.users),
  };

  @override
  void initState() {
    super.initState();
    _api = AdminWorkspaceApi(
      apiBaseUrl: widget.apiBaseUrl,
      token: widget.token,
      client: widget.client,
    );
    _future = _load();
  }

  @override
  void dispose() {
    _api.close();
    _notificationTitle.dispose();
    _notificationBody.dispose();
    _notificationReason.dispose();
    _notificationClassIds.dispose();
    _transferReason.dispose();
    super.dispose();
  }

  String get _title => _sections[_section]?.$1 ?? 'Ringkasan';

  String get _endpoint => switch (_section) {
    'students' || 'monitoring-students' => 'students',
    'teachers' || 'monitoring-teachers' => 'teachers',
    'placements' => 'students',
    'assignments' => 'teachers',
    'academic-years' => 'academic-years',
    'classes' => 'classes',
    'subjects' => 'subjects',
    _ => '',
  };

  Future<Map<String, dynamic>> _load() async {
    try {
      if (_section == 'overview') {
        return await _api.request('GET', 'dashboard');
      }
      if (_section == 'profile') {
        return await _api.request('GET', '/user');
      }
      if (_section == 'security') {
        return await _api.request('GET', 'security/overview');
      }
      if (_section == 'administrator-transfer') {
        final eligibility = await _api.request(
          'GET',
          'administrator-transfers/eligibility',
        );
        final requests = eligibility['schema_available'] == true
            ? await _api.request('GET', 'administrator-transfers')
            : const <String, dynamic>{'items': <dynamic>[]};
        return {
          'eligibility': eligibility,
          'items': _dataRows(requests['items']),
        };
      }
      if (_section == 'audit-log') {
        return await _api.request(
          'GET',
          'audit-events',
          query: {
            'page': _page,
            if (_auditSearch.trim().isNotEmpty) 'search': _auditSearch.trim(),
            if (_auditOutcome.isNotEmpty) 'outcome': _auditOutcome,
            if (_auditScope != 'all') 'scope': _auditScope,
          },
        );
      }
      if (_section == 'sessions') {
        return await _api.request('GET', 'sessions');
      }
      if (_section == 'system-config') {
        return await _api.request('GET', 'system-config');
      }
      if (_section == 'emergency-content') {
        return await _api.request(
          'GET',
          'emergency/content',
          query: {
            if (_emergencySearch.trim().isNotEmpty)
              'search': _emergencySearch.trim(),
            if (_emergencyType.isNotEmpty) 'type': _emergencyType,
            'status': _emergencyStatus,
          },
        );
      }
      if (_section == 'emergency-notifications') {
        final response = await Future.wait([
          _api.request(
            'GET',
            'emergency/notifications',
            query: {'page': _page},
          ),
          _api.request('GET', 'schools'),
        ]);
        return {
          ...response[0],
          'schools': _dataRows(response[1]['items'] ?? response[1]['data']),
        };
      }
      if (_section == 'emergency-activity') {
        return await _api.request(
          'GET',
          'emergency/activity',
          query: {
            'page': _page,
            if (_auditSearch.trim().isNotEmpty) 'search': _auditSearch.trim(),
            if (_auditOutcome.isNotEmpty) 'outcome': _auditOutcome,
          },
        );
      }
      final query = <String, Object?>{'page': _page};
      if (_search.isNotEmpty) query['search'] = _search;
      if (_section == 'placements') {
        if (_placementFilter.isNotEmpty) query['placement'] = _placementFilter;
        if (_placementYear.isNotEmpty) query['academic_year'] = _placementYear;
        if (_placementClass.isNotEmpty) query['class_id'] = _placementClass;
      }
      if (_section == 'assignments') {
        if (_assignmentYear.isNotEmpty) {
          query['academic_year'] = _assignmentYear;
        }
        if (_assignmentClass.isNotEmpty) {
          query['class_id'] = _assignmentClass;
        }
        if (_assignmentSubject.isNotEmpty) {
          query['subject_id'] = _assignmentSubject;
        }
      }
      if (_activeFilter.isNotEmpty &&
          ['students', 'teachers', 'subjects'].contains(_section)) {
        query['is_active'] = _activeFilter;
      }
      return await _api.request('GET', _endpoint, query: query);
    } on AdminSessionExpired {
      widget.onSessionInvalid();
      rethrow;
    }
  }

  Future<void> _refresh() async {
    setState(() => _future = _load());
    await _future;
  }

  void _select(String section) {
    _scaffoldKey.currentState?.closeDrawer();
    setState(() {
      _section = section;
      _page = 1;
      _lastPage = 1;
      _search = '';
      _activeFilter = '';
      _placementFilter = '';
      _placementYear = '';
      _placementClass = '';
      _assignmentYear = '';
      _assignmentClass = '';
      _assignmentSubject = '';
      if (section == 'audit-log') {
        _auditSearch = '';
        _auditOutcome = '';
        _auditScope = 'all';
      }
      _future = _load();
    });
  }

  void _searchFor(String value) {
    setState(() {
      _search = value.trim();
      _page = 1;
      _future = _load();
    });
  }

  @override
  Widget build(BuildContext context) => PopScope(
    canPop: false,
    onPopInvokedWithResult: (didPop, _) {
      if (!didPop && _section != 'overview') _select('overview');
    },
    child: Scaffold(
      key: _scaffoldKey,
      backgroundColor: AksesKelasColors.paperOf(context),
      appBar: AppBar(
        title: Text(_title),
        actions: [
          IconButton(
            tooltip: 'Muat ulang',
            onPressed: _busy ? null : _refresh,
            icon: const AppIcon(name: AppIconName.refresh),
          ),
          IconButton(
            tooltip: 'Keluar dari AksesKelas',
            onPressed: _busy ? null : widget.onLogout,
            icon: const AppIcon(name: AppIconName.logout),
          ),
          const SizedBox(width: 8),
        ],
      ),
      drawer: _drawer(),
      body: SafeArea(
        child: FutureBuilder<Map<String, dynamic>>(
          future: _future,
          builder: (context, snapshot) {
            if (snapshot.connectionState != ConnectionState.done) {
              return const Center(child: CircularProgressIndicator());
            }
            if (snapshot.hasError) {
              return _errorState(snapshot.error.toString());
            }
            final data = snapshot.data ?? const {};
            if (_section == 'overview') return _dashboard(data);
            if (_section == 'profile') return _profile(data);
            if (_section == 'security') return _securityOverview(data);
            if (_section == 'audit-log') return _auditLog(data);
            if (_section == 'emergency-activity') {
              return _auditLog(data, emergencyOnly: true);
            }
            if (_section == 'system-config') return _systemConfiguration(data);
            if (_section == 'emergency-content') return _emergencyContent(data);
            if (_section == 'emergency-notifications') {
              return _emergencyNotifications(data);
            }
            if (_section == 'sessions') return _sessions(data);
            if (_section == 'administrator-transfer') {
              return _administratorTransfer(data);
            }
            return _listing(data);
          },
        ),
      ),
    ),
  );

  Widget _drawer() => Drawer(
    child: SafeArea(
      child: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 18, 20, 14),
            child: Row(
              children: [
                const AppIcon(
                  name: AppIconName.school,
                  color: AksesKelasColors.brand,
                  size: 30,
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'AksesKelas',
                        style: Theme.of(context).textTheme.titleLarge,
                      ),
                      const Text('Ruang administrator'),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const Divider(),
          Expanded(
            child: ListView(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
              children: [
                _navTile('overview'),
                const _NavGroupLabel('Pengguna'),
                _navTile('students'),
                _navTile('teachers'),
                const _NavGroupLabel('Akademik'),
                _navTile('academic-years'),
                _navTile('classes'),
                _navTile('subjects'),
                const _NavGroupLabel('Penempatan dan penugasan'),
                _navTile('placements'),
                _navTile('assignments'),
                const _NavGroupLabel('Monitoring'),
                _navTile('monitoring-students'),
                _navTile('monitoring-teachers'),
                const _NavGroupLabel('Akun'),
                _navTile('profile'),
                const _NavGroupLabel('Keamanan'),
                _navTile('security'),
                _navTile('audit-log'),
                _navTile('sessions'),
                _navTile('system-config'),
                _navTile('emergency-content'),
                _navTile('emergency-notifications'),
                _navTile('emergency-activity'),
                _navTile('administrator-transfer'),
              ],
            ),
          ),
          const Divider(height: 1),
          ListTile(
            leading: const AppIcon(name: AppIconName.logout),
            title: const Text('Keluar'),
            onTap: widget.onLogout,
          ),
        ],
      ),
    ),
  );

  Widget _navTile(String key) {
    final config = _sections[key]!;
    return ListTile(
      minVerticalPadding: 8,
      selected: _section == key,
      selectedTileColor: AksesKelasColors.brandSoftOf(context),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      leading: AppIcon(
        name: config.$2,
        color: _section == key
            ? AksesKelasColors.brandOf(context)
            : AksesKelasColors.mutedOf(context),
      ),
      title: Text(config.$1),
      onTap: () => _select(key),
    );
  }

  Future<Map<String, String>?> _collectSecurityCredentials({
    required String title,
    bool includeNewPassword = false,
  }) async {
    final password = TextEditingController();
    final code = TextEditingController();
    final replacement = TextEditingController();
    final confirmation = TextEditingController();
    final result = await showDialog<Map<String, String>>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(title),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(
                controller: password,
                obscureText: true,
                autofillHints: const [AutofillHints.password],
                decoration: const InputDecoration(
                  labelText: 'Kata sandi saat ini',
                ),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: code,
                keyboardType: TextInputType.number,
                autofillHints: const [AutofillHints.oneTimeCode],
                decoration: const InputDecoration(
                  labelText: 'Kode authenticator terbaru',
                ),
              ),
              if (includeNewPassword) ...[
                const SizedBox(height: 12),
                TextField(
                  controller: replacement,
                  obscureText: true,
                  decoration: const InputDecoration(
                    labelText: 'Kata sandi baru, minimal 12 karakter',
                  ),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: confirmation,
                  obscureText: true,
                  decoration: const InputDecoration(
                    labelText: 'Ulangi kata sandi baru',
                  ),
                ),
              ],
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () {
              if (password.text.isEmpty || code.text.length < 6) return;
              if (includeNewPassword &&
                  (replacement.text.length < 12 ||
                      replacement.text != confirmation.text)) {
                return;
              }
              Navigator.pop(dialogContext, {
                'password': password.text,
                'code': code.text,
                'new_password': replacement.text,
                'new_password_confirmation': confirmation.text,
              });
            },
            child: const Text('Lanjutkan'),
          ),
        ],
      ),
    );
    // showDialog completes at pop initiation; wait for its reverse transition
    // before disposing controllers still attached to the outgoing route.
    await Future<void>.delayed(const Duration(milliseconds: 250));
    password.clear();
    code.clear();
    replacement.clear();
    confirmation.clear();
    password.dispose();
    code.dispose();
    replacement.dispose();
    confirmation.dispose();
    return result;
  }

  Future<String?> _requestStepUpGrant({
    required String action,
    required String targetType,
    required String targetId,
    required String reasonCode,
    String title = 'Verifikasi administrator',
    Map<String, Object?>? parameters,
  }) async {
    final credentials = await _collectSecurityCredentials(title: title);
    if (credentials == null) return null;
    try {
      final response = await _api.request(
        'POST',
        'security/step-up',
        body: {
          'action': action,
          'target_type': targetType,
          'target_id': targetId,
          'parameters':
              parameters ?? {'confirmed': true, 'reason_code': reasonCode},
          'reason': reasonCode,
          'password': credentials['password'],
          'code': credentials['code'],
        },
      );
      return _map(response)['grant']?.toString();
    } finally {
      credentials.clear();
    }
  }

  Future<void> _showRecoveryCodes(List<dynamic> codes) async {
    if (!mounted) return;
    await showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Simpan recovery codes'),
        content: SingleChildScrollView(
          child: SelectableText(
            codes.map((code) => code.toString()).join('\n'),
          ),
        ),
        actions: [
          FilledButton(
            onPressed: () => Navigator.pop(dialogContext),
            child: const Text('Saya sudah menyimpan'),
          ),
        ],
      ),
    );
    if (mounted) widget.onSessionInvalid();
  }

  Future<void> _changeAdminPassword(Map<String, dynamic> data) async {
    final credentials = await _collectSecurityCredentials(
      title: 'Ubah kata sandi administrator',
      includeNewPassword: true,
    );
    if (credentials == null) return;
    setState(() => _busy = true);
    try {
      final grantResponse = await _api.request(
        'POST',
        'security/step-up',
        body: {
          'action': 'admin.password.change',
          'target_type': 'user',
          'target_id': '${data['account_id']}',
          'parameters': {'confirmed': true, 'reason_code': 'PASSWORD_ROTATION'},
          'reason': 'PASSWORD_ROTATION',
          'password': credentials['password'],
          'code': credentials['code'],
        },
      );
      await _api.request(
        'POST',
        'security/password',
        body: {
          'step_up_grant': _map(grantResponse)['grant'],
          'password': credentials['new_password'],
          'password_confirmation': credentials['new_password_confirmation'],
        },
      );
      widget.onSessionInvalid();
    } on AdminSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showMessage(error.toString(), error: true);
    } finally {
      credentials.clear();
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _regenerateAdminRecoveryCodes(Map<String, dynamic> data) async {
    final grant = await _requestStepUpGrant(
      action: 'admin.mfa.recovery.regenerate',
      targetType: 'admin_mfa_factor',
      targetId: '${_map(data['mfa'])['factor_id']}',
      reasonCode: 'RECOVERY_CODE_ROTATION',
    );
    if (grant == null) return;
    setState(() => _busy = true);
    try {
      final response = await _api.request(
        'POST',
        'security/mfa/recovery-codes/regenerate',
        body: {'step_up_grant': grant},
      );
      await _showRecoveryCodes(
        (_map(response)['recovery_codes'] as List?) ?? const [],
      );
    } on AdminSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showMessage(error.toString(), error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _replaceAdminAuthenticator(Map<String, dynamic> data) async {
    final factorId = '${_map(data['mfa'])['factor_id']}';
    final beginGrant = await _requestStepUpGrant(
      action: 'admin.mfa.replace.begin',
      targetType: 'admin_mfa_factor',
      targetId: factorId,
      reasonCode: 'AUTHENTICATOR_REPLACEMENT',
    );
    if (beginGrant == null) return;
    setState(() => _busy = true);
    String? pendingSecret;
    try {
      final pendingResponse = await _api.request(
        'POST',
        'security/mfa/replacement',
        body: {'step_up_grant': beginGrant},
      );
      final pending = _map(pendingResponse);
      pendingSecret = pending['secret']?.toString();
      if (pendingSecret == null || !mounted) return;
      final newCodeController = TextEditingController();
      final confirmed = await showDialog<bool>(
        context: context,
        builder: (dialogContext) => AlertDialog(
          title: const Text('Siapkan authenticator pengganti'),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Masukkan kunci ini ke aplikasi authenticator. Authenticator lama tetap aktif sampai pengganti dikonfirmasi.',
                ),
                const SizedBox(height: 12),
                SelectableText(pendingSecret!),
                const SizedBox(height: 12),
                TextField(
                  controller: newCodeController,
                  keyboardType: TextInputType.number,
                  autofillHints: const [AutofillHints.oneTimeCode],
                  decoration: const InputDecoration(
                    labelText: 'Kode dari authenticator baru',
                  ),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(dialogContext, false),
              child: const Text('Batal'),
            ),
            FilledButton(
              onPressed: () => Navigator.pop(
                dialogContext,
                newCodeController.text.length >= 6,
              ),
              child: const Text('Konfirmasi'),
            ),
          ],
        ),
      );
      final newCode = newCodeController.text;
      newCodeController.clear();
      newCodeController.dispose();
      if (confirmed != true) return;
      final confirmGrant = await _requestStepUpGrant(
        action: 'admin.mfa.replace.confirm',
        targetType: 'admin_mfa_factor',
        targetId: factorId,
        reasonCode: 'AUTHENTICATOR_REPLACEMENT',
        title: 'Konfirmasi penggantian authenticator',
      );
      if (confirmGrant == null) return;
      final confirmation = await _api.request(
        'POST',
        'security/mfa/replacement/confirm',
        body: {'step_up_grant': confirmGrant, 'code': newCode},
      );
      await _showRecoveryCodes(
        (_map(confirmation)['recovery_codes'] as List?) ?? const [],
      );
    } on AdminSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showMessage(error.toString(), error: true);
    } finally {
      pendingSecret = null;
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _revokeAdminCredential(
    String type,
    String identifier, {
    required bool others,
    String? userId,
  }) async {
    final reason = 'SESSION_REVIEW';
    final action = others
        ? 'admin.session.revoke_others'
        : userId != null
        ? 'admin.user.session.revoke'
        : 'admin.session.revoke';
    final grant = await _requestStepUpGrant(
      action: action,
      targetType: others
          ? 'user'
          : userId != null
          ? 'user_credential'
          : type,
      targetId: userId == null
          ? identifier
          : '$userId:${type == 'user_web_session' ? 'web' : 'api'}:$identifier',
      reasonCode: reason,
      title: 'Verifikasi pencabutan akses',
    );
    if (grant == null) return;
    setState(() => _busy = true);
    try {
      if (others) {
        await _api.request(
          'POST',
          'sessions/revoke-others',
          body: {'step_up_grant': grant, 'confirmed': true},
        );
      } else if (userId != null) {
        final path = type == 'user_web_session'
            ? 'users/$userId/sessions/web/$identifier'
            : 'users/$userId/sessions/tokens/$identifier';
        await _api.request(
          'DELETE',
          path,
          body: {'step_up_grant': grant, 'confirmed': true},
        );
      } else {
        final path = type == 'web_session'
            ? 'sessions/web/$identifier'
            : 'sessions/tokens/$identifier';
        await _api.request(
          'DELETE',
          path,
          body: {'step_up_grant': grant, 'confirmed': true},
        );
      }
      _showMessage(
        others
            ? 'Sesi dan token lain berhasil dicabut.'
            : 'Akses yang dipilih berhasil dicabut.',
      );
      await _refresh();
    } on AdminSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showMessage(error.toString(), error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Widget _securityOverview(Map<String, dynamic> data) {
    final mfa = data['mfa'] is Map
        ? Map<String, dynamic>.from(data['mfa'] as Map)
        : const <String, dynamic>{};
    final actions = data['high_impact_actions'] is Map
        ? Map<String, dynamic>.from(data['high_impact_actions'] as Map)
        : const <String, dynamic>{};
    final events = _dataRows(data['recent_security_events']);
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        _securityCard(
          'Status MFA',
          mfa['enabled'] == true
              ? 'Authenticator terdaftar'
              : 'Enrollment diperlukan',
          mfa['enabled'] == true ? AppIconName.check : AppIconName.shield,
        ),
        if (mfa['enabled'] == true)
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  OutlinedButton(
                    onPressed: _busy ? null : () => _changeAdminPassword(data),
                    child: const Text('Ubah kata sandi'),
                  ),
                  OutlinedButton(
                    onPressed: _busy
                        ? null
                        : () => _replaceAdminAuthenticator(data),
                    child: const Text('Ganti authenticator'),
                  ),
                  OutlinedButton(
                    onPressed: _busy
                        ? null
                        : () => _regenerateAdminRecoveryCodes(data),
                    child: const Text('Buat ulang recovery codes'),
                  ),
                ],
              ),
            ),
          ),
        _securityCard(
          'Aksi berisiko tinggi',
          'Pengalihan tahun ajaran, kontrol darurat, pencabutan sesi, dan transfer tetap ditahan sampai verifikasi ulang terikat ke aksi tersedia.',
          AppIconName.lock,
        ),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Status kontrol',
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                const SizedBox(height: 8),
                ...actions.entries.map(
                  (entry) => ListTile(
                    contentPadding: EdgeInsets.zero,
                    title: Text(entry.key.replaceAll('_', ' ')),
                    trailing: Text(
                      entry.value == true ? 'Tersedia' : 'Ditahan',
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Aktivitas keamanan',
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                if (events.isEmpty)
                  const Padding(
                    padding: EdgeInsets.only(top: 12),
                    child: Text('Belum ada peristiwa keamanan.'),
                  ),
                ...events.map(
                  (event) => ListTile(
                    contentPadding: EdgeInsets.zero,
                    title: Text(event['action']?.toString() ?? 'Peristiwa'),
                    onTap: () => _openAuditEvent('${event['id']}'),
                    subtitle: Text(
                      '${event['outcome'] ?? '-'} · ${event['created_at'] ?? '-'}',
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }

  Widget _auditLog(Map<String, dynamic> data, {bool emergencyOnly = false}) {
    final events = _dataRows(data['data']);
    final lastPage = (data['last_page'] as num?)?.toInt() ?? 1;
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  emergencyOnly ? 'Aktivitas darurat' : 'Log audit',
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                const SizedBox(height: 6),
                const Text(
                  'Metadata dibatasi pada field yang diizinkan server.',
                ),
                const SizedBox(height: 12),
                TextFormField(
                  initialValue: _auditSearch,
                  decoration: const InputDecoration(
                    labelText: 'Cari aksi, target, alasan, atau ID korelasi',
                  ),
                  onChanged: (value) => _auditSearch = value,
                ),
                const SizedBox(height: 8),
                DropdownButtonFormField<String>(
                  initialValue: _auditOutcome,
                  decoration: const InputDecoration(labelText: 'Hasil'),
                  items: const [
                    DropdownMenuItem(value: '', child: Text('Semua hasil')),
                    DropdownMenuItem(value: 'success', child: Text('Berhasil')),
                    DropdownMenuItem(value: 'denied', child: Text('Ditolak')),
                    DropdownMenuItem(value: 'failed', child: Text('Gagal')),
                    DropdownMenuItem(
                      value: 'challenge_required',
                      child: Text('Perlu verifikasi'),
                    ),
                  ],
                  onChanged: (value) =>
                      setState(() => _auditOutcome = value ?? ''),
                ),
                const SizedBox(height: 8),
                if (!emergencyOnly)
                  DropdownButtonFormField<String>(
                    initialValue: _auditScope,
                    decoration: const InputDecoration(labelText: 'Cakupan'),
                    items: const [
                      DropdownMenuItem(
                        value: 'all',
                        child: Text('Semua audit'),
                      ),
                      DropdownMenuItem(
                        value: 'emergency',
                        child: Text('Aktivitas darurat'),
                      ),
                    ],
                    onChanged: (value) =>
                        setState(() => _auditScope = value ?? 'all'),
                  ),
                const SizedBox(height: 8),
                Align(
                  alignment: Alignment.centerLeft,
                  child: FilledButton(
                    onPressed: _busy
                        ? null
                        : () => setState(() {
                            _page = 1;
                            _future = _load();
                          }),
                    child: const Text('Terapkan filter'),
                  ),
                ),
                if (events.isEmpty)
                  const Padding(
                    padding: EdgeInsets.only(top: 12),
                    child: Text('Belum ada peristiwa audit.'),
                  ),
                ...events.map(
                  (event) => ListTile(
                    contentPadding: EdgeInsets.zero,
                    title: Text(event['action']?.toString() ?? 'Peristiwa'),
                    onTap: () => _openAuditEvent('${event['id']}'),
                    subtitle: Text(
                      '${event['actor_role'] ?? 'Sistem'} · ${event['outcome'] ?? '-'} · ${event['created_at'] ?? '-'}',
                    ),
                  ),
                ),
                if (lastPage > 1)
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        'Halaman ${data['current_page'] ?? 1} dari $lastPage',
                      ),
                      TextButton(
                        onPressed: _page <= 1
                            ? null
                            : () => setState(() {
                                _page--;
                                _future = _load();
                              }),
                        child: const Text('Sebelumnya'),
                      ),
                      TextButton(
                        onPressed: _page >= lastPage
                            ? null
                            : () => setState(() {
                                _page++;
                                _future = _load();
                              }),
                        child: const Text('Berikutnya'),
                      ),
                    ],
                  ),
              ],
            ),
          ),
        ),
      ],
    );
  }

  Future<void> _openAuditEvent(String id) async {
    try {
      final result = await _api.request('GET', 'audit-events/$id');
      final event = _map(result);
      final metadata = _map(event['metadata']);
      if (!mounted) return;
      await showDialog<void>(
        context: context,
        builder: (dialogContext) => AlertDialog(
          title: Text(event['action']?.toString() ?? 'Detail log audit'),
          content: SingleChildScrollView(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                _detail('Waktu', event['created_at']),
                _detail(
                  'Aktor',
                  '${event['actor_role'] ?? 'Sistem'} · ${event['actor_id'] ?? '-'}',
                ),
                _detail(
                  'Target',
                  '${event['target_type'] ?? '-'} ${event['target_id'] ?? ''}',
                ),
                _detail('Alasan', event['reason']),
                _detail('Hasil', event['outcome']),
                _detail('Correlation ID', event['correlation_id']),
                _detail('Metadata aman', metadata.toString()),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(dialogContext),
              child: const Text('Tutup'),
            ),
          ],
        ),
      );
    } on AdminSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showMessage(error.toString(), error: true);
    }
  }

  Widget _detail(String label, Object? value) => Padding(
    padding: const EdgeInsets.only(bottom: 10),
    child: SelectableText('$label: ${value ?? '-'}'),
  );

  Widget _sessions(Map<String, dynamic> data) {
    final sessions = _dataRows(data['sessions']);
    final tokens = _dataRows(data['tokens']);
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Sesi Website',
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                if (sessions.isEmpty)
                  const Padding(
                    padding: EdgeInsets.only(top: 12),
                    child: Text('Tidak ada sesi Website tercatat.'),
                  ),
                ...sessions.map(
                  (session) => ListTile(
                    title: const Text('Sesi akun ini'),
                    trailing: session['is_current'] == true
                        ? const Text('Perangkat ini')
                        : IconButton(
                            tooltip: 'Cabut sesi Website',
                            onPressed: _busy
                                ? null
                                : () => _revokeAdminCredential(
                                    'web_session',
                                    '${session['reference']}',
                                    others: false,
                                  ),
                            icon: const AppIcon(name: AppIconName.lock),
                          ),
                    subtitle: Text(
                      'Aktivitas terakhir ${session['last_activity'] ?? '-'}',
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Token API',
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                if (tokens.isEmpty)
                  const Padding(
                    padding: EdgeInsets.only(top: 12),
                    child: Text('Tidak ada token API tercatat.'),
                  ),
                ...tokens.map(
                  (item) => ListTile(
                    title: Text(item['label']?.toString() ?? 'Akses API'),
                    trailing: item['is_current'] == true
                        ? const Text('Perangkat ini')
                        : IconButton(
                            tooltip: 'Cabut token API',
                            onPressed: _busy
                                ? null
                                : () => _revokeAdminCredential(
                                    'api_token',
                                    '${item['id']}',
                                    others: false,
                                  ),
                            icon: const AppIcon(name: AppIconName.lock),
                          ),
                    subtitle: Text(
                      'Dibuat ${item['created_at'] ?? '-'} · digunakan ${item['last_used_at'] ?? 'belum tercatat'}',
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
        Padding(
          padding: const EdgeInsets.all(8),
          child: OutlinedButton.icon(
            onPressed: _busy || data['account_id'] == null
                ? null
                : () => _revokeAdminCredential(
                    'user',
                    '${data['account_id']}',
                    others: true,
                  ),
            icon: const AppIcon(name: AppIconName.lock),
            label: const Text('Cabut sesi dan token lain'),
          ),
        ),
      ],
    );
  }

  Widget _securityCard(String title, String detail, AppIconName icon) => Card(
    child: ListTile(
      leading: AppIcon(name: icon, color: AksesKelasColors.brandOf(context)),
      title: Text(title),
      subtitle: Text(detail),
    ),
  );

  Widget _administratorTransfer(Map<String, dynamic> data) {
    final eligibility = _map(data['eligibility']);
    final recipients = _dataRows(eligibility['recipients']);
    final requests = _dataRows(data['items']);
    final schemaAvailable = eligibility['schema_available'] == true;
    final selectedId =
        recipients.any(
          (item) => int.tryParse('${item['id']}') == _transferRecipientId,
        )
        ? _transferRecipientId
        : int.tryParse('${recipients.firstOrNull?['id']}');

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Permintaan pengalihan',
                  style: Theme.of(context).textTheme.titleLarge,
                ),
                const SizedBox(height: 8),
                const Text(
                  'Penerima harus Guru aktif di sekolah dan tahun ajaran yang sama. Role berubah hanya setelah MFA penerima, persetujuan, dan konfirmasi akhir.',
                ),
                if (!schemaAvailable) ...[
                  const SizedBox(height: 12),
                  const _InfoPanel(
                    'Skema pengalihan belum diterapkan. Fitur tetap terkunci dan tidak ada permintaan yang dapat diubah.',
                  ),
                ] else if (!eligibility.containsKey('available') ||
                    eligibility['available'] != true) ...[
                  const SizedBox(height: 12),
                  Text(
                    'Prasyarat belum terpenuhi: ${eligibility['reason_code'] ?? 'TRANSFER_UNAVAILABLE'}',
                  ),
                ] else ...[
                  const SizedBox(height: 16),
                  DropdownButtonFormField<int>(
                    initialValue: selectedId,
                    decoration: const InputDecoration(
                      labelText: 'Guru penerima',
                    ),
                    items: recipients
                        .map(
                          (item) => DropdownMenuItem<int>(
                            value: int.tryParse('${item['id']}'),
                            child: Text(
                              '${item['name'] ?? 'Guru'}${item['mfa_ready'] == true ? ' · MFA aktif' : ' · MFA perlu diaktifkan'}',
                            ),
                          ),
                        )
                        .toList(),
                    onChanged: _busy
                        ? null
                        : (value) => setState(() {
                            _transferRecipientId = value;
                            _transferPreview = null;
                            _transferConfirmed = false;
                          }),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: _transferReason,
                    minLines: 2,
                    maxLines: 4,
                    maxLength: 500,
                    decoration: const InputDecoration(
                      labelText: 'Alasan pengalihan',
                      helperText: 'Wajib ditinjau oleh penerima dan dicatat pada audit.',
                    ),
                    onChanged: (_) => setState(() {
                      _transferPreview = null;
                      _transferConfirmed = false;
                    }),
                  ),
                  Align(
                    alignment: Alignment.centerLeft,
                    child: OutlinedButton(
                      onPressed:
                          _busy ||
                              (selectedId == null) ||
                              _transferReason.text.trim().length < 3
                          ? null
                          : () => _previewAdministratorTransfer(selectedId),
                      child: const Text('Hitung dampak'),
                    ),
                  ),
                  if (_transferPreview case final preview?) ...[
                    const SizedBox(height: 16),
                    Text(
                      'Pratinjau dampak',
                      style: Theme.of(context).textTheme.titleMedium,
                    ),
                    const SizedBox(height: 6),
                    const Text(
                      'Role Administrator lama menjadi Guru; penerima menjadi Administrator setelah langkah persetujuan. Sesi dan token kedua akun akan dicabut, penugasan akademik tidak berubah.',
                    ),
                    CheckboxListTile(
                      contentPadding: EdgeInsets.zero,
                      value: _transferConfirmed,
                      onChanged: _busy
                          ? null
                          : (value) => setState(
                              () => _transferConfirmed = value ?? false,
                            ),
                      title: const Text(
                        'Saya telah meninjau dampak dan ingin mengirim permintaan.',
                      ),
                    ),
                    Align(
                      alignment: Alignment.centerLeft,
                      child: FilledButton(
                        onPressed: _busy || !_transferConfirmed
                            ? null
                            : () => _performTransferAction(
                                action: 'request',
                                recipientId: selectedId,
                                preview: preview,
                              ),
                        child: const Text('Kirim permintaan penerimaan'),
                      ),
                    ),
                  ],
                ],
              ],
            ),
          ),
        ),
        if (schemaAvailable) ...[
          const SizedBox(height: 12),
          Text(
            'Riwayat permintaan',
            style: Theme.of(context).textTheme.titleLarge,
          ),
          if (requests.isEmpty)
            const _InfoPanel('Belum ada permintaan pengalihan.'),
          ...requests.map(
            (item) => Card(
              child: ListTile(
                title: Text(item['recipient']?['name']?.toString() ?? 'Guru'),
                subtitle: Text(
                  '${item['status'] ?? 'status tidak tersedia'} · Berlaku sampai ${item['expires_at'] ?? '-'}\n${item['reason'] ?? ''}',
                ),
                isThreeLine: true,
                trailing: item['status'] == 'accepted'
                    ? IconButton(
                        tooltip: 'Konfirmasi pengalihan akhir',
                        onPressed: _busy
                            ? null
                            : () => _performTransferAction(
                                action: 'execute',
                                transfer: item,
                              ),
                        icon: const AppIcon(name: AppIconName.check),
                      )
                    : item['status'] == 'pending'
                    ? IconButton(
                        tooltip: 'Batalkan permintaan',
                        onPressed: _busy
                            ? null
                            : () => _performTransferAction(
                                action: 'cancel',
                                transfer: item,
                              ),
                        icon: const AppIcon(name: AppIconName.close),
                      )
                    : null,
              ),
            ),
          ),
        ],
      ],
    );
  }

  Future<void> _previewAdministratorTransfer(int? recipientId) async {
    if (recipientId == null) return;
    setState(() => _busy = true);
    try {
      final data = await _api.request(
        'POST',
        'administrator-transfers/preview',
        body: {
          'recipient_user_id': recipientId,
          'reason': _transferReason.text.trim(),
        },
      );
      setState(() {
        _transferPreview = data;
        _transferConfirmed = false;
      });
    } on AdminSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showMessage(error.toString(), error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _performTransferAction({
    required String action,
    int? recipientId,
    Map<String, dynamic>? preview,
    Map<String, dynamic>? transfer,
  }) async {
    final transferId = '${transfer?['id'] ?? recipientId ?? ''}';
    final previewHash =
        '${transfer?['preview_hash'] ?? preview?['preview_hash'] ?? ''}';
    if (transferId.isEmpty || previewHash.length != 64) return;
    setState(() => _busy = true);
    try {
      final grant = await _requestStepUpGrant(
        action: 'admin.transfer.$action',
        targetType: 'administrator_transfer',
        targetId: transferId,
        reasonCode: 'ADMINISTRATOR_TRANSFER',
        title: action == 'execute'
            ? 'Konfirmasi pengalihan akhir'
            : 'Verifikasi pengalihan administrator',
        parameters: {'preview_hash': previewHash},
      );
      if (grant == null) return;
      if (action == 'request') {
        await _api.request(
          'POST',
          'administrator-transfers',
          body: {
            'recipient_user_id': recipientId,
            'reason': _transferReason.text.trim(),
            'preview_hash': previewHash,
            'step_up_grant': grant,
            'confirmed': true,
          },
        );
        _transferPreview = null;
        _transferReason.clear();
        _transferConfirmed = false;
        _showMessage(
          'Permintaan penerimaan dikirim. Belum ada perubahan role.',
        );
      } else {
        await _api.request(
          'POST',
          'administrator-transfers/$transferId/$action',
          body: {'step_up_grant': grant, 'confirmed': true},
        );
        _showMessage(
          action == 'execute'
              ? 'Pengalihan selesai. Sesi administrator dicabut.'
              : 'Permintaan pengalihan dibatalkan.',
        );
      }
      await _refresh();
    } on AdminSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showMessage(error.toString(), error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Widget _systemConfiguration(Map<String, dynamic> data) {
    final schools = _dataRows(data['schools']);
    if (schools.isEmpty) {
      return const _InfoPanel('Belum ada sekolah yang dapat dikonfigurasi.');
    }
    final selectedId =
        schools.any((row) => '${row['id']}' == '$_configurationSchoolId')
        ? _configurationSchoolId
        : int.tryParse('${schools.first['id']}');
    final school = schools.firstWhere(
      (row) => int.tryParse('${row['id']}') == selectedId,
    );
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Identitas sekolah',
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                const SizedBox(height: 8),
                const Text(
                  'Hanya nama dan informasi kontak yang didukung. Kode dan status akses tidak dapat diubah.',
                ),
                const SizedBox(height: 12),
                DropdownButtonFormField<int>(
                  initialValue: selectedId,
                  decoration: const InputDecoration(labelText: 'Sekolah'),
                  items: schools
                      .map(
                        (row) => DropdownMenuItem(
                          value: int.tryParse('${row['id']}'),
                          child: Text(
                            '${row['name']} (${row['code']})',
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                      )
                      .toList(),
                  onChanged: (value) =>
                      setState(() => _configurationSchoolId = value),
                ),
                const SizedBox(height: 12),
                Form(
                  key: _configurationFormKey,
                  child: Column(
                    children: [
                      TextFormField(
                        initialValue: '${school['name'] ?? ''}',
                        decoration: const InputDecoration(
                          labelText: 'Nama tampilan',
                        ),
                        maxLength: 255,
                        validator: (value) =>
                            value == null || value.trim().isEmpty
                            ? 'Nama wajib diisi.'
                            : null,
                        onSaved: (value) =>
                            _configValues['name'] = value!.trim(),
                      ),
                      TextFormField(
                        initialValue: '${school['email'] ?? ''}',
                        decoration: const InputDecoration(
                          labelText: 'Email kontak',
                        ),
                        keyboardType: TextInputType.emailAddress,
                        onSaved: (value) => _configValues['email'] =
                            value?.trim().isEmpty == true
                            ? null
                            : value?.trim(),
                      ),
                      TextFormField(
                        initialValue: '${school['phone'] ?? ''}',
                        decoration: const InputDecoration(labelText: 'Telepon'),
                        onSaved: (value) => _configValues['phone'] =
                            value?.trim().isEmpty == true
                            ? null
                            : value?.trim(),
                      ),
                      TextFormField(
                        initialValue: '${school['address'] ?? ''}',
                        decoration: const InputDecoration(labelText: 'Alamat'),
                        maxLines: 3,
                        maxLength: 1000,
                        onSaved: (value) => _configValues['address'] =
                            value?.trim().isEmpty == true
                            ? null
                            : value?.trim(),
                      ),
                      const SizedBox(height: 8),
                      DropdownButtonFormField<String>(
                        initialValue: 'SCHOOL_IDENTITY_UPDATE',
                        decoration: const InputDecoration(
                          labelText: 'Kode alasan audit',
                        ),
                        items: const [
                          DropdownMenuItem(
                            value: 'SCHOOL_IDENTITY_UPDATE',
                            child: Text('Pembaruan identitas sekolah'),
                          ),
                          DropdownMenuItem(
                            value: 'SCHOOL_CONTACT_UPDATE',
                            child: Text('Pembaruan kontak'),
                          ),
                        ],
                        onChanged: (value) => _configReasonCode =
                            value ?? 'SCHOOL_IDENTITY_UPDATE',
                      ),
                      CheckboxListTile(
                        value: _configConfirmed,
                        onChanged: (value) =>
                            setState(() => _configConfirmed = value ?? false),
                        title: const Text(
                          'Saya memastikan perubahan sesuai untuk sekolah ini.',
                        ),
                        controlAffinity: ListTileControlAffinity.leading,
                        contentPadding: EdgeInsets.zero,
                      ),
                      Align(
                        alignment: Alignment.centerLeft,
                        child: FilledButton.icon(
                          onPressed: _busy
                              ? null
                              : () => _saveSchoolConfiguration(
                                  selectedId,
                                  _configurationFormKey,
                                ),
                          icon: const AppIcon(name: AppIconName.check),
                          label: const Text('Simpan dengan verifikasi ulang'),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }

  final Map<String, Object?> _configValues = {};
  String _configReasonCode = 'SCHOOL_IDENTITY_UPDATE';
  bool _configConfirmed = false;

  Future<void> _saveSchoolConfiguration(
    int? schoolId,
    GlobalKey<FormState> formKey,
  ) async {
    if (schoolId == null || !_configConfirmed) {
      _showMessage(
        'Pilih sekolah dan konfirmasi perubahan terlebih dahulu.',
        error: true,
      );
      return;
    }
    final form = formKey.currentState;
    if (form == null || !form.validate()) return;
    form.save();
    final parameters = {
      'confirmed': true,
      'reason_code': _configReasonCode,
      'values': Map<String, Object?>.from(_configValues),
    };
    setState(() => _busy = true);
    try {
      final grant = await _requestStepUpGrant(
        action: 'admin.system_config.school.update',
        targetType: 'school',
        targetId: '$schoolId',
        reasonCode: _configReasonCode,
        parameters: parameters,
      );
      if (grant == null) return;
      await _api.request(
        'PATCH',
        'system-config/schools/$schoolId',
        body: {
          ..._configValues,
          'confirmed': true,
          'reason_code': _configReasonCode,
          'step_up_grant': grant,
        },
      );
      _configValues.clear();
      _configConfirmed = false;
      _showMessage('Identitas sekolah diperbarui.');
      await _refresh();
    } on AdminSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showMessage(error.toString(), error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Widget _emergencyContent(Map<String, dynamic> data) {
    final items = _dataRows(data['items']);
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              children: [
                TextField(
                  decoration: const InputDecoration(
                    labelText: 'Cari judul konten',
                  ),
                  onChanged: (value) => _emergencySearch = value,
                ),
                DropdownButtonFormField<String>(
                  initialValue: _emergencyType,
                  decoration: const InputDecoration(labelText: 'Jenis konten'),
                  items: const [
                    DropdownMenuItem(value: '', child: Text('Semua')),
                    DropdownMenuItem(value: 'material', child: Text('Materi')),
                    DropdownMenuItem(
                      value: 'evaluation',
                      child: Text('Evaluasi'),
                    ),
                  ],
                  onChanged: (value) =>
                      setState(() => _emergencyType = value ?? ''),
                ),
                DropdownButtonFormField<String>(
                  initialValue: _emergencyStatus,
                  decoration: const InputDecoration(labelText: 'Status akses'),
                  items: const [
                    DropdownMenuItem(value: 'all', child: Text('Semua')),
                    DropdownMenuItem(
                      value: 'restricted',
                      child: Text('Dibatasi'),
                    ),
                    DropdownMenuItem(
                      value: 'available',
                      child: Text('Tersedia'),
                    ),
                  ],
                  onChanged: (value) =>
                      setState(() => _emergencyStatus = value ?? 'all'),
                ),
                Align(
                  alignment: Alignment.centerLeft,
                  child: FilledButton(
                    onPressed: _refresh,
                    child: const Text('Terapkan filter'),
                  ),
                ),
              ],
            ),
          ),
        ),
        if (items.isEmpty)
          const _InfoPanel('Tidak ada konten yang cocok dengan filter.'),
        ...items.map(
          (item) => Card(
            child: ListTile(
              title: Text(item['title']?.toString() ?? 'Konten'),
              subtitle: Text(
                '${item['type']} · ${item['class'] ?? 'Kelas tidak tersedia'} · ${item['is_restricted'] == true ? 'Dibatasi' : 'Tersedia'}',
              ),
              trailing: const AppIcon(name: AppIconName.arrowRight),
              onTap: () => _openEmergencyContent(item),
            ),
          ),
        ),
      ],
    );
  }

  Future<void> _openEmergencyContent(Map<String, dynamic> item) async {
    final type = item['type']?.toString() ?? '';
    final id = '${item['id']}';
    final reason = TextEditingController();
    try {
      final detail = await _api.request('GET', 'emergency/content/$type/$id');
      final action = detail['is_restricted'] == true ? 'restore' : 'restrict';
      final impact = _map(detail['impact']);
      if (!mounted) return;
      await showDialog<void>(
        context: context,
        builder: (dialogContext) {
          var code = 'SAFETY_REVIEW';
          var confirmed = false;
          return StatefulBuilder(
            builder: (context, update) => AlertDialog(
              title: Text(
                action == 'restrict'
                    ? 'Batasi akses sementara'
                    : 'Pulihkan akses',
              ),
              content: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(detail['title']?.toString() ?? ''),
                    _detail('Siswa terdampak', impact['active_students']),
                    if (type == 'evaluation')
                      _detail(
                        'Attempt berjalan dipertahankan',
                        impact['in_progress_attempts'],
                      ),
                    if (type == 'evaluation')
                      _detail(
                        'Attempt terkumpul dipertahankan',
                        impact['submitted_attempts_preserved'],
                      ),
                    TextField(
                      controller: reason,
                      minLines: 2,
                      maxLines: 4,
                      maxLength: 500,
                      decoration: const InputDecoration(
                        labelText: 'Alasan tindakan (minimal 8 karakter)',
                      ),
                    ),
                    DropdownButtonFormField<String>(
                      initialValue: code,
                      decoration: const InputDecoration(
                        labelText: 'Kode alasan',
                      ),
                      items: const [
                        DropdownMenuItem(
                          value: 'SAFETY_REVIEW',
                          child: Text('Tinjauan keselamatan'),
                        ),
                        DropdownMenuItem(
                          value: 'CONTENT_RISK',
                          child: Text('Risiko konten'),
                        ),
                        DropdownMenuItem(
                          value: 'POLICY_REVIEW',
                          child: Text('Tinjauan kebijakan'),
                        ),
                      ],
                      onChanged: (value) => code = value ?? code,
                    ),
                    CheckboxListTile(
                      value: confirmed,
                      onChanged: (value) =>
                          update(() => confirmed = value ?? false),
                      title: const Text(
                        'Saya memahami konten akademik tidak dihapus atau diubah.',
                      ),
                      controlAffinity: ListTileControlAffinity.leading,
                      contentPadding: EdgeInsets.zero,
                    ),
                  ],
                ),
              ),
              actions: [
                TextButton(
                  onPressed: () => Navigator.pop(dialogContext),
                  child: const Text('Batal'),
                ),
                FilledButton(
                  onPressed: _busy
                      ? null
                      : () async {
                          final text = reason.text.trim();
                          if (text.length < 8 || !confirmed) {
                            _showMessage(
                              'Masukkan alasan dan konfirmasi tindakan.',
                              error: true,
                            );
                            return;
                          }
                          final reasonCode = code;
                          final parameters = {
                            'confirmed': true,
                            'reason_code': reasonCode,
                            'reason': text,
                          };
                          Navigator.pop(dialogContext);
                          await _performEmergencyContentAction(
                            type,
                            id,
                            action,
                            reasonCode,
                            text,
                            parameters,
                          );
                        },
                  child: Text(
                    action == 'restrict' ? 'Batasi akses' : 'Pulihkan akses',
                  ),
                ),
              ],
            ),
          );
        },
      );
      await Future<void>.delayed(const Duration(milliseconds: 250));
    } catch (error) {
      _showMessage(error.toString(), error: true);
    } finally {
      reason.dispose();
    }
  }

  Future<void> _performEmergencyContentAction(
    String type,
    String id,
    String action,
    String reasonCode,
    String reason,
    Map<String, Object?> parameters,
  ) async {
    setState(() => _busy = true);
    try {
      final grant = await _requestStepUpGrant(
        action: 'admin.emergency.content.$action',
        targetType: type,
        targetId: id,
        reasonCode: reasonCode,
        parameters: parameters,
      );
      if (grant == null) return;
      await _api.request(
        'POST',
        'emergency/content/$type/$id/$action',
        body: {
          'step_up_grant': grant,
          'confirmed': true,
          'reason_code': reasonCode,
          'reason': reason,
        },
      );
      _showMessage(
        action == 'restrict'
            ? 'Akses konten dibatasi.'
            : 'Akses konten dipulihkan.',
      );
      await _refresh();
    } on AdminSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showMessage(error.toString(), error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Widget _emergencyNotifications(Map<String, dynamic> data) {
    final rows = _dataRows(data['data']);
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Buat draf notifikasi darurat',
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                const Text(
                  'Pilih sekolah dan cakupan secara eksplisit. Penerbitan tidak mengirim melalui penyedia eksternal.',
                ),
                const SizedBox(height: 12),
                _notificationDraftForm(_dataRows(data['schools'])),
              ],
            ),
          ),
        ),
        if (rows.isEmpty)
          const _InfoPanel('Belum ada draf atau notifikasi darurat.'),
        ...rows.map(
          (row) => Card(
            child: ListTile(
              title: Text(row['title']?.toString() ?? ''),
              subtitle: Text(
                '${row['recipient_type']} · ${row['status']} · ${row['recipients_count'] ?? 0} penerima',
              ),
              onTap: () => _previewEmergencyNotification(row),
              trailing: Wrap(
                spacing: 4,
                children: [
                  if (row['status'] == 'draft')
                    TextButton(
                      onPressed: () => _editEmergencyDraft(row),
                      child: const Text('Ubah draf'),
                    ),
                  if (row['status'] == 'draft')
                    TextButton(
                      onPressed: () =>
                          _runEmergencyNotificationAction(row, 'publish'),
                      child: const Text('Terbitkan'),
                    ),
                  if (row['status'] == 'published')
                    TextButton(
                      onPressed: () =>
                          _runEmergencyNotificationAction(row, 'cancel'),
                      child: const Text('Batalkan'),
                    ),
                ],
              ),
            ),
          ),
        ),
      ],
    );
  }

  Widget _notificationDraftForm(List<Map<String, dynamic>> schools) {
    final formKey = GlobalKey<FormState>();
    if (schools.isNotEmpty &&
        !schools.any(
          (school) => int.tryParse('${school['id']}') == _notificationSchoolId,
        )) {
      _notificationSchoolId = int.tryParse('${schools.first['id']}');
    }
    return Form(
      key: formKey,
      child: Column(
        children: [
          DropdownButtonFormField<int>(
            initialValue: _notificationSchoolId,
            decoration: const InputDecoration(labelText: 'Sekolah'),
            items: schools
                .map(
                  (school) => DropdownMenuItem(
                    value: int.tryParse('${school['id']}'),
                    child: Text(
                      '${school['name']} (${school['code']})',
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                )
                .toList(),
            onChanged: (value) => setState(() => _notificationSchoolId = value),
            validator: (value) => value == null ? 'Pilih sekolah.' : null,
          ),
          DropdownButtonFormField<String>(
            initialValue: _notificationScope,
            decoration: const InputDecoration(labelText: 'Cakupan'),
            items: const [
              DropdownMenuItem(
                value: 'all_school',
                child: Text('Semua Guru dan Siswa'),
              ),
              DropdownMenuItem(value: 'teachers', child: Text('Guru')),
              DropdownMenuItem(value: 'students', child: Text('Siswa')),
              DropdownMenuItem(value: 'classes', child: Text('Kelas tertentu')),
            ],
            onChanged: (value) =>
                setState(() => _notificationScope = value ?? 'all_school'),
          ),
          if (_notificationScope == 'classes')
            TextFormField(
              controller: _notificationClassIds,
              decoration: const InputDecoration(
                labelText: 'ID kelas, pisahkan koma',
              ),
              validator: (v) =>
                  _notificationScope == 'classes' && (v?.trim().isEmpty ?? true)
                  ? 'Masukkan kelas dari sekolah terpilih.'
                  : null,
            ),
          TextFormField(
            controller: _notificationTitle,
            maxLength: 160,
            decoration: const InputDecoration(labelText: 'Judul notifikasi'),
            validator: (v) =>
                v == null || v.trim().isEmpty ? 'Judul wajib diisi.' : null,
          ),
          TextFormField(
            controller: _notificationBody,
            maxLines: 4,
            maxLength: 4000,
            decoration: const InputDecoration(labelText: 'Isi notifikasi'),
            validator: (v) =>
                v == null || v.trim().isEmpty ? 'Isi wajib diisi.' : null,
          ),
          TextFormField(
            controller: _notificationReason,
            minLines: 2,
            maxLines: 3,
            maxLength: 500,
            decoration: const InputDecoration(
              labelText: 'Alasan pembuatan draf',
            ),
            validator: (v) => (v?.trim().length ?? 0) < 8
                ? 'Alasan minimal 8 karakter.'
                : null,
          ),
          Align(
            alignment: Alignment.centerLeft,
            child: FilledButton(
              onPressed: _busy
                  ? null
                  : () async {
                      if (!(formKey.currentState?.validate() ?? false)) return;
                      final classIds = _notificationScope == 'classes'
                          ? _notificationClassIds.text
                                .split(',')
                                .map((v) => int.tryParse(v.trim()))
                                .whereType<int>()
                                .toList()
                          : <int>[];
                      setState(() => _busy = true);
                      try {
                        final payload = {
                          'school_id': _notificationSchoolId,
                          'recipient_type': _notificationScope,
                          'recipient_ids': classIds,
                          'title': _notificationTitle.text.trim(),
                          'body': _notificationBody.text.trim(),
                          'reason': _notificationReason.text.trim(),
                        };
                        await _api.request(
                          _editingNotificationId == null ? 'POST' : 'PATCH',
                          _editingNotificationId == null
                              ? 'emergency/notifications'
                              : 'emergency/notifications/$_editingNotificationId',
                          body: payload,
                        );
                        _editingNotificationId = null;
                        _notificationTitle.clear();
                        _notificationBody.clear();
                        _notificationReason.clear();
                        _notificationClassIds.clear();
                        _showMessage(
                          'Draf tersimpan. Pratinjau cakupan sebelum publikasi.',
                        );
                        await _refresh();
                      } on AdminSessionExpired {
                        widget.onSessionInvalid();
                      } catch (error) {
                        _showMessage(error.toString(), error: true);
                      } finally {
                        if (mounted) setState(() => _busy = false);
                      }
                    },
              child: const Text('Simpan draf'),
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _previewEmergencyNotification(Map<String, dynamic> row) async {
    try {
      final detail = await _api.request(
        'GET',
        'emergency/notifications/${row['id']}',
      );
      final result = await _api.request(
        'GET',
        'emergency/notifications/${row['id']}/preview',
      );
      if (!mounted) return;
      await showDialog<void>(
        context: context,
        builder: (context) => AlertDialog(
          title: Text(detail['title']?.toString() ?? 'Pratinjau'),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(detail['body']?.toString() ?? ''),
                const SizedBox(height: 12),
                Text(
                  'Sekolah ID ${detail['school_id']}; cakupan ${result['scope']}; ${result['recipient_count']} penerima aktif.',
                ),
                const SizedBox(height: 8),
                Text('Status: ${detail['status']}'),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text('Tutup'),
            ),
          ],
        ),
      );
    } catch (error) {
      _showMessage(error.toString(), error: true);
    }
  }

  Future<void> _editEmergencyDraft(Map<String, dynamic> row) async {
    try {
      final detail = await _api.request(
        'GET',
        'emergency/notifications/${row['id']}',
      );
      _editingNotificationId = int.tryParse('${detail['id']}');
      _notificationSchoolId = int.tryParse('${detail['school_id']}');
      _notificationScope = detail['recipient_type']?.toString() ?? 'all_school';
      _notificationTitle.text = detail['title']?.toString() ?? '';
      _notificationBody.text = detail['body']?.toString() ?? '';
      _notificationReason.text = detail['reason']?.toString() ?? '';
      _notificationClassIds.text = _dataRows(detail['recipient_ids']).isNotEmpty
          ? _dataRows(detail['recipient_ids'])
                .map((item) => item['id'])
                .join(',')
          : (detail['recipient_ids'] is List
                ? (detail['recipient_ids'] as List).join(',')
                : '');
      if (!mounted) return;
      setState(() {});
      _showMessage(
        'Draf dimuat ke formulir. Periksa kembali sekolah dan penerima sebelum menyimpan.',
      );
    } catch (error) {
      _showMessage(error.toString(), error: true);
    }
  }

  Future<void> _runEmergencyNotificationAction(
    Map<String, dynamic> row,
    String action,
  ) async {
    Map<String, dynamic>? preview;
    if (action == 'publish') {
      try {
        preview = await _api.request(
          'GET',
          'emergency/notifications/${row['id']}/preview',
        );
      } on AdminSessionExpired {
        widget.onSessionInvalid();
        return;
      } catch (error) {
        _showMessage(error.toString(), error: true);
        return;
      }
    }
    if (!mounted) return;
    final reason = TextEditingController();
    final code = TextEditingController(text: 'EMERGENCY_RESPONSE');
    var confirmed = false;
    final accepted = await showDialog<bool>(
      context: context,
      builder: (context) => StatefulBuilder(
        builder: (context, update) => AlertDialog(
          title: Text(
            action == 'publish'
                ? 'Terbitkan notifikasi'
                : 'Batalkan notifikasi',
          ),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                if (preview != null)
                  Text(
                    'Pratinjau cakupan: ${preview['recipient_count']} penerima aktif.',
                  ),
                TextField(
                  controller: reason,
                  minLines: 2,
                  maxLines: 4,
                  decoration: const InputDecoration(
                    labelText: 'Alasan (minimal 8 karakter)',
                  ),
                ),
                TextField(
                  controller: code,
                  decoration: const InputDecoration(labelText: 'Kode alasan'),
                ),
                CheckboxListTile(
                  value: confirmed,
                  onChanged: (v) => update(() => confirmed = v ?? false),
                  title: const Text('Saya sudah memeriksa isi dan cakupan.'),
                  controlAffinity: ListTileControlAffinity.leading,
                ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context, false),
              child: const Text('Batal'),
            ),
            FilledButton(
              onPressed: confirmed && reason.text.trim().length >= 8
                  ? () => Navigator.pop(context, true)
                  : null,
              child: Text(
                action == 'publish' ? 'Lanjut verifikasi' : 'Lanjut verifikasi',
              ),
            ),
          ],
        ),
      ),
    );
    await Future<void>.delayed(const Duration(milliseconds: 250));
    if (accepted != true) {
      reason.dispose();
      code.dispose();
      return;
    }
    final id = '${row['id']}';
    final reasonText = reason.text.trim();
    final reasonCode = code.text.trim();
    reason.dispose();
    code.dispose();
    final parameters = {
      'confirmed': true,
      'reason_code': reasonCode,
      'reason': reasonText,
      if (action == 'publish')
        'configuration_hash': preview?['configuration_hash'],
    };
    setState(() => _busy = true);
    try {
      final grant = await _requestStepUpGrant(
        action: 'admin.emergency.notification.$action',
        targetType: 'emergency_notification',
        targetId: id,
        reasonCode: reasonCode,
        parameters: parameters,
      );
      if (grant == null) return;
      await _api.request(
        'POST',
        'emergency/notifications/$id/$action',
        body: {
          'step_up_grant': grant,
          'confirmed': true,
          'reason_code': reasonCode,
          'reason': reasonText,
          if (action == 'publish')
            'configuration_hash': preview?['configuration_hash'],
        },
      );
      _showMessage(
        action == 'publish'
            ? 'Notifikasi diterbitkan.'
            : 'Notifikasi dibatalkan.',
      );
      await _refresh();
    } on AdminSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showMessage(error.toString(), error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Widget _dashboard(Map<String, dynamic> data) {
    final schools = _map(data['schools']);
    final users = _map(data['users']);
    final students = _map(data['students']);
    final teachers = _map(data['teachers']);
    final classes = _map(data['classes']);
    final subjects = _map(data['subjects']);
    final years = _map(data['academic_years']);
    final placements = _map(data['student_placements']);
    final assignments = _map(data['teacher_assignments']);
    final metrics = <(String, Object?, String)>[
      ('Siswa aktif', students['active'], '${students['total'] ?? 0} akun'),
      ('Guru aktif', teachers['active'], '${teachers['total'] ?? 0} akun'),
      ('Kelas aktif', classes['active'], '${classes['total'] ?? 0} kelas'),
      ('Mata pelajaran', subjects['total'], 'data terdaftar'),
      (
        'Siswa ditempatkan',
        placements['placed'],
        '${placements['unassigned'] ?? '—'} belum ditempatkan',
      ),
      (
        'Guru bertugas',
        assignments['assigned'],
        '${assignments['unassigned'] ?? '—'} tanpa penugasan',
      ),
      ('Sekolah aktif', schools['active'], '${schools['total'] ?? 0} sekolah'),
      ('Pengguna aktif', users['active'], '${users['total'] ?? 0} akun'),
    ];
    return RefreshIndicator(
      onRefresh: _refresh,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Text(
            'Ringkasan sekolah',
            style: Theme.of(context).textTheme.headlineMedium,
          ),
          const SizedBox(height: 4),
          Text('Data aktual dari layanan administrator.'),
          const SizedBox(height: 18),
          LayoutBuilder(
            builder: (context, constraints) {
              final columns = constraints.maxWidth > 620 ? 3 : 2;
              return GridView.count(
                crossAxisCount: columns,
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                mainAxisSpacing: 10,
                crossAxisSpacing: 10,
                childAspectRatio: constraints.maxWidth > 620 ? 1.7 : 1.3,
                children: metrics
                    .map(
                      (metric) => _MetricTile(
                        label: metric.$1,
                        value: metric.$2?.toString() ?? '—',
                        note: metric.$3,
                      ),
                    )
                    .toList(),
              );
            },
          ),
          const SizedBox(height: 20),
          Text(
            'Tahun ajaran berjalan',
            style: Theme.of(context).textTheme.titleLarge,
          ),
          const SizedBox(height: 8),
          if (_dataRows(years['current_by_school']).isEmpty)
            const _InfoPanel('Belum ada tahun ajaran yang berjalan.')
          else
            ..._dataRows(years['current_by_school']).map((year) {
              final school = _map(year['school']);
              return Card(
                child: ListTile(
                  leading: const AppIcon(name: AppIconName.calendar),
                  title: Text(year['name']?.toString() ?? 'Tahun ajaran'),
                  subtitle: Text(school['name']?.toString() ?? 'Sekolah'),
                  trailing: const Text('Berjalan'),
                ),
              );
            }),
          const SizedBox(height: 16),
          Text('Kelola data', style: Theme.of(context).textTheme.titleLarge),
          const SizedBox(height: 8),
          ...[
            'students',
            'teachers',
            'academic-years',
            'classes',
            'subjects',
            'placements',
            'assignments',
            'monitoring-students',
            'monitoring-teachers',
          ].map((key) {
            final section = _sections[key]!;
            return Card(
              child: ListTile(
                leading: AppIcon(name: section.$2),
                title: Text(section.$1),
                trailing: const AppIcon(name: AppIconName.arrowRight),
                onTap: () => _select(key),
              ),
            );
          }),
        ],
      ),
    );
  }

  Widget _listing(Map<String, dynamic> response) {
    final raw = response['data'] ?? response['items'];
    final rows = adminRows(raw);
    if (response.containsKey('current_page')) {
      _lastPage = int.tryParse('${response['last_page'] ?? 1}') ?? 1;
    }
    final canManage = ![
      'monitoring-students',
      'monitoring-teachers',
      'placements',
      'assignments',
    ].contains(_section);
    final title = _sections[_section]!.$1;
    final searchSupported = !['academic-years'].contains(_section);
    return RefreshIndicator(
      onRefresh: _refresh,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Text(title, style: Theme.of(context).textTheme.headlineMedium),
          const SizedBox(height: 12),
          if (searchSupported)
            TextField(
              key: ValueKey('search-$_section'),
              textInputAction: TextInputAction.search,
              onSubmitted: _searchFor,
              decoration: InputDecoration(
                labelText: _section == 'placements'
                    ? 'Cari siswa'
                    : _section == 'assignments'
                    ? 'Cari guru'
                    : 'Cari $title',
                prefixIcon: const AppIcon(name: AppIconName.user),
                suffixIcon: IconButton(
                  tooltip: 'Terapkan pencarian',
                  onPressed: () => _searchFor(''),
                  icon: const AppIcon(name: AppIconName.refresh),
                ),
              ),
            ),
          if (['students', 'teachers', 'subjects'].contains(_section)) ...[
            const SizedBox(height: 8),
            DropdownButtonFormField<String>(
              initialValue: _activeFilter,
              decoration: const InputDecoration(labelText: 'Status akun'),
              items: const [
                DropdownMenuItem(value: '', child: Text('Semua status')),
                DropdownMenuItem(value: '1', child: Text('Aktif')),
                DropdownMenuItem(value: '0', child: Text('Nonaktif')),
              ],
              onChanged: (value) => setState(() {
                _activeFilter = value ?? '';
                _page = 1;
                _future = _load();
              }),
            ),
          ],
          if (_section == 'placements') ...[
            const SizedBox(height: 8),
            DropdownButtonFormField<String>(
              initialValue: _placementFilter,
              decoration: const InputDecoration(labelText: 'Status penempatan'),
              items: const [
                DropdownMenuItem(value: '', child: Text('Semua siswa')),
                DropdownMenuItem(
                  value: 'assigned',
                  child: Text('Sudah ditempatkan'),
                ),
                DropdownMenuItem(
                  value: 'unassigned',
                  child: Text('Belum ditempatkan'),
                ),
              ],
              onChanged: (value) => setState(() {
                _placementFilter = value ?? '';
                _page = 1;
                _future = _load();
              }),
            ),
            Padding(
              padding: const EdgeInsets.only(top: 8),
              child: OutlinedButton.icon(
                onPressed: _busy ? null : _choosePlacementFilters,
                icon: const AppIcon(name: AppIconName.settings),
                label: const Text('Filter kelas dan tahun ajaran'),
              ),
            ),
          ],
          if (_section == 'assignments')
            Padding(
              padding: const EdgeInsets.only(top: 8),
              child: OutlinedButton.icon(
                onPressed: _busy ? null : _chooseAssignmentFilters,
                icon: const AppIcon(name: AppIconName.settings),
                label: const Text(
                  'Filter kelas, mata pelajaran, dan tahun ajaran',
                ),
              ),
            ),
          if (canManage && _section != 'academic-years')
            Align(
              alignment: Alignment.centerLeft,
              child: Padding(
                padding: const EdgeInsets.only(top: 12),
                child: FilledButton.icon(
                  onPressed: _busy ? null : () => _editRecord(),
                  icon: const AppIcon(name: AppIconName.check),
                  label: Text('Tambah ${_singular(_section)}'),
                ),
              ),
            ),
          if (canManage && _section == 'academic-years')
            Align(
              alignment: Alignment.centerLeft,
              child: Padding(
                padding: const EdgeInsets.only(top: 12),
                child: FilledButton.icon(
                  onPressed: _busy ? null : () => _editRecord(),
                  icon: const AppIcon(name: AppIconName.check),
                  label: const Text('Tambah tahun ajaran'),
                ),
              ),
            ),
          const SizedBox(height: 12),
          if (rows.isEmpty)
            _InfoPanel('Belum ada ${title.toLowerCase()} untuk filter ini.')
          else
            ...rows.map((item) => _recordCard(item, canManage)),
          if (_lastPage > 1)
            Padding(
              padding: const EdgeInsets.only(top: 12, bottom: 32),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  IconButton(
                    tooltip: 'Halaman sebelumnya',
                    onPressed: _page > 1 ? () => _changePage(_page - 1) : null,
                    icon: const AppIcon(name: AppIconName.arrowLeft),
                  ),
                  Text('Halaman $_page dari $_lastPage'),
                  IconButton(
                    tooltip: 'Halaman berikutnya',
                    onPressed: _page < _lastPage
                        ? () => _changePage(_page + 1)
                        : null,
                    icon: const AppIcon(name: AppIconName.arrowRight),
                  ),
                ],
              ),
            ),
        ],
      ),
    );
  }

  Future<void> _changePage(int page) async {
    setState(() {
      _page = page;
      _future = _load();
    });
  }

  Widget _recordCard(Map<String, dynamic> item, bool canManage) {
    final isStudentView =
        _section == 'students' ||
        _section == 'monitoring-students' ||
        _section == 'placements';
    final isTeacherView =
        _section == 'teachers' ||
        _section == 'monitoring-teachers' ||
        _section == 'assignments';
    final isClass = _section == 'classes';
    final isYear = _section == 'academic-years';
    final active = item['is_active'] == true || item['is_active'] == 1;
    final id = item['id'];
    final detailPath = _section == 'monitoring-students'
        ? 'students/$id/monitoring'
        : _section == 'monitoring-teachers'
        ? 'teachers/$id/monitoring'
        : isStudentView
        ? 'students/$id'
        : isTeacherView
        ? 'teachers/$id'
        : isClass
        ? 'classes/$id'
        : isYear
        ? 'academic-years/$id'
        : 'subjects';
    final school = _map(item['school']);
    final subtitle = isClass
        ? '${item['grade_level'] ?? ''} · ${item['academic_year'] ?? ''}'
        : isYear
        ? '${item['start_date'] ?? 'Tanggal mulai belum diisi'} – ${item['end_date'] ?? 'Tanggal selesai belum diisi'}'
        : item['email']?.toString() ??
              school['name']?.toString() ??
              item['code']?.toString() ??
              '';
    return Card(
      child: ListTile(
        minVerticalPadding: 10,
        title: Text(
          item['name']?.toString() ?? item['title']?.toString() ?? 'Tanpa nama',
        ),
        subtitle: Text(
          subtitle.isEmpty ? 'Informasi belum tersedia' : subtitle,
        ),
        trailing: Wrap(
          spacing: 2,
          children: [
            if (isClass)
              IconButton(
                tooltip: _section == 'classes'
                    ? 'Kelola isi kelas'
                    : _section == 'placements'
                    ? 'Lihat penempatan'
                    : 'Lihat penugasan',
                onPressed: () => _openClass(id, item),
                icon: const AppIcon(name: AppIconName.assignments),
              ),
            if (_section == 'placements')
              IconButton(
                tooltip: 'Kelola penempatan siswa',
                onPressed: () => _managePlacement(item),
                icon: const AppIcon(name: AppIconName.classGroup),
              ),
            if (_section == 'assignments')
              IconButton(
                tooltip: 'Kelola penugasan guru',
                onPressed: () => _manageTeacherAssignment(item),
                icon: const AppIcon(name: AppIconName.assignments),
              ),
            if (canManage &&
                [
                  'students',
                  'teachers',
                  'classes',
                  'subjects',
                  'academic-years',
                ].contains(_section))
              IconButton(
                tooltip: 'Ubah ${_singular(_section)}',
                onPressed: () => _editRecord(item),
                icon: const AppIcon(name: AppIconName.settings),
              ),
            if (canManage && ['students', 'teachers'].contains(_section))
              IconButton(
                tooltip: 'Lihat dan cabut sesi akses',
                onPressed: () => _openUserSessions(item),
                icon: const AppIcon(name: AppIconName.lock),
              ),
            if (canManage &&
                [
                  'students',
                  'teachers',
                  'classes',
                  'subjects',
                  'academic-years',
                ].contains(_section))
              IconButton(
                tooltip: active
                    ? 'Nonaktifkan ${_singular(_section)}'
                    : 'Aktifkan ${_singular(_section)}',
                onPressed: _busy || (_section == 'classes' && !active)
                    ? null
                    : () => _toggle(item, active),
                icon: AppIcon(
                  name: active ? AppIconName.close : AppIconName.check,
                ),
              ),
            if (canManage && isYear && item['is_current'] != true)
              TextButton(
                onPressed: _busy || !active
                    ? null
                    : () => _switchAcademicYear(item),
                child: const Text('Jadikan berjalan'),
              ),
            IconButton(
              tooltip: 'Lihat detail',
              onPressed: () => _openDetail(detailPath, item),
              icon: const AppIcon(name: AppIconName.info),
            ),
          ],
        ),
        onTap: () => _openDetail(detailPath, item),
      ),
    );
  }

  Future<void> _openUserSessions(Map<String, dynamic> user) async {
    try {
      final id = '${user['id']}';
      final results = await Future.wait([
        _api.request('GET', 'users/$id/sessions'),
        _api.request('GET', 'users/$id/access-history'),
      ]);
      final response = results[0];
      final history = _dataRows(results[1]['data']);
      final sessions = _dataRows(response['sessions']);
      final tokens = _dataRows(response['tokens']);
      if (!mounted) return;
      await showModalBottomSheet<void>(
        context: context,
        isScrollControlled: true,
        showDragHandle: true,
        builder: (sheetContext) => SafeArea(
          child: ListView(
            shrinkWrap: true,
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
            children: [
              Padding(
                padding: const EdgeInsets.all(8),
                child: Text(
                  'Sesi akses · ${user['name'] ?? 'Akun'}',
                  style: Theme.of(context).textTheme.titleLarge,
                ),
              ),
              const ListTile(title: Text('Sesi Website')),
              if (sessions.isEmpty)
                const ListTile(title: Text('Tidak ada sesi Website.')),
              ...sessions.map(
                (session) => ListTile(
                  title: const Text('Sesi Website'),
                  subtitle: Text(
                    'Aktivitas terakhir ${session['last_activity'] ?? '-'}',
                  ),
                  trailing: IconButton(
                    tooltip: 'Cabut sesi Website',
                    onPressed: () async {
                      Navigator.pop(sheetContext);
                      await _revokeAdminCredential(
                        'user_web_session',
                        '${session['reference']}',
                        others: false,
                        userId: id,
                      );
                    },
                    icon: const AppIcon(name: AppIconName.lock),
                  ),
                ),
              ),
              const ListTile(title: Text('Token API')),
              if (tokens.isEmpty)
                const ListTile(title: Text('Tidak ada token API.')),
              ...tokens.map(
                (token) => ListTile(
                  title: Text(token['label']?.toString() ?? 'Token API'),
                  subtitle: Text('Dibuat ${token['created_at'] ?? '-'}'),
                  trailing: IconButton(
                    tooltip: 'Cabut token API',
                    onPressed: () async {
                      Navigator.pop(sheetContext);
                      await _revokeAdminCredential(
                        'user_api_token',
                        '${token['id']}',
                        others: false,
                        userId: id,
                      );
                    },
                    icon: const AppIcon(name: AppIconName.lock),
                  ),
                ),
              ),
              const ListTile(title: Text('Riwayat perubahan akses')),
              if (history.isEmpty)
                const ListTile(
                  title: Text('Belum ada perubahan akses tercatat.'),
                ),
              ...history.map(
                (event) => ListTile(
                  title: Text(event['action']?.toString() ?? 'Perubahan akses'),
                  subtitle: Text(
                    '${event['outcome'] ?? '-'} · ${event['reason'] ?? _map(event['metadata'])['reason_code'] ?? 'Tanpa alasan tercatat'} · ${event['created_at'] ?? '-'}',
                  ),
                ),
              ),
            ],
          ),
        ),
      );
    } on AdminSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showMessage(error.toString(), error: true);
    }
  }

  Future<void> _openDetail(String path, Map<String, dynamic> item) async {
    try {
      Map<String, dynamic> detail;
      if (path == 'subjects') {
        detail = item;
      } else {
        detail = await _api.request('GET', path);
      }
      if (!mounted) return;
      final monitoredUser = _map(detail['user']);
      final profile = monitoredUser.isEmpty ? detail : monitoredUser;
      final memberships = _dataRows(
        detail['classes'] ??
            detail['student_classes'] ??
            detail['teaching_classes'],
      );
      await showModalBottomSheet<void>(
        context: context,
        isScrollControlled: true,
        showDragHandle: true,
        builder: (context) => SafeArea(
          child: SingleChildScrollView(
            padding: const EdgeInsets.fromLTRB(20, 4, 20, 28),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  detail['name']?.toString() ?? 'Detail',
                  style: Theme.of(context).textTheme.headlineSmall,
                ),
                const SizedBox(height: 12),
                _detailRow('Email', profile['email']),
                _detailRow('Sekolah', _map(profile['school'])['name']),
                _detailRow(
                  'Status',
                  profile['is_active'] == false ? 'Nonaktif' : 'Aktif',
                ),
                if (detail['learning'] is Map) ...[
                  const SizedBox(height: 16),
                  Text(
                    'Progres belajar',
                    style: Theme.of(context).textTheme.titleMedium,
                  ),
                  _detailRow(
                    'Materi selesai',
                    '${detail['learning']['materials_completed'] ?? 0} dari ${detail['learning']['materials_total'] ?? 0}',
                  ),
                  _detailRow(
                    'Akses terakhir',
                    '${detail['learning']['last_accessed_at'] ?? 'Belum ada akses'}',
                  ),
                  ..._dataRows(detail['learning']['recent_materials']).map(
                    (record) => ListTile(
                      contentPadding: EdgeInsets.zero,
                      title: Text(record['title']?.toString() ?? 'Materi'),
                      subtitle: Text(
                        '${record['completed'] == true ? 'Selesai' : 'Belum selesai'} · ${record['content_type'] ?? ''}',
                      ),
                    ),
                  ),
                ],
                if (detail['evaluations'] is Map) ...[
                  const SizedBox(height: 16),
                  Text(
                    'Evaluasi',
                    style: Theme.of(context).textTheme.titleMedium,
                  ),
                  _detailRow(
                    'Dikerjakan',
                    '${detail['evaluations']['attempted'] ?? 0} dari ${detail['evaluations']['total'] ?? 0}',
                  ),
                  ..._dataRows(detail['evaluations']['records']).map(
                    (record) => ListTile(
                      contentPadding: EdgeInsets.zero,
                      title: Text(record['title']?.toString() ?? 'Evaluasi'),
                      subtitle: Text(
                        '${record['status'] ?? 'Belum dimulai'}${record['score'] != null ? ' · Nilai terbit: ${record['score']}' : ''}',
                      ),
                    ),
                  ),
                ],
                if (detail['materials'] is Map) ...[
                  const SizedBox(height: 16),
                  Text(
                    'Aktivitas Guru',
                    style: Theme.of(context).textTheme.titleMedium,
                  ),
                  _detailRow(
                    'Materi',
                    '${detail['materials']['total'] ?? 0} total · ${detail['materials']['published'] ?? 0} terbit · ${detail['materials']['draft'] ?? 0} draft',
                  ),
                  ..._dataRows(detail['materials']['recent']).map(
                    (record) => ListTile(
                      title: Text(record['title']?.toString() ?? 'Materi'),
                      subtitle: Text('${record['status'] ?? ''}'),
                    ),
                  ),
                  _detailRow(
                    'Evaluasi',
                    '${detail['evaluations']?['total'] ?? 0} total · ${detail['evaluations']?['submitted_attempts'] ?? 0} pengumpulan',
                  ),
                  _detailRow(
                    'Penilaian',
                    '${detail['grading']?['graded_answers'] ?? 0} jawaban dinilai · ${detail['grading']?['pending_short_answers'] ?? 0} menunggu penilaian',
                  ),
                ],
                if (profile['academic_year'] != null)
                  _detailRow('Tahun ajaran', profile['academic_year']),
                if (profile['grade_level'] != null)
                  _detailRow('Tingkat', profile['grade_level']),
                if (memberships.isNotEmpty) ...[
                  const SizedBox(height: 16),
                  Text(
                    'Kelas dan tahun ajaran',
                    style: Theme.of(context).textTheme.titleMedium,
                  ),
                  ...memberships.map(
                    (classroom) => ListTile(
                      contentPadding: EdgeInsets.zero,
                      leading: const AppIcon(name: AppIconName.classGroup),
                      title: Text(classroom['name']?.toString() ?? 'Kelas'),
                      subtitle: Text(
                        classroom['pivot']?['academic_year']?.toString() ??
                            classroom['academic_year']?.toString() ??
                            '',
                      ),
                    ),
                  ),
                ],
                if (['students', 'teachers'].contains(_section))
                  Padding(
                    padding: const EdgeInsets.only(top: 12),
                    child: Text(
                      'Detail hanya menampilkan profil dan penempatan yang disediakan API. Data nilai atau aktivitas privat tidak ditampilkan di sini.',
                      style: Theme.of(context).textTheme.bodySmall,
                    ),
                  ),
              ],
            ),
          ),
        ),
      );
    } on AdminSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showMessage(error.toString(), error: true);
    }
  }

  Future<void> _openClass(Object? id, Map<String, dynamic> item) async {
    if (id == null) return;
    setState(() => _busy = true);
    try {
      final detail = await _api.request('GET', 'classes/$id');
      _openSchoolId = int.tryParse('${detail['school_id'] ?? ''}');
      final results = await Future.wait([
        _api.request('GET', 'classes/$id/students'),
        _api.request('GET', 'classes/$id/teachers'),
        _api.request('GET', 'classes/$id/subjects'),
      ]);
      if (!mounted) return;
      await showModalBottomSheet<void>(
        context: context,
        isScrollControlled: true,
        showDragHandle: true,
        builder: (context) => SafeArea(
          child: SingleChildScrollView(
            padding: const EdgeInsets.fromLTRB(18, 4, 18, 28),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  detail['name']?.toString() ??
                      item['name']?.toString() ??
                      'Kelas',
                  style: Theme.of(context).textTheme.headlineSmall,
                ),
                Text(
                  '${detail['grade_level'] ?? ''} · ${detail['academic_year'] ?? ''}',
                ),
                _assignmentSection(
                  'Siswa ditempatkan',
                  results[0],
                  'students',
                  id,
                ),
                _assignmentSection('Guru pengampu', results[1], 'teachers', id),
                _assignmentSection(
                  'Mata pelajaran',
                  results[2],
                  'subjects',
                  id,
                ),
              ],
            ),
          ),
        ),
      );
    } on AdminSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showMessage(error.toString(), error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Widget _assignmentSection(
    String title,
    Map<String, dynamic> response,
    String kind,
    Object classId,
  ) {
    final rows = _dataRows(response['data'] ?? response['items']);
    return Padding(
      padding: const EdgeInsets.only(top: 20),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            '$title (${rows.length})',
            style: Theme.of(context).textTheme.titleMedium,
          ),
          if (rows.isEmpty) const _InfoPanel('Belum ada data penugasan.'),
          ...rows.map((row) {
            final person = _map(row['user']);
            final subject = _map(row['subject']);
            return ListTile(
              contentPadding: EdgeInsets.zero,
              title: Text(
                person['name']?.toString() ??
                    subject['name']?.toString() ??
                    'Data',
              ),
              subtitle: Text(
                person['email']?.toString() ??
                    subject['code']?.toString() ??
                    '',
              ),
              trailing: kind == 'students'
                  ? null
                  : IconButton(
                      tooltip: kind == 'teachers'
                          ? 'Akhiri penugasan'
                          : 'Lepas mata pelajaran',
                      onPressed: () => _removeClassMapping(classId, row, kind),
                      icon: const AppIcon(name: AppIconName.close),
                    ),
            );
          }),
          Align(
            alignment: Alignment.centerLeft,
            child: OutlinedButton.icon(
              onPressed: _busy
                  ? null
                  : () => _addAssignment(
                      classId,
                      kind,
                      detailSchoolId: _openSchoolId,
                    ),
              icon: const AppIcon(name: AppIconName.check),
              label: Text(
                kind == 'students'
                    ? 'Tempatkan siswa'
                    : kind == 'teachers'
                    ? 'Tugaskan guru'
                    : 'Tambahkan mata pelajaran',
              ),
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _removeClassMapping(
    Object classId,
    Map<String, dynamic> record,
    String kind,
  ) async {
    final isTeacher = kind == 'teachers';
    final related = _map(record[isTeacher ? 'user' : 'subject']);
    final title =
        related['name']?.toString() ?? (isTeacher ? 'guru' : 'mata pelajaran');
    final confirmed = await _confirm(
      isTeacher ? 'Akhiri penugasan?' : 'Lepas mata pelajaran?',
      isTeacher
          ? 'Penugasan $title akan diakhiri dan riwayatnya dipertahankan.'
          : 'Mata pelajaran $title akan dilepas dari kelas. Riwayat materi tetap tersimpan.',
    );
    if (!confirmed) return;
    try {
      await _api.request(
        'DELETE',
        isTeacher
            ? 'classes/$classId/teachers/${related['id']}'
            : 'classes/$classId/subjects/${related['id']}',
      );
      _showMessage('Perubahan penugasan berhasil disimpan.');
      await _refresh();
    } on AdminSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showMessage(error.toString(), error: true);
    }
  }

  int? _openSchoolId;

  Future<void> _addAssignment(
    Object classId,
    String kind, {
    int? detailSchoolId,
  }) async {
    final isStudent = kind == 'students';
    try {
      final endpoint = switch (kind) {
        'students' => 'students',
        'teachers' => 'teachers',
        _ => 'subjects',
      };
      final people = await _api.request(
        'GET',
        endpoint,
        query: {
          'is_active': 1,
          'page': 1,
          ...?(detailSchoolId == null ? null : {'school_id': detailSchoolId}),
        },
      );
      final rows = _dataRows(people['data'] ?? people['items']);
      if (!mounted) return;
      if (rows.isEmpty) {
        _showMessage('Tidak ada akun aktif yang tersedia.');
        return;
      }
      final selected = await showModalBottomSheet<Map<String, dynamic>>(
        context: context,
        showDragHandle: true,
        builder: (context) => SafeArea(
          child: ListView(
            shrinkWrap: true,
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
            children: [
              Padding(
                padding: const EdgeInsets.all(8),
                child: Text(
                  isStudent ? 'Pilih siswa aktif' : 'Pilih guru aktif',
                  style: Theme.of(context).textTheme.titleLarge,
                ),
              ),
              ...rows.map(
                (person) => ListTile(
                  title: Text(person['name']?.toString() ?? 'Akun'),
                  subtitle: Text(person['email']?.toString() ?? ''),
                  onTap: () => Navigator.pop(context, person),
                ),
              ),
            ],
          ),
        ),
      );
      if (selected == null) return;
      final confirmed = await _confirm(
        isStudent ? 'Tempatkan siswa?' : 'Tugaskan guru?',
        'Server akan memeriksa role, sekolah, status aktif, tahun ajaran, dan duplikasi sebelum menyimpan.',
      );
      if (!confirmed) return;
      await _api.request(
        'POST',
        'classes/$classId/$kind',
        body: {
          kind == 'students'
                  ? 'student_id'
                  : kind == 'teachers'
                  ? 'teacher_id'
                  : 'subject_id':
              selected['id'],
        },
      );
      if (!mounted) return;
      _showMessage(
        isStudent ? 'Penempatan tersimpan.' : 'Penugasan tersimpan.',
      );
      await _refresh();
    } on AdminSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showMessage(error.toString(), error: true);
    }
  }

  Future<void> _choosePlacementFilters() async {
    final years = _dataRows(
      (await _api.request('GET', 'academic-years', query: {'page': 1}))['data'],
    );
    final classes = _dataRows(
      (await _api.request('GET', 'classes', query: {'page': 1}))['data'],
    );
    if (!mounted) return;
    final selected = await _filterDialog(
      title: 'Filter penempatan',
      yearOptions: years,
      classOptions: classes,
      selectedYear: _placementYear,
      selectedClass: _placementClass,
      includeSubject: false,
    );
    if (selected == null) return;
    setState(() {
      _placementYear = selected['year'] ?? '';
      _placementClass = selected['class'] ?? '';
      _page = 1;
      _future = _load();
    });
  }

  Future<void> _chooseAssignmentFilters() async {
    final years = _dataRows(
      (await _api.request('GET', 'academic-years', query: {'page': 1}))['data'],
    );
    final classes = _dataRows(
      (await _api.request('GET', 'classes', query: {'page': 1}))['data'],
    );
    final subjects = _dataRows(
      (await _api.request('GET', 'subjects', query: {'page': 1}))['data'],
    );
    if (!mounted) return;
    final selected = await _filterDialog(
      title: 'Filter penugasan',
      yearOptions: years,
      classOptions: classes,
      subjectOptions: subjects,
      selectedYear: _assignmentYear,
      selectedClass: _assignmentClass,
      selectedSubject: _assignmentSubject,
      includeSubject: true,
    );
    if (selected == null) return;
    setState(() {
      _assignmentYear = selected['year'] ?? '';
      _assignmentClass = selected['class'] ?? '';
      _assignmentSubject = selected['subject'] ?? '';
      _page = 1;
      _future = _load();
    });
  }

  Future<Map<String, String>?> _filterDialog({
    required String title,
    required List<Map<String, dynamic>> yearOptions,
    required List<Map<String, dynamic>> classOptions,
    List<Map<String, dynamic>> subjectOptions = const [],
    required String selectedYear,
    required String selectedClass,
    String selectedSubject = '',
    required bool includeSubject,
  }) async {
    var year = selectedYear;
    var classroom = selectedClass;
    var subject = selectedSubject;
    return showDialog<Map<String, String>>(
      context: context,
      builder: (context) => StatefulBuilder(
        builder: (context, setDialogState) => AlertDialog(
          title: Text(title),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                DropdownButtonFormField<String>(
                  initialValue: year,
                  decoration: const InputDecoration(labelText: 'Tahun ajaran'),
                  items: [
                    const DropdownMenuItem(
                      value: '',
                      child: Text('Semua tahun'),
                    ),
                    ...yearOptions.map(
                      (item) => DropdownMenuItem(
                        value: item['name']?.toString() ?? '',
                        child: Text(item['name']?.toString() ?? 'Tahun ajaran'),
                      ),
                    ),
                  ],
                  onChanged: (value) =>
                      setDialogState(() => year = value ?? ''),
                ),
                DropdownButtonFormField<String>(
                  initialValue: classroom,
                  decoration: const InputDecoration(labelText: 'Kelas'),
                  items: [
                    const DropdownMenuItem(
                      value: '',
                      child: Text('Semua kelas'),
                    ),
                    ...classOptions.map(
                      (item) => DropdownMenuItem(
                        value: item['id']?.toString() ?? '',
                        child: Text(item['name']?.toString() ?? 'Kelas'),
                      ),
                    ),
                  ],
                  onChanged: (value) =>
                      setDialogState(() => classroom = value ?? ''),
                ),
                if (includeSubject)
                  DropdownButtonFormField<String>(
                    initialValue: subject,
                    decoration: const InputDecoration(
                      labelText: 'Mata pelajaran',
                    ),
                    items: [
                      const DropdownMenuItem(
                        value: '',
                        child: Text('Semua mata pelajaran'),
                      ),
                      ...subjectOptions.map(
                        (item) => DropdownMenuItem(
                          value: item['id']?.toString() ?? '',
                          child: Text(
                            item['name']?.toString() ?? 'Mata pelajaran',
                          ),
                        ),
                      ),
                    ],
                    onChanged: (value) =>
                        setDialogState(() => subject = value ?? ''),
                  ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text('Batal'),
            ),
            FilledButton(
              onPressed: () => Navigator.pop(context, {
                'year': year,
                'class': classroom,
                'subject': subject,
              }),
              child: const Text('Terapkan'),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _managePlacement(Map<String, dynamic> student) async {
    try {
      final detail = await _api.request('GET', 'students/${student['id']}');
      final schoolId = int.tryParse('${detail['school_id'] ?? ''}');
      final classes = _dataRows(
        (await _api.request(
          'GET',
          'classes',
          query: {
            'page': 1,
            ...?(schoolId == null ? null : {'school_id': schoolId}),
            'is_active': 1,
          },
        ))['data'],
      );
      if (!mounted) return;
      if (classes.isEmpty) {
        _showMessage('Belum ada kelas aktif yang tersedia pada sekolah siswa.');
        return;
      }
      final selected = await showModalBottomSheet<Map<String, dynamic>>(
        context: context,
        showDragHandle: true,
        builder: (context) => SafeArea(
          child: ListView(
            shrinkWrap: true,
            padding: const EdgeInsets.all(16),
            children: [
              Text(
                'Pilih kelas tujuan',
                style: Theme.of(context).textTheme.titleLarge,
              ),
              const SizedBox(height: 8),
              ...classes.map(
                (item) => ListTile(
                  title: Text(item['name']?.toString() ?? 'Kelas'),
                  subtitle: Text(
                    '${item['academic_year'] ?? ''} · ${item['school']?['name'] ?? ''}',
                  ),
                  onTap: () => Navigator.pop(context, item),
                ),
              ),
            ],
          ),
        ),
      );
      if (selected == null) return;
      final ok = await _confirm(
        'Simpan penempatan siswa?',
        'Jika siswa sudah memiliki kelas aktif pada tahun ajaran ini, server akan memindahkan penempatan dan mempertahankan riwayat kelas sebelumnya.',
      );
      if (!ok) return;
      await _api.request(
        'POST',
        'students/${student['id']}/transfer-class',
        body: {'class_id': selected['id']},
      );
      _showMessage('Penempatan siswa berhasil disimpan.');
      await _refresh();
    } on AdminSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showMessage(error.toString(), error: true);
    }
  }

  Future<void> _manageTeacherAssignment(Map<String, dynamic> teacher) async {
    try {
      final detail = await _api.request('GET', 'teachers/${teacher['id']}');
      final schoolId = int.tryParse('${detail['school_id'] ?? ''}');
      final classes = _dataRows(
        (await _api.request(
          'GET',
          'classes',
          query: {
            'page': 1,
            ...?(schoolId == null ? null : {'school_id': schoolId}),
            'is_active': 1,
          },
        ))['data'],
      );
      if (!mounted) return;
      final activeClasses = _dataRows(detail['teaching_classes']);
      final activeClassIds = activeClasses
          .map((item) => '${item['id']}')
          .toSet();
      final choices = [
        ...activeClasses.map(
          (item) => ('Akhiri penugasan · ${item['name']}', item, true),
        ),
        ...classes
            .where((item) => !activeClassIds.contains('${item['id']}'))
            .map((item) => ('Tugaskan ke ${item['name']}', item, false)),
      ];
      if (choices.isEmpty) {
        _showMessage('Belum ada kelas yang dapat dikelola.');
        return;
      }
      final choice =
          await showModalBottomSheet<(String, Map<String, dynamic>, bool)>(
            context: context,
            showDragHandle: true,
            builder: (context) => SafeArea(
              child: ListView(
                shrinkWrap: true,
                padding: const EdgeInsets.all(16),
                children: [
                  Text(
                    'Penugasan ${teacher['name'] ?? ''}',
                    style: Theme.of(context).textTheme.titleLarge,
                  ),
                  ...choices.map(
                    (option) => ListTile(
                      title: Text(option.$1),
                      subtitle: Text(
                        option.$2['academic_year']?.toString() ?? '',
                      ),
                      onTap: () => Navigator.pop(context, option),
                    ),
                  ),
                ],
              ),
            ),
          );
      if (choice == null) return;
      final removing = choice.$3;
      final ok = await _confirm(
        removing ? 'Akhiri penugasan?' : 'Tugaskan guru?',
        removing
            ? 'Riwayat penugasan disimpan; akses guru ke kelas ini akan berakhir.'
            : 'Server memeriksa role, sekolah, status, tahun ajaran, dan duplikasi sebelum menyimpan.',
      );
      if (!ok) return;
      if (removing) {
        await _api.request(
          'DELETE',
          'classes/${choice.$2['id']}/teachers/${teacher['id']}',
        );
      } else {
        await _api.request(
          'POST',
          'classes/${choice.$2['id']}/teachers',
          body: {'teacher_id': teacher['id']},
        );
      }
      _showMessage('Penugasan guru diperbarui.');
      await _refresh();
    } on AdminSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showMessage(error.toString(), error: true);
    }
  }

  Future<void> _editRecord([Map<String, dynamic>? item]) async {
    final kind = _section == 'placements' || _section == 'assignments'
        ? ''
        : _section == 'monitoring-students' || _section == 'monitoring-teachers'
        ? ''
        : _section == 'academic-years'
        ? 'year'
        : _section == 'classes'
        ? 'class'
        : _section == 'subjects'
        ? 'subject'
        : _section == 'teachers'
        ? 'teacher'
        : 'student';
    if (kind.isEmpty) return;
    try {
      final schools = _dataRows(
        (await _api.request('GET', 'schools'))['items'],
      );
      final years = _dataRows(
        (await _api.request(
          'GET',
          'academic-years',
          query: {'is_active': 1, 'page': 1},
        ))['data'],
      );
      if (!mounted) return;
      final fields = _formFields(kind, item, schools, years);
      final key = GlobalKey<FormState>();
      final controllers = <String, TextEditingController>{};
      final values = <String, Object?>{};
      for (final field in fields) {
        if (field.selectItems != null || field.checkbox) {
          values[field.name] = field.initialValue;
        } else {
          controllers[field.name] = TextEditingController(
            text: field.initialValue?.toString() ?? '',
          );
        }
      }
      final saved = await showDialog<Map<String, Object?>>(
        context: context,
        builder: (dialogContext) => StatefulBuilder(
          builder: (context, setDialogState) => AlertDialog(
            title: Text(
              item == null
                  ? 'Tambah ${_singular(_section)}'
                  : 'Ubah ${_singular(_section)}',
            ),
            content: SizedBox(
              width: 440,
              child: SingleChildScrollView(
                child: Form(
                  key: key,
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: fields.map((field) {
                      if (field.selectItems != null) {
                        return Padding(
                          padding: const EdgeInsets.only(bottom: 12),
                          child: DropdownButtonFormField<Object?>(
                            initialValue: values[field.name],
                            decoration: InputDecoration(labelText: field.label),
                            items: field.selectItems!
                                .map(
                                  (option) => DropdownMenuItem<Object?>(
                                    value: option['id'],
                                    child: Text(
                                      option['name']?.toString() ?? 'Pilih',
                                    ),
                                  ),
                                )
                                .toList(),
                            validator: field.required
                                ? (value) => value == null
                                      ? 'Pilih ${field.label.toLowerCase()}.'
                                      : null
                                : null,
                            onChanged: (value) => values[field.name] = value,
                          ),
                        );
                      }
                      if (field.checkbox) {
                        return CheckboxListTile(
                          contentPadding: EdgeInsets.zero,
                          title: Text(field.label),
                          value: values[field.name] == true,
                          onChanged: (value) => setDialogState(
                            () => values[field.name] = value ?? false,
                          ),
                        );
                      }
                      return Padding(
                        padding: const EdgeInsets.only(bottom: 12),
                        child: TextFormField(
                          controller: controllers[field.name],
                          keyboardType: field.type == 'email'
                              ? TextInputType.emailAddress
                              : field.type == 'number'
                              ? TextInputType.number
                              : null,
                          obscureText: field.type == 'password',
                          decoration: InputDecoration(labelText: field.label),
                          validator: (value) {
                            if (field.required &&
                                (value == null || value.trim().isEmpty)) {
                              return '${field.label} wajib diisi.';
                            }
                            if (field.type == 'email' &&
                                value != null &&
                                value.isNotEmpty &&
                                !value.contains('@')) {
                              return 'Masukkan email yang valid.';
                            }
                            if (field.type == 'password' &&
                                value != null &&
                                value.isNotEmpty &&
                                value.length < 8) {
                              return 'Gunakan minimal 8 karakter.';
                            }
                            return null;
                          },
                        ),
                      );
                    }).toList(),
                  ),
                ),
              ),
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(dialogContext),
                child: const Text('Batal'),
              ),
              FilledButton(
                onPressed: () {
                  if (!key.currentState!.validate()) return;
                  for (final entry in controllers.entries) {
                    final value = entry.value.text.trim();
                    if (value.isNotEmpty || item == null) {
                      values[entry.key] = value;
                    }
                  }
                  Navigator.pop(dialogContext, Map.of(values));
                },
                child: const Text('Simpan'),
              ),
            ],
          ),
        ),
      );
      for (final controller in controllers.values) {
        await Future<void>.delayed(const Duration(milliseconds: 250));
        controller.dispose();
      }
      if (saved == null) return;
      if (kind == 'class') {
        final selectedYear = years
            .where((year) => '${year['id']}' == '${saved['academic_year_id']}')
            .toList();
        final yearName = selectedYear.isEmpty
            ? null
            : selectedYear.first['name'];
        if (yearName != null) saved['academic_year'] = yearName;
      }
      final id = item?['id'];
      final path = switch (kind) {
        'student' => 'students${id == null ? '' : '/$id'}',
        'teacher' => 'teachers${id == null ? '' : '/$id'}',
        'class' => 'classes${id == null ? '' : '/$id'}',
        'subject' => 'subjects${id == null ? '' : '/$id'}',
        _ => 'academic-years${id == null ? '' : '/$id'}',
      };
      final method = id == null
          ? 'POST'
          : (kind == 'student' || kind == 'teacher' || kind == 'class'
                ? 'PUT'
                : 'PATCH');
      if (kind == 'class' && saved['academic_year_id'] != null) {
        saved.remove('academic_year_id');
      }
      if (kind == 'student' || kind == 'teacher') {
        final fields = saved.keys.toList()..sort();
        final creating = item == null;
        final reason = creating ? 'ACCOUNT_CREATION' : 'ACCOUNT_DETAILS_CHANGE';
        final parameters = <String, Object?>{
          'confirmed': true,
          'reason_code': reason,
          'role': kind,
          'fields': fields,
          if (creating) 'school_id': '${saved['school_id']}',
        };
        final grant = await _requestStepUpGrant(
          action: creating ? 'admin.user.create' : 'admin.user.update',
          targetType: creating ? 'user_creation' : 'user',
          targetId: creating ? 'new' : '${item['id']}',
          reasonCode: reason,
          title: creating
              ? 'Verifikasi pembuatan akun'
              : 'Verifikasi perubahan akun',
          parameters: parameters,
        );
        if (grant == null) return;
        saved['step_up_grant'] = grant;
      }
      await _api.request(method, path, body: saved);
      if (!mounted) return;
      _showMessage('${_singular(_section)} berhasil disimpan.');
      await _refresh();
    } on AdminSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showMessage(error.toString(), error: true);
    }
  }

  List<_AdminField> _formFields(
    String kind,
    Map<String, dynamic>? item,
    List<Map<String, dynamic>> schools,
    List<Map<String, dynamic>> years,
  ) {
    final fields = <_AdminField>[];
    final schoolValue = item?['school_id'];
    fields.add(
      _AdminField(
        'school_id',
        'Sekolah',
        required: true,
        initialValue: schoolValue,
        selectItems: schools
            .map((school) => {'id': school['id'], 'name': school['name']})
            .toList(),
      ),
    );
    if (kind == 'student' || kind == 'teacher') {
      fields.add(
        _AdminField(
          'name',
          'Nama lengkap',
          required: true,
          initialValue: item?['name'],
        ),
      );
      fields.add(
        _AdminField(
          'email',
          'Email',
          type: 'email',
          required: true,
          initialValue: item?['email'],
        ),
      );
      fields.add(
        _AdminField(
          'password',
          item == null ? 'Kata sandi sementara' : 'Kata sandi baru (opsional)',
          type: 'password',
          required: item == null,
        ),
      );
    } else if (kind == 'class') {
      fields.add(
        _AdminField(
          'name',
          'Nama kelas',
          required: true,
          initialValue: item?['name'],
        ),
      );
      fields.add(
        _AdminField(
          'grade_level',
          'Tingkat',
          required: true,
          initialValue: item?['grade_level'],
        ),
      );
      final schoolYears = years
          .where(
            (year) => year['school_id'] == schoolValue || schoolValue == null,
          )
          .toList();
      fields.add(
        _AdminField(
          'academic_year_id',
          'Tahun ajaran aktif',
          required: true,
          initialValue: item?['academic_year_id'],
          selectItems: schoolYears
              .map((year) => {'id': year['id'], 'name': year['name']})
              .toList(),
        ),
      );
      fields.add(
        _AdminField(
          'description',
          'Keterangan',
          initialValue: item?['description'],
        ),
      );
    } else if (kind == 'subject') {
      fields.add(
        _AdminField(
          'code',
          'Kode mata pelajaran',
          required: true,
          initialValue: item?['code'],
        ),
      );
      fields.add(
        _AdminField(
          'name',
          'Nama mata pelajaran',
          required: true,
          initialValue: item?['name'],
        ),
      );
      fields.add(
        _AdminField(
          'description',
          'Keterangan',
          initialValue: item?['description'],
        ),
      );
    } else {
      fields.add(
        _AdminField(
          'name',
          'Nama tahun ajaran',
          required: true,
          initialValue: item?['name'],
        ),
      );
      fields.add(
        _AdminField(
          'start_date',
          'Tanggal mulai (YYYY-MM-DD)',
          initialValue: item?['start_date'],
        ),
      );
      fields.add(
        _AdminField(
          'end_date',
          'Tanggal selesai (YYYY-MM-DD)',
          initialValue: item?['end_date'],
        ),
      );
      // Activating a year changes broad academic context; that control stays in the Website workflow until re-authentication safeguards exist.
    }
    return fields;
  }

  Future<void> _toggle(Map<String, dynamic> item, bool active) async {
    final kind = _section == 'students'
        ? 'siswa'
        : _section == 'teachers'
        ? 'guru'
        : _section == 'subjects'
        ? 'mata pelajaran'
        : 'tahun ajaran';
    if (_section == 'students' || _section == 'teachers') {
      await _changeUserAccess(item, active);
      return;
    }
    final approved = await _confirm(
      active ? 'Nonaktifkan $kind?' : 'Aktifkan kembali $kind?',
      active
          ? 'Akses sesi akun akan dicabut oleh server bila didukung kebijakan akun.'
          : 'Status akan diperbarui setelah dikonfirmasi server.',
    );
    if (!approved) return;
    setState(() => _busy = true);
    try {
      final id = item['id'];
      final method = 'PATCH';
      final path = _section == 'students'
          ? 'students/$id/${active ? 'deactivate' : 'activate'}'
          : _section == 'teachers'
          ? 'teachers/$id/${active ? 'deactivate' : 'activate'}'
          : _section == 'subjects'
          ? 'subjects/$id/${active ? 'deactivate' : 'activate'}'
          : _section == 'classes'
          ? 'classes/$id'
          : active
          ? 'academic-years/$id/deactivate'
          : 'academic-years/$id/activate';
      if (_section == 'academic-years' && item['is_current'] == true) {
        _showMessage('Tahun ajaran berjalan tidak dapat dinonaktifkan.');
        return;
      }
      await _api.request(_section == 'classes' ? 'DELETE' : method, path);
      _showMessage('Status $kind diperbarui.');
      await _refresh();
    } on AdminSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showMessage(error.toString(), error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _changeUserAccess(
    Map<String, dynamic> item,
    bool wasActive,
  ) async {
    final passwordController = TextEditingController();
    final codeController = TextEditingController();
    var confirmed = false;
    final active = !wasActive;
    final reasonCode = wasActive ? 'POLICY_REVIEW' : 'REQUESTED_REACTIVATION';
    try {
      final approved = await showDialog<bool>(
        context: context,
        builder: (dialogContext) => StatefulBuilder(
          builder: (context, setDialogState) => AlertDialog(
            title: Text(active ? 'Aktifkan kembali akun' : 'Nonaktifkan akun'),
            content: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'Token dan sesi Website yang didukung akan dicabut bersama perubahan status.',
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: passwordController,
                    obscureText: true,
                    autofillHints: const [AutofillHints.password],
                    decoration: const InputDecoration(
                      labelText: 'Kata sandi saat ini',
                    ),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: codeController,
                    keyboardType: TextInputType.number,
                    autofillHints: const [AutofillHints.oneTimeCode],
                    decoration: const InputDecoration(
                      labelText: 'Kode authenticator terbaru',
                    ),
                  ),
                  CheckboxListTile(
                    contentPadding: EdgeInsets.zero,
                    value: confirmed,
                    title: const Text(
                      'Saya mengonfirmasi perubahan akses akun ini.',
                    ),
                    onChanged: (value) =>
                        setDialogState(() => confirmed = value ?? false),
                  ),
                ],
              ),
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(dialogContext, false),
                child: const Text('Batal'),
              ),
              FilledButton(
                onPressed: confirmed
                    ? () => Navigator.pop(dialogContext, true)
                    : null,
                child: const Text('Verifikasi dan ubah akses'),
              ),
            ],
          ),
        ),
      );
      if (approved != true) return;
      if (passwordController.text.isEmpty || codeController.text.length < 6) {
        _showMessage(
          'Masukkan kata sandi dan kode authenticator yang valid.',
          error: true,
        );
        return;
      }
      setState(() => _busy = true);
      final role = _section == 'students' ? 'student' : 'teacher';
      final parameters = {'confirmed': true, 'reason_code': reasonCode};
      final grantResponse = await _api.request(
        'POST',
        'security/step-up',
        body: {
          'action': 'user_access.${active ? 'activate' : 'deactivate'}',
          'target_type': 'user',
          'target_id': '${item['id']}',
          'parameters': parameters,
          'reason': reasonCode,
          'password': passwordController.text,
          'code': codeController.text,
        },
      );
      passwordController.clear();
      codeController.clear();
      final grant = _map(grantResponse['data'])['grant'];
      await _api.request(
        'PATCH',
        '$role/${item['id']}/${active ? 'activate' : 'deactivate'}',
        body: {...parameters, 'step_up_grant': grant},
      );
      _showMessage('Status akun berhasil diperbarui.');
      await _refresh();
    } on AdminSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showMessage(error.toString(), error: true);
    } finally {
      passwordController.clear();
      codeController.clear();
      passwordController.dispose();
      codeController.dispose();
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _switchAcademicYear(Map<String, dynamic> item) async {
    final id = item['id'];
    final passwordController = TextEditingController();
    final codeController = TextEditingController();
    var reasonCode = 'NEW_ACADEMIC_PERIOD';
    try {
      final previewResponse = await _api.request(
        'GET',
        'academic-years/$id/switch-preview',
      );
      final preview = _map(previewResponse['data']);
      final current = _map(preview['current']);
      final target = _map(preview['target']);
      if (!mounted) return;
      final approved = await showDialog<bool>(
        context: context,
        builder: (dialogContext) => StatefulBuilder(
          builder: (context, setDialogState) => AlertDialog(
            title: const Text('Ganti tahun ajaran berjalan'),
            content: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Tahun berjalan: ${current['name'] ?? 'Belum ditetapkan'} · ${current['classes'] ?? 0} kelas · ${current['memberships'] ?? 0} keanggotaan',
                  ),
                  const SizedBox(height: 8),
                  Text(
                    'Tahun tujuan: ${target['name'] ?? item['name']} · ${target['classes'] ?? 0} kelas · ${target['memberships'] ?? 0} keanggotaan',
                  ),
                  const SizedBox(height: 16),
                  DropdownButtonFormField<String>(
                    initialValue: reasonCode,
                    decoration: const InputDecoration(
                      labelText: 'Alasan perubahan',
                    ),
                    items: const [
                      DropdownMenuItem(
                        value: 'NEW_ACADEMIC_PERIOD',
                        child: Text('Memasuki periode akademik baru'),
                      ),
                      DropdownMenuItem(
                        value: 'CORRECT_SELECTION',
                        child: Text('Memperbaiki pilihan tahun berjalan'),
                      ),
                    ],
                    onChanged: (value) =>
                        setDialogState(() => reasonCode = value ?? reasonCode),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: passwordController,
                    obscureText: true,
                    autofillHints: const [AutofillHints.password],
                    decoration: const InputDecoration(
                      labelText: 'Kata sandi saat ini',
                    ),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: codeController,
                    keyboardType: TextInputType.number,
                    autofillHints: const [AutofillHints.oneTimeCode],
                    decoration: const InputDecoration(
                      labelText: 'Kode authenticator terbaru',
                    ),
                  ),
                  const SizedBox(height: 12),
                  const Text(
                    'Riwayat kelas dan keanggotaan tetap dipertahankan.',
                  ),
                ],
              ),
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(dialogContext, false),
                child: const Text('Batal'),
              ),
              FilledButton(
                onPressed: () => Navigator.pop(dialogContext, true),
                child: const Text('Verifikasi dan ganti'),
              ),
            ],
          ),
        ),
      );
      if (approved != true) return;
      if (passwordController.text.isEmpty || codeController.text.length < 6) {
        _showMessage(
          'Masukkan kata sandi dan kode authenticator yang valid.',
          error: true,
        );
        return;
      }

      setState(() => _busy = true);
      final parameters = {'confirmed': true, 'reason_code': reasonCode};
      final grantResponse = await _api.request(
        'POST',
        'security/step-up',
        body: {
          'action': 'academic_year.switch',
          'target_type': 'academic_year',
          'target_id': '$id',
          'parameters': parameters,
          'reason': reasonCode,
          'password': passwordController.text,
          'code': codeController.text,
        },
      );
      passwordController.clear();
      codeController.clear();
      final grant = _map(grantResponse['data'])['grant'];
      await _api.request(
        'POST',
        'academic-years/$id/switch',
        body: {...parameters, 'step_up_grant': grant},
      );
      _showMessage('Tahun ajaran berjalan berhasil diperbarui.');
      await _refresh();
    } on AdminSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showMessage(error.toString(), error: true);
    } finally {
      passwordController.clear();
      codeController.clear();
      passwordController.dispose();
      codeController.dispose();
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _editProfile() async {
    final controller = TextEditingController(
      text: _updatedProfileName ?? widget.user['name']?.toString() ?? '',
    );
    final formKey = GlobalKey<FormState>();
    final name = await showDialog<String>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Ubah nama profil'),
        content: Form(
          key: formKey,
          child: TextFormField(
            controller: controller,
            autofocus: true,
            maxLength: 255,
            decoration: const InputDecoration(
              labelText: 'Nama yang ditampilkan',
            ),
            validator: (value) => value == null || value.trim().isEmpty
                ? 'Nama wajib diisi.'
                : null,
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () {
              if (formKey.currentState!.validate()) {
                Navigator.pop(dialogContext, controller.text.trim());
              }
            },
            child: const Text('Simpan'),
          ),
        ],
      ),
    );
    controller.dispose();
    if (name == null || !mounted) return;
    setState(() => _busy = true);
    try {
      await _api.request('PATCH', 'profile', body: {'name': name});
      setState(() => _updatedProfileName = name);
      _showMessage('Nama profil diperbarui.');
      await _refresh();
    } on AdminSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showMessage(error.toString(), error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Widget _profile(Map<String, dynamic> data) {
    final profile = _map(data['user'] ?? data);
    final school = _map(profile['school']);
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Text(
          'Profil administrator',
          style: Theme.of(context).textTheme.headlineMedium,
        ),
        const SizedBox(height: 14),
        Card(
          child: Column(
            children: [
              _detailRow(
                'Nama',
                _updatedProfileName ?? profile['name'] ?? widget.user['name'],
              ),
              _detailRow('Email', profile['email'] ?? widget.user['email']),
              _detailRow(
                'Sekolah',
                school['name'] ?? 'Tidak tersedia dari API',
              ),
              _detailRow('Role', 'Administrator'),
            ],
          ),
        ),
        const SizedBox(height: 8),
        Align(
          alignment: Alignment.centerLeft,
          child: OutlinedButton.icon(
            onPressed: _busy ? null : _editProfile,
            icon: const AppIcon(name: AppIconName.settings),
            label: const Text('Ubah nama'),
          ),
        ),
        const _InfoPanel(
          'Hanya nama yang dapat diubah di sini. Email, kata sandi, MFA, pengalihan Admin, dan pemulihan akun memerlukan alur keamanan khusus.',
        ),
      ],
    );
  }

  Widget _errorState(String message) => Center(
    child: Padding(
      padding: const EdgeInsets.all(24),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          const AppIcon(
            name: AppIconName.cloudOff,
            color: AksesKelasColors.warning,
          ),
          const SizedBox(height: 12),
          const Text(
            'Data administrator belum dapat dimuat',
            textAlign: TextAlign.center,
          ),
          Text(message, textAlign: TextAlign.center),
          const SizedBox(height: 12),
          OutlinedButton.icon(
            onPressed: _refresh,
            icon: const AppIcon(name: AppIconName.refresh),
            label: const Text('Coba lagi'),
          ),
        ],
      ),
    ),
  );

  Future<bool> _confirm(String title, String body) async =>
      await showDialog<bool>(
        context: context,
        builder: (context) => AlertDialog(
          title: Text(title),
          content: Text(body),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context, false),
              child: const Text('Batal'),
            ),
            FilledButton(
              onPressed: () => Navigator.pop(context, true),
              child: const Text('Lanjutkan'),
            ),
          ],
        ),
      ) ??
      false;

  void _showMessage(String message, {bool error = false}) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(message),
        backgroundColor: error ? AksesKelasColors.errorText : null,
      ),
    );
  }

  Widget _detailRow(String label, Object? value) => Padding(
    padding: const EdgeInsets.fromLTRB(16, 11, 16, 11),
    child: Row(
      children: [
        SizedBox(width: 100, child: Text(label)),
        Expanded(
          child: Text(
            value?.toString().isNotEmpty == true ? value.toString() : '—',
          ),
        ),
      ],
    ),
  );

  String _singular(String section) => switch (section) {
    'students' => 'siswa',
    'teachers' => 'guru',
    'classes' => 'kelas',
    'subjects' => 'mata pelajaran',
    'academic-years' => 'tahun ajaran',
    _ => 'data',
  };
}

class _AdminField {
  const _AdminField(
    this.name,
    this.label, {
    this.type = 'text',
    this.required = false,
    this.initialValue,
    this.selectItems,
  });
  final String name;
  final String label;
  final String type;
  final bool required;
  final bool checkbox = false;
  final Object? initialValue;
  final List<Map<String, Object?>>? selectItems;
}

class _MetricTile extends StatelessWidget {
  const _MetricTile({
    required this.label,
    required this.value,
    required this.note,
  });
  final String label;
  final String value;
  final String note;

  @override
  Widget build(BuildContext context) => Card(
    margin: EdgeInsets.zero,
    child: Padding(
      padding: const EdgeInsets.all(14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Text(label, style: Theme.of(context).textTheme.bodySmall),
          const SizedBox(height: 6),
          Text(value, style: Theme.of(context).textTheme.headlineSmall),
          Text(
            note,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: Theme.of(context).textTheme.bodySmall,
          ),
        ],
      ),
    ),
  );
}

class _InfoPanel extends StatelessWidget {
  const _InfoPanel(this.message);
  final String message;

  @override
  Widget build(BuildContext context) => Card(
    color: AksesKelasColors.surfaceOf(context),
    child: Padding(padding: const EdgeInsets.all(16), child: Text(message)),
  );
}

class _NavGroupLabel extends StatelessWidget {
  const _NavGroupLabel(this.label);
  final String label;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.fromLTRB(14, 16, 12, 6),
    child: Align(
      alignment: Alignment.centerLeft,
      child: Text(
        label,
        style: Theme.of(context).textTheme.labelMedium
            ?.copyWith(color: AksesKelasColors.mutedOf(context)),
      ),
    ),
  );
}

Map<String, dynamic> _map(Object? value) =>
    value is Map<String, dynamic> ? value : const {};
List<Map<String, dynamic>> _dataRows(Object? value) => adminRows(value);
