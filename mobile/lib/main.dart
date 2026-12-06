import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';
import 'package:http/http.dart' as http;

import 'auth_session.dart';
import 'app_icon.dart';
import 'student_my_class_page.dart';
import 'student_materials_page.dart';
import 'student_material_detail_page.dart';
import 'student_navigation_bar.dart';
import 'student_accessibility_settings_page.dart';
import 'accessibility_preferences.dart';
import 'student_accessibility_state.dart';
import 'student_evaluations_page.dart';

const apiBaseUrl = String.fromEnvironment(
  'API_BASE_URL',
  defaultValue: 'http://10.0.2.2:8000/api',
);

abstract final class _LoginColors {
  static const lightBlue = Color(0xffeaf4fd);
  static const mediumBlue = Color(0xff1e8588);
  static const darkBlue = Color(0xff25243f);
  static const fieldBorder = Color(0xffd9e5e4);
  static const mutedText = Color(0xff52636b);
  static const errorSurface = Color(0xfffff0f1);
  static const errorBorder = Color(0xffefb9c0);
  static const errorText = Color(0xff8f1d31);
}

void main() => runApp(const AksesKelasApp());

class AksesKelasApp extends StatelessWidget {
  const AksesKelasApp({super.key});

  @override
  Widget build(BuildContext context) => MaterialApp(
    title: 'AksesKelas',
    debugShowCheckedModeBanner: false,
    theme: ThemeData(
      fontFamily: 'Poppins',
      colorScheme: ColorScheme.fromSeed(
        seedColor: const Color(0xff48bdb9),
        primary: const Color(0xff1e8588),
      ),
      scaffoldBackgroundColor: const Color(0xfff7faf9),
      useMaterial3: true,
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: Colors.white,
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: const BorderSide(color: Color(0xffd9e5e4)),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: const BorderSide(color: Color(0xffd9e5e4)),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: const BorderSide(color: Color(0xff287f83), width: 2),
        ),
      ),
    ),
    home: const LoginPage(),
  );
}

class LoginPage extends StatefulWidget {
  const LoginPage({super.key, this.client, this.tokenStore});

  final http.Client? client;
  final AuthTokenStore? tokenStore;

