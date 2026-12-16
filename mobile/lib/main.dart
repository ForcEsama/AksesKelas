import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';
import 'package:http/http.dart' as http;

import 'auth_session.dart';
import 'app_icon.dart';
import 'app_theme.dart';
import 'editorial_canvas.dart';
import 'app_theme_controller.dart';
import 'splash_intro_screen.dart';
import 'student_my_class_page.dart';
import 'student_materials_page.dart';
import 'student_material_detail_page.dart';
import 'student_navigation_bar.dart';
import 'student_navigation_shell.dart';
import 'student_accessibility_settings_page.dart';
import 'accessibility_preferences.dart';
import 'student_accessibility_state.dart';
import 'student_evaluations_page.dart';
import 'student_recommendations_page.dart';
import 'teacher_workspace_page.dart';
import 'admin_workspace_page.dart';

class _AdminMfaException implements Exception {
  const _AdminMfaException(this.message);

  final String message;
}

const apiBaseUrl = String.fromEnvironment(
  'API_BASE_URL',
  defaultValue: 'http://192.168.18.31:8000/api',
);

abstract final class _LoginColors {
  static const mediumBlue = AksesKelasColors.brand;
  static const darkBlue = AksesKelasColors.navy;
  static const mutedText = AksesKelasColors.muted;
  static const errorSurface = AksesKelasColors.errorSurface;
  static const errorBorder = AksesKelasColors.errorBorder;
  static const errorText = AksesKelasColors.errorText;
}

void main() => runApp(const AksesKelasApp());

class AksesKelasApp extends StatefulWidget {
  const AksesKelasApp({super.key});

  @override
  State<AksesKelasApp> createState() => _AksesKelasAppState();
}

class _AksesKelasAppState extends State<AksesKelasApp> {
  final AppThemeController _themeController = AppThemeController();

  @override
  void initState() {
    super.initState();
    unawaited(_themeController.load());
  }

  @override
  void dispose() {
    _themeController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => AppThemeScope(
    controller: _themeController,
    child: AnimatedBuilder(
      animation: _themeController,
      builder: (context, _) => MaterialApp(
        title: 'AksesKelas',
        debugShowCheckedModeBanner: false,
        theme: AksesKelasTheme.light(),
        darkTheme: AksesKelasTheme.dark(),
        themeMode: _themeController.mode,
        onGenerateRoute: (settings) => MaterialPageRoute<void>(
          settings: settings,
          builder: (_) =>
              LoginPage(initialDeepLink: AppDeepLink.parse(settings.name)),
        ),
      ),
    ),
  );
}

class LoginPage extends StatefulWidget {
  const LoginPage({
    super.key,
    this.client,
    this.tokenStore,
    this.initialDeepLink,
  });

  final http.Client? client;
  final AuthTokenStore? tokenStore;
  final AppDeepLink? initialDeepLink;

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
  bool _splashDone = false;
  bool rememberMe = true;
  bool passwordVisible = false;
  Timer? _restoreGuardTimer;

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
    _restoreGuardTimer = Timer(const Duration(seconds: 6), () {
      if (mounted && restoring) {
        setState(() => restoring = false);
      }
    });
    restoreSession();
  }