  @override
  State<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> {
  late final AuthSessionManager _sessionManager;
  late final StudentAccessibilityState _accessibilityState;
  final formKey = GlobalKey<FormState>();
  final emailController = TextEditingController();
  final passwordController = TextEditingController();
  String? token;
  String? errorMessage;
  String? role;
  Map<String, dynamic>? authenticatedUser;
  bool loading = false;
  bool restoring = true;
  bool rememberMe = false;
  bool passwordVisible = false;

  @override
  void initState() {
    super.initState();
    _sessionManager = AuthSessionManager(
      apiBaseUrl: apiBaseUrl,
      tokenStore: widget.tokenStore,
      client: widget.client,
    );
    _accessibilityState = StudentAccessibilityState(
      repository: AccessibilityPreferencesRepository(
        client: _sessionManager.client,
      ),
      onUnauthenticated: endSessionAfterAuthorizationFailure,
    );
    restoreSession();
  }

  @override
  void dispose() {
    emailController.dispose();
    passwordController.dispose();
    _sessionManager.dispose();
    _accessibilityState.dispose();
    super.dispose();
  }

  Uri endpoint(String path) => _sessionManager.endpoint(path);

  Future<void> restoreSession() async {
    final result = await _sessionManager.restore();
    if (!mounted) return;

    if (result.status == SessionRestoreStatus.restored &&
        result.role == 'student' &&
        result.token != null) {
      _activateStudentPreferences(result.user, result.token!);
    }

    setState(() {
      switch (result.status) {
        case SessionRestoreStatus.restored:
          token = result.token;
          role = result.role;
          authenticatedUser = result.user;
        case SessionRestoreStatus.expired:
          errorMessage = 'Sesi telah berakhir atau akun tidak aktif. Silakan masuk kembali.';
        case SessionRestoreStatus.invalidRole:
          errorMessage = 'Role akun tidak valid. Hubungi administrator.';
        case SessionRestoreStatus.timeout:
          errorMessage =
              'Koneksi ke server terlalu lama. Token tetap tersimpan.';
        case SessionRestoreStatus.offline:
          errorMessage =
              'Tidak dapat menjangkau server. Token tetap tersimpan.';
        case SessionRestoreStatus.serverError:
          errorMessage =
              'Server belum dapat memeriksa sesi. Token tetap tersimpan.';
        case SessionRestoreStatus.invalidResponse:
          errorMessage =
              'Respons pemeriksaan sesi tidak valid. Token tetap tersimpan.';
        case SessionRestoreStatus.storageError:
          errorMessage = 'Perangkat gagal membaca sesi secara aman.';
        case SessionRestoreStatus.unavailable:
          errorMessage = 'Sesi belum dapat diperiksa. Token tetap tersimpan.';
        case SessionRestoreStatus.noSavedToken:
          break;
      }
      restoring = false;
    });
  }

  String? parseRole(dynamic roles) => _sessionManager.parseRole(roles);

  Future<void> revokeIssuedToken(String value) =>
      _sessionManager.revokeToken(value);

  Future<void> signIn() async {
    FocusScope.of(context).unfocus();
    if (!formKey.currentState!.validate() || loading) return;
    String? tokenAwaitingStorage;
    setState(() {
      loading = true;
      errorMessage = null;
    });
    try {
      final response = await _sessionManager.client
          .post(
            endpoint('login'),
            headers: {
              'Accept': 'application/json',
              'Content-Type': 'application/json',
            },
            body: jsonEncode({
              'email': emailController.text.trim(),
              'password': passwordController.text,
              'device_name': 'AksesKelas Android',
            }),
          )
          .timeout(const Duration(seconds: 20));
      if (response.statusCode == 401) {
        setState(() => errorMessage = 'Email atau kata sandi tidak sesuai.');
      } else if (response.statusCode == 403) {
        setState(
          () => errorMessage =
              'Akun tidak aktif atau akses ditolak. Hubungi administrator.',
        );
      } else if (response.statusCode == 422) {
        setState(
          () => errorMessage =
              'Periksa kembali email dan kata sandi yang dimasukkan.',
        );
      } else if (response.statusCode != 200) {
        setState(
          () => errorMessage = response.statusCode >= 500
              ? 'Server mengalami kendala (HTTP ${response.statusCode}). Coba kembali beberapa saat lagi.'
              : 'Permintaan login ditolak (HTTP ${response.statusCode}).',
        );
      } else {
        final body = jsonDecode(response.body) as Map<String, dynamic>;
        final user = body['user'] as Map<String, dynamic>?;
        final detectedRole = parseRole(user?['roles']);
        final issuedToken = body['token'];
        if (detectedRole == null ||
            issuedToken is! String ||
            issuedToken.isEmpty) {
          if (issuedToken is String && issuedToken.isNotEmpty) {
            await revokeIssuedToken(issuedToken);
          }
          setState(
            () =>
                errorMessage = 'Role akun tidak valid. Hubungi administrator.',
          );
          return;
        }
        tokenAwaitingStorage = issuedToken;
        if (rememberMe) {
          await _sessionManager.storeToken(issuedToken);
        } else {
          await _sessionManager.clearToken();
        }
        setState(() {
          token = issuedToken;
          authenticatedUser = user;
          role = detectedRole;
        });
        if (detectedRole == 'student') {
          _activateStudentPreferences(user, issuedToken);
        } else {
          _accessibilityState.clear();
        }
        tokenAwaitingStorage = null;
      }
    } on TimeoutException {
      setState(
        () => errorMessage = 'Koneksi ke server terlalu lama. Coba lagi.',
      );
    } on SocketException {
      setState(
        () => errorMessage =
            'Tidak dapat menjangkau server. Periksa alamat API dan koneksi.',
      );
    } on http.ClientException {
      setState(
        () => errorMessage =
            'Koneksi HTTP gagal. Periksa alamat API dan koneksi.',
      );
    } on FormatException {
      setState(() => errorMessage = 'Respons login dari server tidak valid.');
    } on PlatformException {
      if (tokenAwaitingStorage != null) {
        await revokeIssuedToken(tokenAwaitingStorage);
        await _sessionManager.clearToken();
      }
      setState(
        () => errorMessage = 'Perangkat gagal menyimpan sesi secara aman. Periksa pengaturan perangkat.',
      );
    } catch (_) {
      setState(
        () => errorMessage = 'Terjadi kesalahan lokal saat memproses login.',
      );
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  Future<void> signOut() => _endSession(
    revokeServer: true,
    message: 'Anda telah keluar dari AksesKelas.',
  );

  Future<void> endSessionAfterAuthorizationFailure() => _endSession(
    revokeServer: false,
    message: 'Sesi berakhir atau akses akun berubah. Silakan masuk kembali.',
  );

  Future<void> _endSession({
    required bool revokeServer,
    required String message,
  }) async {
    final currentToken = token;
    _accessibilityState.clear();
    setState(() => loading = true);
    var serverRevoked = !revokeServer;
    try {
      if (revokeServer) {
        serverRevoked = await _sessionManager.logout(currentToken);
      } else {
        await _sessionManager.clearToken();
      }
    } on PlatformException {
      serverRevoked = false;
    } finally {
      if (mounted) {
        setState(() {
          token = null;
          role = null;
          authenticatedUser = null;
          loading = false;
          rememberMe = false;
          errorMessage = revokeServer && !serverRevoked
              ? 'Anda keluar dari perangkat ini, tetapi server belum mengonfirmasi pencabutan sesi.'
              : message;
        });
      }
    }
  }

  void _activateStudentPreferences(Map<String, dynamic>? user, String value) {
    if (role != null && role != 'student') {
      _accessibilityState.clear();
      return;
    }
    final accountId = user?['id'];
    unawaited(
      _accessibilityState.activate(
        accountKey: accountId == null ? 'session:$value' : 'user:$accountId',
        endpoint: endpoint('student/accessibility-preferences'),
        resetEndpoint: endpoint('student/accessibility-preferences/reset'),
        token: value,
      ),
    );
  }

  String roleTitle(String value) => switch (value) {
    'admin' => 'Admin',
    'teacher' => 'Guru',
    'student' => 'Siswa',
    _ => 'Pengguna',
  };

  Widget _brandLockup() => Row(
    crossAxisAlignment: CrossAxisAlignment.center,
    children: [
      const AppIcon(
        name: AppIconName.book,
        size: 40,
        color: _LoginColors.darkBlue,
      ),
      const SizedBox(width: 10),
      Expanded(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'AksesKelas',
              style: TextStyle(
                color: _LoginColors.darkBlue,
                fontSize: 24,
                height: 1,
                fontWeight: FontWeight.w800,
                letterSpacing: -0.7,
              ),
            ),
            const SizedBox(height: 4),
            const Text(
              'Pembelajaran Digital Inklusif',
              style: TextStyle(color: _LoginColors.darkBlue, fontSize: 12),
            ),
          ],
        ),
      ),
    ],
  );

  OutlineInputBorder _loginFieldBorder(Color color, {double width = 1}) =>
      OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: BorderSide(color: color, width: width),
      );

  InputDecoration _loginFieldDecoration({
    required String label,
    required String hint,
    required AppIconName icon,
    Widget? suffixIcon,
  }) => InputDecoration(
    labelText: label,
    hintText: hint,
    prefixIcon: AppIcon(name: icon, color: _LoginColors.darkBlue),
    suffixIcon: suffixIcon,
    filled: true,
    fillColor: Colors.white,
    contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 16),
    border: _loginFieldBorder(_LoginColors.fieldBorder),
    enabledBorder: _loginFieldBorder(_LoginColors.fieldBorder),
    focusedBorder: _loginFieldBorder(_LoginColors.mediumBlue, width: 2),
    errorBorder: _loginFieldBorder(_LoginColors.errorText),
    focusedErrorBorder: _loginFieldBorder(_LoginColors.errorText, width: 2),
  );

  Widget _buildLoginPage(BuildContext context) => LayoutBuilder(
    builder: (context, constraints) {
      final keyboardOpen = MediaQuery.viewInsetsOf(context).bottom > 0;
      final compact = keyboardOpen || constraints.maxHeight < 700;
      final heroHeight = compact
          ? (constraints.maxWidth * .5).clamp(160.0, 192.0).toDouble()
          : (constraints.maxWidth * .68).clamp(232.0, 280.0).toDouble();
      return Scaffold(
        backgroundColor: _LoginColors.lightBlue,
        resizeToAvoidBottomInset: true,
        body: SafeArea(
          child: SingleChildScrollView(
            keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
            child: Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 480),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 4),
                      child: _brandLockup(),
                    ),
                    const SizedBox(height: 16),
                    _loginFormCard(heroHeight: heroHeight),
                  ],
                ),
              ),
            ),
          ),
        ),
      );
    },
  );

  Widget _loginFormCard({required double heroHeight}) => Card(
    elevation: 2,
    shadowColor: const Color(0x22053f5c),
    color: Colors.white,
    margin: EdgeInsets.zero,
    clipBehavior: Clip.antiAlias,
    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Image.asset(
          'assets/images/login/login-illustration-mobile.png',
          height: heroHeight,
          width: double.infinity,
          fit: BoxFit.cover,
          alignment: Alignment.bottomCenter,
          semanticLabel: 'Tiga siswa di lingkungan sekolah',
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(20, 20, 20, 20),
          child: Form(
            key: formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Text(
                  'Masuk ke AksesKelas',
                  style: TextStyle(
                    fontSize: 25,
                    height: 1.12,
                    fontWeight: FontWeight.w800,
                    color: _LoginColors.darkBlue,
                    letterSpacing: -.5,
                  ),
                ),
                const SizedBox(height: 6),
                const Text(
                  'Silakan masuk dengan akun Anda.',
                  style: TextStyle(color: _LoginColors.mutedText, fontSize: 14),
                ),
                const SizedBox(height: 20),
                if (errorMessage != null) ...[
                  Semantics(
                    liveRegion: true,
                    container: true,
                    child: Container(
                      padding: const EdgeInsets.all(12),
                      margin: const EdgeInsets.only(bottom: 12),
                      decoration: BoxDecoration(
                        color: _LoginColors.errorSurface,
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: _LoginColors.errorBorder),
                      ),
                      child: Text(
                        errorMessage!,
                        style: const TextStyle(
                          color: _LoginColors.errorText,
                          fontSize: 14,
                        ),
                      ),
                    ),
                  ),
                ],
                TextFormField(
                  controller: emailController,
                  keyboardType: TextInputType.emailAddress,
                  textInputAction: TextInputAction.next,
                  autofillHints: const [
                    AutofillHints.username,
                    AutofillHints.email,
                  ],
                  decoration: _loginFieldDecoration(
                    label: 'Email',
                    hint: 'Masukkan alamat email',
                    icon: AppIconName.mail,
                  ),
                  validator: (value) {
                    final email = value?.trim() ?? '';
                    if (email.isEmpty) return 'Email wajib diisi.';
                    if (!RegExp(r'^[^\s@]+@[^\s@]+\.[^\s@]+$')
                        .hasMatch(email)) {
                      return 'Masukkan alamat email yang valid.';
                    }
                    return null;
                  },
                ),
                const SizedBox(height: 14),
                TextFormField(
                  controller: passwordController,
                  obscureText: !passwordVisible,
                  textInputAction: TextInputAction.done,
                  autofillHints: const [AutofillHints.password],
                  onFieldSubmitted: (_) => signIn(),
                  decoration: _loginFieldDecoration(
                    label: 'Kata sandi',
                    hint: 'Masukkan kata sandi',
                    icon: AppIconName.lock,
                    suffixIcon: IconButton(
                      tooltip: passwordVisible
                          ? 'Sembunyikan kata sandi'
                          : 'Tampilkan kata sandi',
                      constraints: const BoxConstraints(
                        minWidth: 48,
                        minHeight: 48,
                      ),
                      onPressed: () =>
                          setState(() => passwordVisible = !passwordVisible),
                      icon: AppIcon(
                        name: passwordVisible
                            ? AppIconName.eyeOff
                            : AppIconName.eye,
                        color: _LoginColors.darkBlue,
                      ),
                    ),
                  ),
                  validator: (value) => (value == null || value.isEmpty)
                      ? 'Kata sandi wajib diisi.'
                      : null,
                ),
                const SizedBox(height: 8),
                CheckboxListTile(
                  value: rememberMe,
                  onChanged: loading
                      ? null
                      : (value) => setState(() => rememberMe = value ?? false),
                  contentPadding: EdgeInsets.zero,
                  controlAffinity: ListTileControlAffinity.leading,
                  title: const Text(
                    'Ingat saya',
                    style: TextStyle(
                      color: _LoginColors.darkBlue,
                      fontSize: 14,
                    ),
                  ),
                  activeColor: _LoginColors.mediumBlue,
                  dense: true,
                ),
                const SizedBox(height: 8),
                FilledButton(
                  onPressed: loading ? null : signIn,
                  style: FilledButton.styleFrom(
                    minimumSize: const Size.fromHeight(56),
                    backgroundColor: _LoginColors.mediumBlue,
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    elevation: 0,
                  ),
                  child: loading
                      ? const Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            SizedBox(
                              width: 20,
                              height: 20,
                              child: CircularProgressIndicator(
                                strokeWidth: 2,
                                color: Colors.white,
                                semanticsLabel: 'Sedang masuk',
                              ),
                            ),
                            SizedBox(width: 8),
                            Text(
                              'Memproses...',
                              style: TextStyle(
                                fontSize: 16,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                          ],
                        )
                      : const Text(
                          'Masuk',
                          style: TextStyle(
                            fontSize: 20,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                ),
              ],
            ),
          ),
        ),
      ],
    ),
  );

  @override
  Widget build(BuildContext context) {
    if (restoring) {
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }
    if (role != null) {
      if (role == 'student' && token != null) {
        return StudentAccessibilityPresentation(
          state: _accessibilityState,
          child: StudentDashboardPage(
            token: token!,
            user: authenticatedUser ?? const {},
            onLogout: signOut,
            onSessionInvalid: endSessionAfterAuthorizationFailure,
            accessibilityState: _accessibilityState,
          ),
        );
      }
      return PopScope(
        canPop: false,
        child: Scaffold(
          body: SafeArea(
            child: Center(
              child: SingleChildScrollView(
                padding: const EdgeInsets.all(24),
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 440),
                  child: Card(
                    elevation: 2,
                    color: Colors.white,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(26),
                    ),
                    child: Padding(
                      padding: const EdgeInsets.all(30),
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          const AppIcon(
                            name: AppIconName.check,
                            color: Color(0xff19a75a),
                            size: 72,
                          ),
                          const SizedBox(height: 20),
                          Text(
                            'Autentikasi ${roleTitle(role!)} Berhasil',
                            textAlign: TextAlign.center,
                            style: const TextStyle(
                              fontSize: 25,
                              fontWeight: FontWeight.w800,
                              color: Color(0xff101a59),
                            ),
                          ),
                          const SizedBox(height: 12),
                          const Text(
                            'Halaman sementara untuk memeriksa autentikasi.',
                            textAlign: TextAlign.center,
                            style: TextStyle(color: Color(0xff69748c)),
                          ),
                          const SizedBox(height: 28),
                          FilledButton.icon(
                            onPressed: loading ? null : signOut,
                            icon: const AppIcon(name: AppIconName.logout),
                            label: const Text('Keluar'),
                            style: FilledButton.styleFrom(
                              minimumSize: const Size.fromHeight(50),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ),
        ),
      );
    }

    return _buildLoginPage(context);
  }
}

class StudentDashboardPage extends StatefulWidget {
  const StudentDashboardPage({
    super.key,
    required this.token,
    required this.user,
    required this.onLogout,
    this.onSessionInvalid,
    this.client,
    this.accessibilityState,
  });

  final String token;
  final Map<String, dynamic> user;
  final Future<void> Function() onLogout;
  final Future<void> Function()? onSessionInvalid;
  final http.Client? client;
  final StudentAccessibilityState? accessibilityState;

  @override
  State<StudentDashboardPage> createState() => _StudentDashboardPageState();
}

class _StudentDashboardPageState extends State<StudentDashboardPage> {
  Map<String, dynamic>? dashboard;
  String? error;
  bool loading = true;
  bool online = true;

  Uri get dashboardUri => Uri.parse(
    '${apiBaseUrl.replaceFirst(RegExp(r'/+$'), '')}/student/dashboard',
  );

  Uri get illustrationUri {
    final root = apiBaseUrl
        .replaceFirst(RegExp(r'/api/?$'), '')
        .replaceFirst(RegExp(r'/+$'), '');
    return Uri.parse('$root/images/dashboard/student-mobile.png');
  }

  String get _apiRoot => apiBaseUrl.replaceFirst(RegExp(r'/+$'), '');

  Widget _withAccessibility(Widget child) {
    final state = widget.accessibilityState;
    return state == null
        ? child
        : StudentAccessibilityPresentation(state: state, child: child);
  }

  void _openAccessibilitySettings() {
    Navigator.of(context).push<void>(
      MaterialPageRoute(
        builder: (_) => _withAccessibility(
          StudentAccessibilitySettingsPage(
            token: widget.token,
            preferencesEndpoint: Uri.parse(
              '$_apiRoot/student/accessibility-preferences',
            ),
            resetEndpoint: Uri.parse(
              '$_apiRoot/student/accessibility-preferences/reset',
            ),
            onHome: () =>
                Navigator.of(context).popUntil((route) => route.isFirst),
            onClass: () {
              Navigator.of(context).pop();
              WidgetsBinding.instance.addPostFrameCallback((_) => _openClass());
            },
            onMaterials: () {
              Navigator.of(context).pop();
              WidgetsBinding.instance.addPostFrameCallback(
                (_) => _openMaterials(),
              );
            },
            onLogout: widget.onLogout,
            onSessionInvalid: widget.accessibilityState == null
                ? widget.onSessionInvalid
                : null,
            client: widget.client,
            sharedState: widget.accessibilityState,
            onEvaluations: _openEvaluations,
          ),
        ),
      ),
    );
  }

  void _openClass() {
    final serverRoot = _apiRoot.replaceFirst(RegExp(r'/api$'), '');
    Navigator.of(context).push<void>(
      MaterialPageRoute(
        builder: (_) => _withAccessibility(
          StudentMyClassPage(
            token: widget.token,
            onLogout: widget.onLogout,
            endpoint: Uri.parse('$_apiRoot/student/my-class'),
            illustration: Uri.parse(
              '$serverRoot/images/dashboard/student-mobile.png',
            ),
            onSessionInvalid: widget.onSessionInvalid,
            onMaterials: _openMaterials,
            onAccessibility: _openAccessibilitySettings,
            onEvaluations: _openEvaluations,
          ),
        ),
      ),
    );
  }

  void _openMaterials() {
    Navigator.of(context).push<void>(
      MaterialPageRoute(
        builder: (_) => _withAccessibility(
          StudentMaterialsPage(
            token: widget.token,
            materialsEndpoint: Uri.parse('$_apiRoot/student/materials'),
            myClassEndpoint: Uri.parse('$_apiRoot/student/my-class'),
            onSessionInvalid: widget.onSessionInvalid,
            onLogout: widget.onLogout,
            onHome: () =>
                Navigator.of(context).popUntil((route) => route.isFirst),
            onClass: _openClass,
            onOpenMaterial: _openMaterial,
            onEvaluations: _openEvaluations,
            onAccessibility: _openAccessibilitySettings,
          ),
        ),
      ),
    );
  }

  void _openEvaluations() {
    Navigator.of(context).push<void>(
      MaterialPageRoute(
        builder: (_) => _withAccessibility(
          StudentEvaluationsPage(
            token: widget.token,
            endpoint: Uri.parse('$_apiRoot/student/evaluations'),
            onSessionInvalid: widget.onSessionInvalid,
            onLogout: widget.onLogout,
            onHome: () => Navigator.of(context).popUntil((route) => route.isFirst),
            onClass: _openClass,
            onMaterials: _openMaterials,
            client: widget.client,
          ),
        ),
      ),
    );
  }

  void _openMaterial(
    Map<String, dynamic> material,
    Map<String, dynamic>? classroom,
  ) {
    final materialId = material['id'];
    if (materialId == null) return;

    Navigator.of(context).push<void>(
      MaterialPageRoute(
        builder: (detailContext) => _withAccessibility(
          StudentMaterialDetailPage(
            token: widget.token,
            detailEndpoint: Uri.parse(
              '$_apiRoot/student/materials/$materialId',
            ),
            classroom: classroom,
            onSessionInvalid: widget.onSessionInvalid,
            client: widget.client,
            onHome: () =>
                Navigator.of(detailContext).popUntil((route) => route.isFirst),
            onClass: () {
              Navigator.of(detailContext).pop();
              WidgetsBinding.instance.addPostFrameCallback((_) => _openClass());
            },
            onMaterials: () => Navigator.of(detailContext).pop(),
            onLogout: widget.onLogout,
            onAccessibility: _openAccessibilitySettings,
            onEvaluations: _openEvaluations,
          ),
        ),
      ),
    );
  }

  @override
  void initState() {
    super.initState();
    loadDashboard();
  }

  Future<void> loadDashboard() async {
    setState(() {
      loading = true;
      error = null;
    });
    final client = widget.client ?? http.Client();
    try {
      final response = await client
          .get(
            dashboardUri,
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer ${widget.token}',
            },
          )
          .timeout(const Duration(seconds: 15));
      if (response.statusCode == 200) {
        final body = jsonDecode(response.body) as Map<String, dynamic>;
        if (mounted) {
          setState(() {
            dashboard = body['data'] as Map<String, dynamic>? ?? {};
            online = true;
          });
        }
      } else {
        if ((response.statusCode == 401 || response.statusCode == 403) &&
            widget.onSessionInvalid != null) {
          await widget.onSessionInvalid!();
          return;
        }
        if (mounted) {
          setState(() {
            error = response.statusCode == 401 || response.statusCode == 403
                ? 'Sesi tidak dapat mengakses dashboard. Keluar lalu masuk kembali.'
                : response.statusCode >= 500
                ? 'Server mengalami kendala (HTTP ${response.statusCode}). Coba kembali beberapa saat lagi.'
                : 'Dashboard belum dapat dimuat (HTTP ${response.statusCode}). Coba beberapa saat lagi.';
            online = true;
          });
        }
      }
    } on TimeoutException {
      if (mounted) {
        setState(() {
          error = 'Koneksi ke server terlalu lama.';
          online = false;
        });
      }
    } on SocketException {
      if (mounted) {
        setState(() {
          error = 'Tidak dapat menjangkau server. Periksa koneksi internet.';
          online = false;
        });
      }
    } on http.ClientException {
      if (mounted) {
        setState(() {
          error = 'Koneksi HTTP gagal. Periksa koneksi internet.';
          online = false;
        });
      }
    } on FormatException {
      if (mounted) {
        setState(() {
          error = 'Respons dashboard dari server tidak valid.';
          online = true;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          error = 'Terjadi kesalahan lokal saat memuat dashboard.';
          online = true;
        });
      }
    } finally {
      if (widget.client == null) client.close();
      if (mounted) setState(() => loading = false);
    }
  }

  String value(dynamic raw) => raw == null ? '—' : '$raw';
  String get studentName =>
      (dashboard?['student']?['name'] as String?) ??
      (widget.user['name'] as String? ?? 'Siswa');

  @override
  Widget build(BuildContext context) {
    final classInfo = dashboard?['class'] as Map<String, dynamic>?;
    final metrics = dashboard?['metrics'] as Map<String, dynamic>? ?? {};
    final accessibilityState = StudentAccessibilityScope.maybeOf(context);
    return Scaffold(
      backgroundColor: const Color(0xfff7faf9),
      appBar: AppBar(
        backgroundColor: Colors.white,
        title: const Text(
          'AksesKelas',
          style: TextStyle(
            fontWeight: FontWeight.w800,
            color: Color(0xff101a59),
          ),
        ),
        actions: [
          IconButton(
            onPressed: () {},
            tooltip: 'Notifikasi belum tersedia',
            icon: const AppIcon(
              name: AppIconName.notifications,
              color: Color(0xff287f83),
            ),
          ),
          IconButton(
            onPressed: widget.onLogout,
            tooltip: 'Keluar',
            icon: const AppIcon(
              name: AppIconName.logout,
              color: Color(0xff287f83),
            ),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: loadDashboard,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
          children: [
            Text(
              'Halo, $studentName 👋',
              style: const TextStyle(
                fontSize: 20,
                fontWeight: FontWeight.w800,
                color: Color(0xff101a59),
              ),
            ),
            const SizedBox(height: 4),
            Text(
              dashboard?['student']?['school_name'] as String? ??
                  'Sekolah belum tersedia',
              style: const TextStyle(color: Color(0xff69748c)),
            ),
            const SizedBox(height: 14),
            if (!online)
              const _StatusStrip(
                text: 'Mode offline · data terakhir mungkin belum diperbarui',
                icon: AppIconName.cloudOff,
              ),
            if (accessibilityState?.error != null)
              _StatusStrip(
                text: 'Preferensi aksesibilitas belum dapat dimuat.',
                icon: AppIconName.alert,
                onRetry: () {
                  accessibilityState!.refresh().catchError(
                    (_) => accessibilityState.preferences,
                  );
                },
              ),
            if (loading)
              const Padding(
                padding: EdgeInsets.all(36),
                child: Center(child: CircularProgressIndicator()),
              ),
            if (!loading && error != null)
              _ErrorCard(message: error!, onRetry: loadDashboard),
            if (!loading && error == null) ...[
              _MobileClassCard(
                classInfo: classInfo,
                illustration: illustrationUri,
              ),
              const SizedBox(height: 18),
              _SectionTitle(title: 'Ringkasan Aktivitas'),
              const SizedBox(height: 10),
              GridView.count(
                crossAxisCount: 4,
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                mainAxisSpacing: 8,
                crossAxisSpacing: 8,
                childAspectRatio: .78,
                children: [
                  _MetricTile(
                    icon: AppIconName.book,
                    label: 'Materi',
                    value: value(metrics['materials_total']),
                    color: const Color(0xff0875f5),
                  ),
                  _MetricTile(
                    icon: AppIconName.assignments,
                    label: 'Tugas',
                    value: value(metrics['active_tasks']),
                    color: const Color(0xff8b45e8),
                  ),
                  _MetricTile(
                    icon: AppIconName.shield,
                    label: 'Evaluasi',
                    value: value(metrics['evaluations_total']),
                    color: const Color(0xff18a454),
                  ),
                  _MetricTile(
                    icon: AppIconName.progress,
                    label: 'Progres',
                    value: metrics['progress_percent'] == null
                        ? '—'
                        : '${metrics['progress_percent']}%',
                    color: const Color(0xff00a7cf),
                  ),
                ],
              ),
              const SizedBox(height: 18),
              _SectionTitle(
                title: 'Tugas Mendatang',
                trailing: 'Belum tersedia',
              ),
              const SizedBox(height: 8),
              const _EmptyCard(
                icon: AppIconName.calendar,
                text: 'Belum ada data tugas yang perlu dikerjakan.',
              ),
              const SizedBox(height: 20),
              _SectionTitle(title: 'Progres Belajar'),
              const SizedBox(height: 8),
              _ProgressCard(metrics: metrics, value: value),
              const SizedBox(height: 18),
              _SectionTitle(title: 'Rekomendasi Belajar'),
              const SizedBox(height: 8),
              const _EmptyCard(
                icon: AppIconName.sparkles,
                text: 'Rekomendasi belajar belum tersedia.',
              ),
              const SizedBox(height: 18),
              _SectionTitle(
                title: 'Aktivitas Terbaru',
                trailing: 'Belum tersedia',
              ),
              const SizedBox(height: 8),
              const _EmptyCard(
                icon: AppIconName.history,
                text: 'Aktivitas pembelajaran belum tersedia.',
              ),
            ],
          ],
        ),
      ),
      bottomNavigationBar: StudentNavigationBar(
        selectedSection: StudentNavigationSection.home,
        onHome: () {},
        onClass: _openClass,
        onMaterials: _openMaterials,
        onEvaluations: _openEvaluations,
        onAccessibility: _openAccessibilitySettings,
        onLogout: widget.onLogout,
      ),
    );
  }
}

class _MobileClassCard extends StatelessWidget {
  const _MobileClassCard({required this.classInfo, required this.illustration});
  final Map<String, dynamic>? classInfo;
  final Uri illustration;

  @override
  Widget build(BuildContext context) => Container(
    height: 154,
    clipBehavior: Clip.antiAlias,
    decoration: BoxDecoration(
      borderRadius: BorderRadius.circular(18),
      gradient: const LinearGradient(
        colors: [Color(0xff53c7c2), Color(0xff71c6e5)],
      ),
    ),
    child: Stack(
      fit: StackFit.expand,
      children: [
        Image.network(
          illustration.toString(),
          fit: BoxFit.cover,
          alignment: Alignment.centerRight,
          errorBuilder: (context, error, stackTrace) => const SizedBox(),
        ),
        Container(
          decoration: const BoxDecoration(
            gradient: LinearGradient(
              begin: Alignment.centerLeft,
              end: Alignment.centerRight,
              colors: [
                Color(0xee176f73),
                Color(0xbb287e87),
                Colors.transparent,
              ],
              stops: [0, .48, 1],
            ),
          ),
        ),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'KELAS AKTIF',
                style: TextStyle(
                  color: Colors.white70,
                  fontSize: 11,
                  fontWeight: FontWeight.w700,
                  letterSpacing: 1,
                ),
              ),
              const Spacer(),
              Text(
                classInfo?['name'] as String? ?? 'Belum ada kelas aktif',
                style: const TextStyle(
                  color: Colors.white,
                  fontSize: 19,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 4),
              Text(
                classInfo?['academic_year'] as String? ??
                    'Tahun ajaran belum tersedia',
                style: const TextStyle(color: Colors.white, fontSize: 12),
              ),
              Text(
                'Wali kelas: ${classInfo?['homeroom_teacher'] ?? 'Belum tersedia'}',
                style: const TextStyle(color: Colors.white, fontSize: 12),
              ),
            ],
          ),
        ),
        if (classInfo != null)
          const Positioned(right: 12, top: 12, child: _ActivePill()),
      ],
    ),
  );
}