  @override
  void dispose() {
    _restoreGuardTimer?.cancel();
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
          .timeout(const Duration(seconds: 45));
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
      } else if (response.statusCode == 202) {
        final challenge = jsonDecode(response.body) as Map<String, dynamic>;
        final challengeId = challenge['challenge_id'];
        final purpose = challenge['purpose'];
        if (challengeId is! String || purpose is! String) {
          setState(() => errorMessage = 'Tantangan keamanan tidak valid.');
        } else {
          final mfa = await _completeAdminMfa(challengeId, purpose);
          if (mfa == null) {
            setState(
              () => errorMessage = 'Verifikasi keamanan dibatalkan. Silakan mulai login kembali.',
            );
          } else {
            final user = mfa['user'] as Map<String, dynamic>?;
            final issuedToken = mfa['token'];
            final detectedRole = parseRole(user?['roles']);
            if (detectedRole != 'admin' ||
                issuedToken is! String ||
                issuedToken.isEmpty) {
              setState(
                () => errorMessage =
                    'Respons verifikasi administrator tidak valid.',
              );
              return;
            }
            tokenAwaitingStorage = issuedToken;
            if (rememberMe) {
              await _sessionManager.storeToken(issuedToken);
              if (user != null) await _sessionManager.storeCachedUser(user);
            } else {
              await _sessionManager.clearToken();
            }
            setState(() {
              token = issuedToken;
              authenticatedUser = user;
              role = detectedRole;
            });
            tokenAwaitingStorage = null;
          }
        }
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
          if (user != null) {
            await _sessionManager.storeCachedUser(user);
          }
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
    } on _AdminMfaException catch (exception) {
      setState(() => errorMessage = exception.message);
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
      setState(
        () => errorMessage =
            'Respons login bukan JSON (server sedang bangun atau jaringan/VPN mengalihkan koneksi). Coba lagi beberapa detik.',
      );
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

  Future<Map<String, dynamic>?> _completeAdminMfa(
    String challengeId,
    String purpose,
  ) async {
    String? enrollmentSecret;
    if (purpose == 'enroll') {
      final enrollment = await _sessionManager.client
          .post(
            endpoint('login/mfa/enrollment'),
            headers: {
              'Accept': 'application/json',
              'Content-Type': 'application/json',
            },
            body: jsonEncode({'challenge_id': challengeId}),
          )
          .timeout(const Duration(seconds: 15));
      if (enrollment.statusCode != 200) {
        throw _AdminMfaException(
          'Pendaftaran authenticator belum dapat dimuat. Coba login kembali.',
        );
      }
      if (!mounted) return null;
      final decoded = jsonDecode(enrollment.body) as Map<String, dynamic>;
      final data = decoded['data'] as Map<String, dynamic>?;
      enrollmentSecret = data?['secret'] as String?;
      if (enrollmentSecret == null || enrollmentSecret.isEmpty) {
        throw const _AdminMfaException(
          'Informasi enrollment authenticator tidak lengkap.',
        );
      }
    }

    String enteredCode = '';
    final code = await showDialog<String>(
      context: context,
      barrierDismissible: false,
      builder: (dialogContext) {
        return AlertDialog(
          title: Text(
            purpose == 'enroll'
                ? 'Daftarkan authenticator'
                : 'Verifikasi administrator',
          ),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                purpose == 'enroll'
                    ? 'Tambahkan akun AksesKelas di aplikasi authenticator memakai kunci berikut. Simpan kunci secara privat.'
                    : 'Masukkan kode authenticator atau satu recovery code.',
              ),
              if (enrollmentSecret != null) ...[
                const SizedBox(height: 12),
                SelectableText(
                  enrollmentSecret,
                  style: const TextStyle(fontFamily: 'monospace'),
                ),
              ],
              const SizedBox(height: 12),
              TextField(
                autofocus: true,
                onChanged: (value) => enteredCode = value,
                keyboardType: purpose == 'enroll'
                    ? TextInputType.number
                    : TextInputType.visiblePassword,
                autofillHints: const [AutofillHints.oneTimeCode],
                decoration: const InputDecoration(labelText: 'Kode verifikasi'),
              ),
            ],
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(dialogContext),
              child: const Text('Batal'),
            ),
            FilledButton(
              onPressed: () => Navigator.pop(dialogContext, enteredCode.trim()),
              child: const Text('Verifikasi'),
            ),
          ],
        );
      },
    );
    if (code == null || code.isEmpty) return null;

    final verification = await _sessionManager.client
        .post(
          endpoint('login/mfa/verify'),
          headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
          },
          body: jsonEncode({'challenge_id': challengeId, 'code': code}),
        )
        .timeout(const Duration(seconds: 15));
    if (verification.statusCode != 200) {
      final body = jsonDecode(verification.body);
      final message = body is Map<String, dynamic>
          ? body['message']?.toString()
          : null;
      throw _AdminMfaException(
        message ?? 'Kode keamanan ditolak (HTTP ${verification.statusCode}).',
      );
    }
    final decoded = jsonDecode(verification.body) as Map<String, dynamic>;
    final result = decoded['data'] as Map<String, dynamic>?;
    if (result == null) {
      throw const _AdminMfaException('Respons verifikasi MFA tidak lengkap.');
    }

    final recoveryCodes = result['recovery_codes'];
    if (recoveryCodes is List && recoveryCodes.isNotEmpty && mounted) {
      await showDialog<void>(
        context: context,
        barrierDismissible: false,
        builder: (dialogContext) => AlertDialog(
          title: const Text('Simpan recovery code'),
          content: SingleChildScrollView(
            child: SelectableText(recoveryCodes.join('\n')),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(dialogContext),
              child: const Text('Saya sudah menyimpan'),
            ),
          ],
        ),
      );
    }
    return result;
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
        Navigator.of(context).popUntil((route) => route.isFirst);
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

  Widget _brandLockup(BuildContext context) {
    final colorScheme = Theme.of(context).colorScheme;
    return Row(
      crossAxisAlignment: CrossAxisAlignment.center,
      children: [
        ClipRRect(
          borderRadius: BorderRadius.circular(10),
          child: Image.asset(
            'assets/images/logo/akseskelas-icon.png',
            width: 40,
            height: 40,
            fit: BoxFit.contain,
            semanticLabel: 'Logo AksesKelas',
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'AksesKelas',
                style: TextStyle(
                  color: colorScheme.onSurface,
                  fontSize: 22,
                  height: 1.05,
                  fontWeight: FontWeight.w700,
                  letterSpacing: -0.5,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                'Pembelajaran Digital Inklusif',
                style: TextStyle(
                  color: colorScheme.onSurfaceVariant,
                  fontSize: 12,
                ),
              ),
            ],
          ),
        ),
        const ThemeToggleButton(),
      ],
    );
  }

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
  }) {
    final colorScheme = Theme.of(context).colorScheme;
    final fill =
        Theme.of(context).inputDecorationTheme.fillColor ?? colorScheme.surface;
    return InputDecoration(
      labelText: label,
      hintText: hint,
      prefixIcon: AppIcon(name: icon, color: colorScheme.onSurface),
      suffixIcon: suffixIcon,
      filled: true,
      fillColor: fill,
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 16),
      border: _loginFieldBorder(colorScheme.outline),
      enabledBorder: _loginFieldBorder(colorScheme.outline),
      focusedBorder: _loginFieldBorder(colorScheme.primary, width: 2),
      errorBorder: _loginFieldBorder(colorScheme.error),
      focusedErrorBorder: _loginFieldBorder(colorScheme.error, width: 2),
    );
  }

  Widget _buildLoginPage(BuildContext context) => LayoutBuilder(
    builder: (context, constraints) {
      final keyboardOpen = MediaQuery.viewInsetsOf(context).bottom > 0;
      final compact = keyboardOpen || constraints.maxHeight < 700;
      final heroHeight = compact
          ? (constraints.maxWidth * .5).clamp(160.0, 192.0).toDouble()
          : (constraints.maxWidth * .68).clamp(232.0, 280.0).toDouble();
      return Scaffold(
        backgroundColor: Theme.of(context).scaffoldBackgroundColor,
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
                      child: _brandLockup(context),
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
    elevation: 0,
    color: Theme.of(context).colorScheme.surface,
    margin: EdgeInsets.zero,
    clipBehavior: Clip.antiAlias,
    shape: RoundedRectangleBorder(
      borderRadius: BorderRadius.circular(16),
      side: BorderSide(color: Theme.of(context).colorScheme.outlineVariant),
    ),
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
    final Widget activeScreen;
    if (restoring || !_splashDone) {
      activeScreen = AksesKelasSplashScreen(
        key: const ValueKey('splash'),
        onCompleted: () {
          if (mounted) {
            setState(() => _splashDone = true);
          }
        },
      );
    } else if (role != null) {
      if (role == 'student' && token != null) {
        activeScreen = StudentAccessibilityPresentation(
          key: const ValueKey('student-shell'),
          state: _accessibilityState,
          child: StudentShellPage(
            token: token!,
            user: authenticatedUser ?? const {},
            onLogout: signOut,
            onSessionInvalid: endSessionAfterAuthorizationFailure,
            client: widget.client,
            accessibilityState: _accessibilityState,
            initialDeepLink: widget.initialDeepLink,
          ),
        );
      } else if (role == 'teacher' && token != null) {
        activeScreen = TeacherWorkspacePage(
          key: const ValueKey('teacher-workspace'),
          apiBaseUrl: apiBaseUrl,
          token: token!,
          onLogout: signOut,
          client: widget.client,
        );
      } else if (role == 'admin' && token != null) {
        activeScreen = AdminWorkspacePage(
          key: const ValueKey('admin-workspace'),
          apiBaseUrl: apiBaseUrl,
          token: token!,
          user: authenticatedUser ?? const {},
          onLogout: signOut,
          onSessionInvalid: endSessionAfterAuthorizationFailure,
          client: widget.client,
        );
      } else {
        activeScreen = PopScope(
          key: ValueKey('role-$role'),
          canPop: false,
          child: Scaffold(
            body: SafeArea(
              child: Center(
                child: SingleChildScrollView(
                  padding: const EdgeInsets.all(24),
                  child: ConstrainedBox(
                    constraints: const BoxConstraints(maxWidth: 440),
                    child: Card(
                      elevation: 0,
                      color: AksesKelasColors.surface,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(16),
                        side: const BorderSide(color: AksesKelasColors.line),
                      ),
                      child: Padding(
                        padding: const EdgeInsets.all(28),
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            const AppIcon(
                              name: AppIconName.check,
                              color: AksesKelasColors.success,
                              size: 64,
                            ),
                            const SizedBox(height: 20),
                            Text(
                              'Autentikasi ${roleTitle(role!)} Berhasil',
                              textAlign: TextAlign.center,
                              style: const TextStyle(
                                fontSize: 22,
                                fontWeight: FontWeight.w700,
                                letterSpacing: -0.4,
                                color: AksesKelasColors.navy,
                              ),
                            ),
                            const SizedBox(height: 10),
                            const Text(
                              'Halaman sementara untuk memeriksa autentikasi.',
                              textAlign: TextAlign.center,
                              style: TextStyle(color: AksesKelasColors.muted),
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
    } else {
      activeScreen = KeyedSubtree(
        key: const ValueKey('login'),
        child: _buildLoginPage(context),
      );
    }

    return AnimatedSwitcher(
      duration: MediaQuery.disableAnimationsOf(context)
          ? Duration.zero
          : const Duration(milliseconds: 280),
      child: activeScreen,
    );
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
    this.onClass,
    this.onMaterials,
    this.onEvaluations,
    this.onAccessibility,
    this.onNotifications,
    this.customBottomBar,
    this.apiRoot = apiBaseUrl,
  });

  final String token;
  final Map<String, dynamic> user;
  final Future<void> Function() onLogout;
  final Future<void> Function()? onSessionInvalid;
  final http.Client? client;
  final StudentAccessibilityState? accessibilityState;
  final VoidCallback? onClass;
  final VoidCallback? onMaterials;
  final VoidCallback? onEvaluations;
  final VoidCallback? onAccessibility;
  final VoidCallback? onNotifications;
  final Widget? customBottomBar;
  final String apiRoot;

  @override
  State<StudentDashboardPage> createState() => _StudentDashboardPageState();
}

class _StudentDashboardPageState extends State<StudentDashboardPage> {
  Map<String, dynamic>? dashboard;
  Map<String, dynamic>? recommendationsData;
  String? error;
  bool loading = true;
  bool online = true;

  Uri get dashboardUri => Uri.parse('$_apiRoot/student/dashboard');

  Uri get illustrationUri {
    final root = widget.apiRoot
        .replaceFirst(RegExp(r'/api/?$'), '')
        .replaceFirst(RegExp(r'/+$'), '');
    return Uri.parse('$root/images/dashboard/student-mobile.png');
  }

  String get _apiRoot => widget.apiRoot.replaceFirst(RegExp(r'/+$'), '');

  Widget _withAccessibility(Widget child) {
    final state = widget.accessibilityState;
    return state == null
        ? child
        : StudentAccessibilityPresentation(state: state, child: child);
  }

  void _openAccessibilitySettings() {
    if (widget.onAccessibility != null) {
      widget.onAccessibility!();
      return;
    }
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
    if (widget.onClass != null) {
      widget.onClass!();
      return;
    }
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
    if (widget.onMaterials != null) {
      widget.onMaterials!();
      return;
    }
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
    if (widget.onEvaluations != null) {
      widget.onEvaluations!();
      return;
    }
    Navigator.of(context).push<void>(
      MaterialPageRoute(
        builder: (_) => _withAccessibility(
          StudentEvaluationsPage(
            token: widget.token,
            endpoint: Uri.parse('$_apiRoot/student/evaluations'),
            onSessionInvalid: widget.onSessionInvalid,
            onLogout: widget.onLogout,
            onHome: () =>
                Navigator.of(context).popUntil((route) => route.isFirst),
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
    unawaited(_loadRecommendations());
  }

  Future<void> _loadRecommendations() async {
    final client = widget.client ?? http.Client();
    try {
      final response = await client
          .get(
            Uri.parse('$_apiRoot/student/recommendations'),
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer ${widget.token}',
            },
          )
          .timeout(const Duration(seconds: 15));
      if (response.statusCode == 401 && widget.onSessionInvalid != null) {
        await widget.onSessionInvalid!();
        return;
      }
      if (response.statusCode != 200) return;
      final body = jsonDecode(response.body) as Map<String, dynamic>;
      if (mounted) {
        setState(
          () =>
              recommendationsData = body['data'] as Map<String, dynamic>? ?? {},
        );
      }
    } catch (_) {
      // Dashboard and material reading remain available when recommendations cannot load.
    } finally {
      if (widget.client == null) client.close();
    }
  }

  void _openRecommendations() {
    Navigator.of(context).push<void>(
      MaterialPageRoute(
        builder: (_) => StudentRecommendationsPage(
          token: widget.token,
          endpoint: Uri.parse('$_apiRoot/student/recommendations'),
          onSessionInvalid: widget.onSessionInvalid,
          client: widget.client,
          onOpenMaterial: (material) => _openMaterial(
            material,
            dashboard?['class'] as Map<String, dynamic>?,
          ),
        ),
      ),
    );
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
    final upcomingTasks =
        (dashboard?['upcoming_tasks']?['items'] as List? ?? [])
            .whereType<Map<String, dynamic>>()
            .toList();
    final recommendationSections =
        recommendationsData?['sections'] as Map? ?? {};
    final recommendations = <Map<String, dynamic>>[];
    final recommendationIds = <Object?>{};
    for (final key in const [
      'continue_learning',
      'recently_published',
      'recommended',
      'simplified',
      'bookmarked',
    ]) {
      for (final item
          in (recommendationSections[key] as List? ?? [])
              .whereType<Map<String, dynamic>>()) {
        if (recommendationIds.add(item['id'])) recommendations.add(item);
        if (recommendations.length == 3) break;
      }
      if (recommendations.length == 3) break;
    }
    final recentActivities =
        (dashboard?['recent_activities']?['items'] as List? ?? [])
            .whereType<Map<String, dynamic>>()
            .toList();
    final accessibilityState = StudentAccessibilityScope.maybeOf(context);
    final colorScheme = Theme.of(context).colorScheme;
    final schoolName =
        dashboard?['student']?['school_name'] as String? ??
        'Sekolah belum tersedia';
    return Scaffold(
      backgroundColor: Theme.of(context).scaffoldBackgroundColor,
      appBar: AppBar(
        backgroundColor:
            Theme.of(context).appBarTheme.backgroundColor ??
            colorScheme.surface,
        elevation: 0,
        scrolledUnderElevation: 0,
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1),
          child: Divider(
            height: 1,
            thickness: 1,
            color: AksesKelasColors.lineOf(context),
          ),
        ),
        title: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 30,
              height: 30,
              padding: const EdgeInsets.all(4),
              decoration: BoxDecoration(
                color: AksesKelasColors.brandSoftOf(context),
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: AksesKelasColors.lineOf(context)),
              ),
              child: Image.asset(
                'assets/images/logo/akseskelas-icon.png',
                fit: BoxFit.contain,
                errorBuilder: (context, error, stackTrace) => AppIcon(
                  name: AppIconName.book,
                  size: 16,
                  color: AksesKelasColors.brandOf(context),
                ),
              ),
            ),
            const SizedBox(width: 10),
            Text(
              'AksesKelas',
              style: TextStyle(
                fontSize: 17,
                fontWeight: FontWeight.w700,
                letterSpacing: -0.35,
                color: AksesKelasColors.navyOf(context),
              ),
            ),
          ],
        ),
        actions: [
          const ThemeToggleButton(),
          IconButton(
            onPressed: widget.onNotifications ?? () {},
            tooltip: widget.onNotifications != null
                ? 'Notifikasi'
                : 'Notifikasi belum tersedia',
            icon: AppIcon(
              name: AppIconName.notifications,
              color: AksesKelasColors.navyOf(context),
              size: 20,
            ),
          ),
          IconButton(
            onPressed: widget.onLogout,
            tooltip: 'Keluar',
            icon: AppIcon(
              name: AppIconName.logout,
              color: AksesKelasColors.mutedOf(context),
              size: 20,
            ),
          ),
          const SizedBox(width: 4),
        ],
      ),
      body: EditorialAnimatedCanvas(
        child: RefreshIndicator(
          onRefresh: loadDashboard,
          child: ListView(
          padding: const EdgeInsets.fromLTRB(18, 20, 18, 28),
          children: [
            Row(
              children: [
                Container(
                  width: 18,
                  height: 1.5,
                  color: AksesKelasColors.tealDarkOf(context),
                ),
                const SizedBox(width: 8),
                Text(
                  '01 / RUANG BELAJAR',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 1.2,
                    color: AksesKelasColors.tealDarkOf(context),
                    fontFeatures: const [FontFeature.tabularFigures()],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            Text(
              'Selamat datang,',
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w500,
                color: AksesKelasColors.mutedOf(context),
              ),
            ),
            const SizedBox(height: 2),
            Text(
              studentName,
              style: TextStyle(
                fontSize: 28,
                fontWeight: FontWeight.w700,
                height: 1.12,
                letterSpacing: -0.65,
                color: AksesKelasColors.navyOf(context),
              ),
            ),
            const SizedBox(height: 6),
            Text(
              schoolName,
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w500,
                color: AksesKelasColors.mutedOf(context),
              ),
            ),
            const SizedBox(height: 18),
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
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 20,
                  vertical: 28,
                ),
                decoration: BoxDecoration(
                  color: AksesKelasColors.surfaceOf(context),
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: AksesKelasColors.lineOf(context)),
                ),
                child: Row(
                  children: [
                    SizedBox(
                      width: 20,
                      height: 20,
                      child: CircularProgressIndicator(
                        strokeWidth: 2.2,
                        color: AksesKelasColors.brandOf(context),
                      ),
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Text(
                        'Memuat ruang belajar Anda…',
                        style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w500,
                          color: AksesKelasColors.mutedOf(context),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            if (!loading && error != null)
              _ErrorCard(message: error!, onRetry: loadDashboard),
            if (!loading && error == null) ...[
              EditorialFadeSlide(
                child: _MobileClassCard(
                  classInfo: classInfo,
                  illustration: illustrationUri,
                  onTap: _openClass,
                  onOpenMaterials: _openMaterials,
                ),
              ),
              const SizedBox(height: 26),
              const _EditorialSectionHeader(
                number: '02',
                title: 'Ringkasan Aktivitas',
              ),
              const SizedBox(height: 12),
              EditorialFadeSlide(
                delayMs: 80,
                child: _EditorialMetricGrid(
                items: [
                  _EditorialMetricItem(
                    icon: AppIconName.book,
                    label: 'MATERI',
                    value: value(metrics['materials_total']),
                    accent: AksesKelasColors.brandOf(context),
                    onTap: _openMaterials,
                  ),
                  _EditorialMetricItem(
                    icon: AppIconName.assignments,
                    label: 'TUGAS AKTIF',
                    value: value(metrics['active_tasks']),
                    accent: AksesKelasColors.navyOf(context),
                    onTap: _openEvaluations,
                  ),
                  _EditorialMetricItem(
                    icon: AppIconName.shield,
                    label: 'EVALUASI',
                    value: value(metrics['evaluations_total']),
                    accent: AksesKelasColors.tealDarkOf(context),
                    onTap: _openEvaluations,
                  ),
                  _EditorialMetricItem(
                    icon: AppIconName.progress,
                    label: 'PROGRES',
                    value: metrics['progress_percent'] == null
                        ? '—'
                        : '${metrics['progress_percent']}%',
                    accent: AksesKelasColors.brandOf(context),
                    onTap: _openClass,
                  ),
                ],
              ),
              ),
              const SizedBox(height: 26),
              const _EditorialSectionHeader(
                number: '03',
                title: 'Progres Belajar',
              ),
              const SizedBox(height: 12),
              _ProgressCard(metrics: metrics, value: value),
              const SizedBox(height: 26),
              _EditorialSectionHeader(
                number: '04',
                title: 'Tugas Mendatang',
                trailing: upcomingTasks.isEmpty
                    ? 'Kosong'
                    : '${upcomingTasks.length} aktif',
              ),
              const SizedBox(height: 12),
              if (upcomingTasks.isEmpty)
                const _EmptyCard(
                  icon: AppIconName.calendar,
                  text: 'Belum ada data tugas yang perlu dikerjakan.',
                )
              else
                _DashboardListCard(
                  items: [
                    for (var i = 0; i < upcomingTasks.length; i++)
                      _DashboardItemRow(
                        indexLabel: (i + 1).toString().padLeft(2, '0'),
                        eyebrow:
                            (upcomingTasks[i]['subject_name'] as String?) ??
                            'Mata pelajaran',
                        title:
                            (upcomingTasks[i]['title'] as String?) ??
                            'Evaluasi',
                        badge: switch (upcomingTasks[i]['status']) {
                          'in_progress' => 'Sedang dikerjakan',
                          'upcoming' => 'Akan datang',
                          _ => 'Bisa dikerjakan',
                        },
                        onTap: _openEvaluations,
                      ),
                  ],
                ),
              const SizedBox(height: 26),
              _EditorialSectionHeader(
                number: '05',
                title: 'Rekomendasi Belajar',
                actionLabel: 'Lihat semua',
                onAction: _openRecommendations,
              ),
              const SizedBox(height: 12),
              if (recommendations.isEmpty && recommendationsData == null)
                const _EmptyCard(
                  icon: AppIconName.sparkles,
                  text:
                      'Rekomendasi belum dapat dimuat. Tarik layar ke bawah untuk mencoba lagi.',
                )
              else if (recommendations.isEmpty)
                const _EmptyCard(
                  icon: AppIconName.sparkles,
                  text:
                      'Belum ada materi untuk disarankan pada kelas aktif Anda.',
                )
              else
                _DashboardListCard(
                  items: [
                    for (var i = 0; i < recommendations.length; i++)
                      _DashboardItemRow(
                        indexLabel: (i + 1).toString().padLeft(2, '0'),
                        eyebrow:
                            (recommendations[i]['subject_name'] as String?) ??
                            'Mata pelajaran',
                        title:
                            (recommendations[i]['title'] as String?) ??
                            'Materi',
                        badge:
                            (recommendations[i]['reason'] as String?) ??
                            'Materi kelas aktif',
                        onTap: () =>
                            _openMaterial(recommendations[i], classInfo),
                      ),
                  ],
                ),
              const SizedBox(height: 26),
              _EditorialSectionHeader(
                number: '06',
                title: 'Aktivitas Terbaru',
                trailing: recentActivities.isEmpty
                    ? 'Belum ada'
                    : '${recentActivities.length} catatan',
              ),
              const SizedBox(height: 12),
              if (recentActivities.isEmpty)
                const _EmptyCard(
                  icon: AppIconName.history,
                  text: 'Aktivitas pembelajaran belum tersedia.',
                )
              else
                _DashboardListCard(
                  items: [
                    for (var i = 0; i < recentActivities.length; i++)
                      _DashboardItemRow(
                        indexLabel: (i + 1).toString().padLeft(2, '0'),
                        eyebrow:
                            (recentActivities[i]['subject_name'] as String?) ??
                            'Mata pelajaran',
                        title:
                            (recentActivities[i]['title'] as String?) ??
                            'Aktivitas',
                        badge:
                            (recentActivities[i]['status_label'] as String?) ??
                            'Tercatat',
                      ),
                  ],
                ),
            ],
          ],
        ),
        ),
      ),
      bottomNavigationBar:
          widget.customBottomBar ??
          StudentNavigationBar(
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
  const _MobileClassCard({
    required this.classInfo,
    required this.illustration,
    this.onTap,
    this.onOpenMaterials,
  });

  final Map<String, dynamic>? classInfo;
  final Uri illustration;
  final VoidCallback? onTap;
  final VoidCallback? onOpenMaterials;

  @override
  Widget build(BuildContext context) {
    final isDark = AksesKelasColors.isDark(context);
    final surface = AksesKelasColors.surfaceOf(context);
    final paper = AksesKelasColors.paperOf(context);
    final line = AksesKelasColors.lineOf(context);
    final navy = AksesKelasColors.navyOf(context);
    final muted = AksesKelasColors.mutedOf(context);
    final brandSolid = AksesKelasColors.brandSolidOf(context);
    final tealDark = AksesKelasColors.tealDarkOf(context);
    final tealSoft = AksesKelasColors.tealSoftOf(context);
    final className = classInfo?['name'] as String? ?? 'Belum ada kelas aktif';
    final academicYear =
        classInfo?['academic_year'] as String? ?? 'Belum tersedia';
    final homeroom =
        (classInfo?['homeroom_teacher'] as String?) ?? 'Belum tersedia';

    return Container(
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(
        color: surface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: line),
        boxShadow: isDark
            ? const []
            : [
                BoxShadow(
                  color: AksesKelasColors.navy.withValues(alpha: 0.06),
                  blurRadius: 24,
                  offset: const Offset(0, 10),
                ),
              ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(18, 16, 18, 16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Text(
                      'KELAS AKTIF',
                      style: TextStyle(
                        fontSize: 10.5,
                        fontWeight: FontWeight.w700,
                        letterSpacing: 1.15,
                        color: tealDark,
                      ),
                    ),
                    const Spacer(),
                    if (classInfo != null)
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 9,
                          vertical: 4,
                        ),
                        decoration: BoxDecoration(
                          color: tealSoft,
                          borderRadius: BorderRadius.circular(99),
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Container(
                              width: 6,
                              height: 6,
                              decoration: BoxDecoration(
                                color: tealDark,
                                shape: BoxShape.circle,
                              ),
                            ),
                            const SizedBox(width: 5),
                            Text(
                              'Aktif',
                              style: TextStyle(
                                color: tealDark,
                                fontWeight: FontWeight.w700,
                                fontSize: 11,
                              ),
                            ),
                          ],
                        ),
                      ),
                  ],
                ),
                const SizedBox(height: 12),
                Row(
                  crossAxisAlignment: CrossAxisAlignment.center,
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            className,
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 26,
                              fontWeight: FontWeight.w700,
                              height: 1.1,
                              letterSpacing: -0.55,
                              color: navy,
                            ),
                          ),
                          const SizedBox(height: 6),
                          Text(
                            'Tahun ajaran $academicYear',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 12.5,
                              fontWeight: FontWeight.w500,
                              color: muted,
                              fontFeatures: const [
                                FontFeature.tabularFigures(),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 12),
                    Container(
                      width: 78,
                      height: 78,
                      clipBehavior: Clip.antiAlias,
                      decoration: BoxDecoration(
                        color: paper,
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: line),
                      ),
                      child: Image.network(
                        illustration.toString(),
                        fit: BoxFit.cover,
                        errorBuilder: (context, error, stackTrace) => Center(
                          child: AppIcon(
                            name: AppIconName.graduationCap,
                            size: 28,
                            color: AksesKelasColors.brandOf(context),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 16),
                Row(
                  children: [
                    Expanded(
                      child: FilledButton(
                        onPressed: onTap,
                        style: FilledButton.styleFrom(
                          backgroundColor: brandSolid,
                          foregroundColor: Colors.white,
                          minimumSize: const Size(0, 44),
                          padding: const EdgeInsets.symmetric(horizontal: 14),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10),
                          ),
                        ),
                        child: const Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Flexible(
                              child: Text(
                                'Lihat kelas',
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ),
                            SizedBox(width: 6),
                            AppIcon(
                              name: AppIconName.arrowRight,
                              size: 15,
                              color: Colors.white,
                            ),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: OutlinedButton(
                        onPressed: onOpenMaterials ?? onTap,
                        style: OutlinedButton.styleFrom(
                          foregroundColor: navy,
                          side: BorderSide(color: line),
                          minimumSize: const Size(0, 44),
                          padding: const EdgeInsets.symmetric(horizontal: 14),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10),
                          ),
                        ),
                        child: const Text(
                          'Buka materi',
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
          Container(
            decoration: BoxDecoration(
              color: paper.withValues(alpha: isDark ? 0.55 : 0.65),
              border: Border(top: BorderSide(color: line)),
            ),
            child: IntrinsicHeight(
              child: Row(
                children: [
                  Expanded(
                    child: Padding(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 16,
                        vertical: 12,
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Wali kelas',
                            style: TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.w500,
                              color: muted,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            homeroom,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 12.5,
                              fontWeight: FontWeight.w600,
                              color: navy,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                  VerticalDivider(width: 1, thickness: 1, color: line),
                  Expanded(
                    child: Padding(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 16,
                        vertical: 12,
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Tahun ajaran',
                            style: TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.w500,
                              color: muted,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            academicYear,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 12.5,
                              fontWeight: FontWeight.w600,
                              color: navy,
                              fontFeatures: const [
                                FontFeature.tabularFigures(),
                              ],
                            ),
                          ),
                        ],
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
  }
}

class _EditorialSectionHeader extends StatelessWidget {
  const _EditorialSectionHeader({
    required this.number,
    required this.title,
    this.trailing,
    this.actionLabel,
    this.onAction,
  });

  final String number;
  final String title;
  final String? trailing;
  final String? actionLabel;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    final tealDark = AksesKelasColors.tealDarkOf(context);
    final navy = AksesKelasColors.navyOf(context);
    final muted = AksesKelasColors.mutedOf(context);
    final brand = AksesKelasColors.brandOf(context);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Container(width: 14, height: 1.5, color: tealDark),
            const SizedBox(width: 7),
            Text(
              number,
              style: TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w700,
                letterSpacing: 1.1,
                color: tealDark,
                fontFeatures: const [FontFeature.tabularFigures()],
              ),
            ),
            const Spacer(),
            if (actionLabel != null && onAction != null)
              InkWell(
                onTap: onAction,
                borderRadius: BorderRadius.circular(8),
                child: Padding(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 4,
                    vertical: 2,
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(
                        actionLabel!,
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          color: brand,
                        ),
                      ),
                      const SizedBox(width: 4),
                      AppIcon(
                        name: AppIconName.arrowRight,
                        size: 14,
                        color: brand,
                      ),
                    ],
                  ),
                ),
              )
            else if (trailing != null)
              Text(
                trailing!,
                style: TextStyle(
                  fontSize: 11.5,
                  fontWeight: FontWeight.w600,
                  color: muted,
                  fontFeatures: const [FontFeature.tabularFigures()],
                ),
              ),
          ],
        ),
        const SizedBox(height: 5),
        Text(
          title,
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w700,
            letterSpacing: -0.35,
            color: navy,
          ),
        ),
      ],
    );
  }
}

class _EditorialMetricItem {
  const _EditorialMetricItem({
    required this.icon,
    required this.label,
    required this.value,
    required this.accent,
    this.onTap,
  });

  final AppIconName icon;
  final String label;
  final String value;
  final Color accent;
  final VoidCallback? onTap;
}

class _EditorialMetricGrid extends StatelessWidget {
  const _EditorialMetricGrid({required this.items});

  final List<_EditorialMetricItem> items;

  @override
  Widget build(BuildContext context) {
    final surface = AksesKelasColors.surfaceOf(context);
    final line = AksesKelasColors.lineOf(context);

    Widget buildCell(_EditorialMetricItem item) => Expanded(
      child: InkWell(
        onTap: item.onTap,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 14, 14, 14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(
                    child: Text(
                      item.label,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 10.5,
                        fontWeight: FontWeight.w700,
                        letterSpacing: 0.9,
                        color: AksesKelasColors.mutedOf(context),
                      ),
                    ),
                  ),
                  AppIcon(name: item.icon, size: 16, color: item.accent),
                ],
              ),
              const SizedBox(height: 12),
              Row(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  Expanded(
                    child: Text(
                      item.value,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 26,
                        fontWeight: FontWeight.w700,
                        height: 1.05,
                        letterSpacing: -0.5,
                        color: AksesKelasColors.navyOf(context),
                        fontFeatures: const [FontFeature.tabularFigures()],
                      ),
                    ),
                  ),
                  AppIcon(
                    name: AppIconName.arrowRight,
                    size: 14,
                    color: AksesKelasColors.mutedOf(context),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );

    return Container(
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(
        color: surface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: line),
      ),
      child: Material(
        color: Colors.transparent,
        child: Column(
          children: [
            IntrinsicHeight(
              child: Row(
                children: [
                  buildCell(items[0]),
                  VerticalDivider(width: 1, thickness: 1, color: line),
                  buildCell(items[1]),
                ],
              ),
            ),
            Divider(height: 1, thickness: 1, color: line),
            IntrinsicHeight(
              child: Row(
                children: [
                  buildCell(items[2]),
                  VerticalDivider(width: 1, thickness: 1, color: line),
                  buildCell(items[3]),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _DashboardListCard extends StatelessWidget {
  const _DashboardListCard({required this.items});
  final List<_DashboardItemRow> items;

  @override
  Widget build(BuildContext context) {
    final line = AksesKelasColors.lineOf(context);
    return Container(
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(
        color: AksesKelasColors.surfaceOf(context),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: line),
      ),
      child: Material(
        color: Colors.transparent,
        child: Column(
          children: [
            for (var i = 0; i < items.length; i++) ...[
              items[i],
              if (i < items.length - 1)
                Divider(height: 1, thickness: 1, color: line),
            ],
          ],
        ),
      ),
    );
  }
}

class _DashboardItemRow extends StatelessWidget {
  const _DashboardItemRow({
    required this.indexLabel,
    required this.eyebrow,
    required this.title,
    required this.badge,
    this.onTap,
  });

  final String indexLabel;
  final String eyebrow;
  final String title;
  final String badge;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) => InkWell(
    onTap: onTap,
    child: Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.only(top: 1),
            child: Text(
              indexLabel,
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w700,
                color: AksesKelasColors.tealDarkOf(context),
                fontFeatures: const [FontFeature.tabularFigures()],
              ),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  eyebrow.toUpperCase(),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 0.8,
                    color: AksesKelasColors.mutedOf(context),
                  ),
                ),
                const SizedBox(height: 3),
                Text(
                  title,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w600,
                    height: 1.3,
                    color: AksesKelasColors.navyOf(context),
                  ),
                ),
                const SizedBox(height: 8),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 8,
                    vertical: 3,
                  ),
                  decoration: BoxDecoration(
                    color: AksesKelasColors.brandSoftOf(context),
                    borderRadius: BorderRadius.circular(6),
                  ),
                  child: Text(
                    badge,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontSize: 10.5,
                      fontWeight: FontWeight.w600,
                      color: AksesKelasColors.brandOf(context),
                    ),
                  ),
                ),
              ],
            ),
          ),
          if (onTap != null) ...[
            const SizedBox(width: 8),
            Padding(
              padding: const EdgeInsets.only(top: 10),
              child: AppIcon(
                name: AppIconName.arrowRight,
                size: 16,
                color: AksesKelasColors.mutedOf(context),
              ),
            ),
          ],
        ],
      ),
    ),
  );
}

class _ProgressCard extends StatelessWidget {
  const _ProgressCard({required this.metrics, required this.value});
  final Map<String, dynamic> metrics;
  final String Function(dynamic) value;

  @override
  Widget build(BuildContext context) {
    final rawPercent = metrics['progress_percent'];
    final ratio = rawPercent is num
        ? (rawPercent.toDouble() / 100).clamp(0.0, 1.0)
        : 0.0;
    final percentText = rawPercent == null ? '—' : '$rawPercent%';
    final line = AksesKelasColors.lineOf(context);
    final navy = AksesKelasColors.navyOf(context);
    final muted = AksesKelasColors.mutedOf(context);

    Widget statColumn(String label, String statValue) => Expanded(
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              statValue,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.w700,
                color: navy,
                fontFeatures: const [FontFeature.tabularFigures()],
              ),
            ),
            const SizedBox(height: 2),
            Text(
              label,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                fontSize: 10.5,
                height: 1.25,
                fontWeight: FontWeight.w500,
                color: muted,
              ),
            ),
          ],
        ),
      ),
    );

    return Container(
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(
        color: AksesKelasColors.surfaceOf(context),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: line),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(18, 16, 18, 16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.baseline,
                  textBaseline: TextBaseline.alphabetic,
                  children: [
                    Text(
                      percentText,
                      style: TextStyle(
                        fontSize: 32,
                        fontWeight: FontWeight.w700,
                        letterSpacing: -0.8,
                        color: navy,
                        fontFeatures: const [FontFeature.tabularFigures()],
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        'Penyelesaian kelas',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: 12.5,
                          fontWeight: FontWeight.w500,
                          color: muted,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                ClipRRect(
                  borderRadius: BorderRadius.circular(99),
                  child: LinearProgressIndicator(
                    value: ratio,
                    minHeight: 8,
                    backgroundColor: AksesKelasColors.brandSoftOf(context),
                    color: AksesKelasColors.brandSolidOf(context),
                  ),
                ),
              ],
            ),
          ),
          Divider(height: 1, thickness: 1, color: line),
          IntrinsicHeight(
            child: Row(
              children: [
                statColumn('Materi tersedia', value(metrics['materials_total'])),
                VerticalDivider(width: 1, thickness: 1, color: line),
                statColumn('Tugas selesai', value(metrics['tasks_completed'])),
                VerticalDivider(width: 1, thickness: 1, color: line),
                statColumn(
                  'Evaluasi selesai',
                  value(metrics['evaluations_completed']),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _EmptyCard extends StatelessWidget {
  const _EmptyCard({required this.icon, required this.text});
  final AppIconName icon;
  final String text;
  @override
  Widget build(BuildContext context) => Container(
    width: double.infinity,
    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
    decoration: BoxDecoration(
      color: AksesKelasColors.surfaceOf(context),
      borderRadius: BorderRadius.circular(14),
      border: Border.all(color: AksesKelasColors.lineOf(context)),
    ),
    child: Row(
      children: [
        Container(
          width: 34,
          height: 34,
          decoration: BoxDecoration(
            color: AksesKelasColors.brandSoftOf(context),
            borderRadius: BorderRadius.circular(9),
          ),
          child: Center(
            child: AppIcon(
              name: icon,
              size: 17,
              color: AksesKelasColors.brandOf(context),
            ),
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Text(
            text,
            style: TextStyle(
              color: AksesKelasColors.mutedOf(context),
              fontSize: 12.5,
              height: 1.45,
            ),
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
  Widget build(BuildContext context) => Container(
    width: double.infinity,
    padding: const EdgeInsets.all(20),
    decoration: BoxDecoration(
      color: AksesKelasColors.surfaceOf(context),
      borderRadius: BorderRadius.circular(16),
      border: Border.all(color: AksesKelasColors.errorBorderOf(context)),
    ),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Container(
          width: 40,
          height: 40,
          decoration: BoxDecoration(
            color: AksesKelasColors.errorSurfaceOf(context),
            borderRadius: BorderRadius.circular(10),
          ),
          child: Center(
            child: AppIcon(
              name: AppIconName.cloudOff,
              color: AksesKelasColors.errorTextOf(context),
              size: 20,
            ),
          ),
        ),
        const SizedBox(height: 12),
        Text(
          'Dashboard belum dapat dimuat',
          style: TextStyle(
            fontSize: 16,
            fontWeight: FontWeight.w700,
            color: AksesKelasColors.navyOf(context),
          ),
        ),
        const SizedBox(height: 4),
        Text(
          message,
          style: TextStyle(
            fontSize: 13,
            height: 1.5,
            color: AksesKelasColors.mutedOf(context),
          ),
        ),
        const SizedBox(height: 14),
        FilledButton.icon(
          onPressed: onRetry,
          icon: const AppIcon(name: AppIconName.refresh, size: 16),
          label: const Text('Coba lagi'),
        ),
      ],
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
      color: AksesKelasColors.warningSoftOf(context),
      borderRadius: BorderRadius.circular(10),
    ),
    child: Row(
      children: [
        AppIcon(
          name: icon,
          size: 16,
          color: AksesKelasColors.warningOf(context),
        ),
        const SizedBox(width: 7),
        Expanded(
          child: Text(
            text,
            style: TextStyle(
              fontSize: 11,
              color: AksesKelasColors.warningOf(context),
            ),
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