class _ActivePill extends StatelessWidget {
  const _ActivePill();
  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
    decoration: BoxDecoration(
      color: const Color(0xffb7f5cf),
      borderRadius: BorderRadius.circular(20),
    ),
    child: const Text(
      'Aktif',
      style: TextStyle(
        color: Color(0xff146b3b),
        fontWeight: FontWeight.w800,
        fontSize: 11,
      ),
    ),
  );
}

class _SectionTitle extends StatelessWidget {
  const _SectionTitle({required this.title, this.trailing});
  final String title;
  final String? trailing;
  @override
  Widget build(BuildContext context) => Row(
    children: [
      Expanded(
        child: Text(
          title,
          style: const TextStyle(
            color: Color(0xff101a59),
            fontWeight: FontWeight.w800,
            fontSize: 16,
          ),
        ),
      ),
      if (trailing != null)
        Text(
          trailing!,
          style: TextStyle(
            color: Theme.of(context).colorScheme.onSurface,
            fontSize: 11,
          ),
        ),
    ],
  );
}

class _MetricTile extends StatelessWidget {
  const _MetricTile({
    required this.icon,
    required this.label,
    required this.value,
    required this.color,
  });
  final AppIconName icon;
  final String label;
  final String value;
  final Color color;
  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.all(8),
    decoration: BoxDecoration(
      color: Colors.white,
      borderRadius: BorderRadius.circular(14),
      border: Border.all(color: const Color(0xffe5ebf8)),
      boxShadow: const [
        BoxShadow(
          color: Color(0x100d3170),
          blurRadius: 8,
          offset: Offset(0, 3),
        ),
      ],
    ),
    child: Column(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        AppIcon(name: icon, color: color, size: 23),
        const SizedBox(height: 5),
        Text(
          value,
          style: const TextStyle(
            fontSize: 16,
            fontWeight: FontWeight.w800,
            color: Color(0xff101a59),
          ),
        ),
        Text(
          label,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: const TextStyle(fontSize: 10, color: Color(0xff34415f)),
        ),
      ],
    ),
  );
}

class _ProgressCard extends StatelessWidget {
  const _ProgressCard({required this.metrics, required this.value});
  final Map<String, dynamic> metrics;
  final String Function(dynamic) value;
  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.all(16),
    decoration: BoxDecoration(
      color: Colors.white,
      borderRadius: BorderRadius.circular(16),
      border: Border.all(color: const Color(0xffe5ebf8)),
    ),
    child: Column(
      children: [
        Row(
          children: [
            SizedBox(
              width: 84,
              height: 84,
              child: Stack(
                alignment: Alignment.center,
                children: [
                  CircularProgressIndicator(
                    value: metrics['progress_percent'] == null
                        ? 0
                        : (metrics['progress_percent'] as num) / 100,
                    strokeWidth: 9,
                    backgroundColor: const Color(0xffe8eef8),
                    color: const Color(0xff16ae7c),
                  ),
                  Text(
                    metrics['progress_percent'] == null
                        ? '—'
                        : '${metrics['progress_percent']}%',
                    style: const TextStyle(
                      fontWeight: FontWeight.w800,
                      color: Color(0xff101a59),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 16),
            Expanded(
              child: Column(
                children: [
                  _ProgressLine(
                    label: 'Materi selesai',
                    value: value(metrics['materials_completed']),
                    color: const Color(0xff16ae7c),
                  ),
                  _ProgressLine(
                    label: 'Tugas selesai',
                    value: value(metrics['tasks_completed']),
                    color: const Color(0xff0875f5),
                  ),
                  _ProgressLine(
                    label: 'Evaluasi selesai',
                    value: value(metrics['evaluations_completed']),
                    color: const Color(0xff8b45e8),
                  ),
                ],
              ),
            ),
          ],
        ),
      ],
    ),
  );
}

class _ProgressLine extends StatelessWidget {
  const _ProgressLine({
    required this.label,
    required this.value,
    required this.color,
  });
  final String label;
  final String value;
  final Color color;
  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 5),
    child: Row(
      children: [
        Container(
          width: 8,
          height: 8,
          decoration: BoxDecoration(color: color, shape: BoxShape.circle),
        ),
        const SizedBox(width: 7),
        Expanded(
          child: Text(
            label,
            style: const TextStyle(fontSize: 11, color: Color(0xff34415f)),
          ),
        ),
        Text(
          value,
          style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 11),
        ),
      ],
    ),
  );
}

class _EmptyCard extends StatelessWidget {
  const _EmptyCard({required this.icon, required this.text});
  final AppIconName icon;
  final String text;
  @override
  Widget build(BuildContext context) => Container(
    width: double.infinity,
    padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 16),
    decoration: BoxDecoration(
      color: Colors.white,
      borderRadius: BorderRadius.circular(14),
      border: Border.all(color: const Color(0xffe5ebf8)),
    ),
    child: Row(
      children: [
        AppIcon(name: icon, color: const Color(0xff0875f5)),
        const SizedBox(width: 10),
        Expanded(
          child: Text(
            text,
            style: const TextStyle(color: Color(0xff69748c), fontSize: 12),
          ),
        ),
      ],
    ),
  );
}

class _ErrorCard extends StatelessWidget {
  const _ErrorCard({required this.message, required this.onRetry});
  final String message;
  final VoidCallback onRetry;
  @override
  Widget build(BuildContext context) => Card(
    child: Padding(
      padding: const EdgeInsets.all(20),
      child: Column(
        children: [
          const AppIcon(
            name: AppIconName.cloudOff,
            color: Color(0xffd54c52),
            size: 36,
          ),
          const SizedBox(height: 8),
          Text(message, textAlign: TextAlign.center),
          const SizedBox(height: 12),
          FilledButton.icon(
            onPressed: onRetry,
            icon: const AppIcon(name: AppIconName.refresh),
            label: const Text('Coba lagi'),
          ),
        ],
      ),
    ),
  );
}

class _StatusStrip extends StatelessWidget {
  const _StatusStrip({required this.text, required this.icon, this.onRetry});
  final String text;
  final AppIconName icon;
  final VoidCallback? onRetry;
  @override
  Widget build(BuildContext context) => Container(
    margin: const EdgeInsets.only(bottom: 12),
    padding: const EdgeInsets.all(10),
    decoration: BoxDecoration(
      color: const Color(0xfffff4da),
      borderRadius: BorderRadius.circular(10),
    ),
    child: Row(
      children: [
        AppIcon(name: icon, size: 16, color: const Color(0xff885b00)),
        const SizedBox(width: 7),
        Expanded(
          child: Text(
            text,
            style: const TextStyle(fontSize: 11, color: Color(0xff694900)),
          ),
        ),
        if (onRetry != null)
          IconButton(
            tooltip: 'Muat ulang preferensi aksesibilitas',
            constraints: const BoxConstraints(minWidth: 44, minHeight: 44),
            onPressed: onRetry,
            icon: const AppIcon(name: AppIconName.refresh, size: 18),
          ),
      ],
    ),
  );
}
