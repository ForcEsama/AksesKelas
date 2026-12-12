import 'package:material_ui/material_ui.dart';

import 'app_icon.dart';
import 'app_theme.dart';
import 'teacher_workspace_api.dart';

class TeacherAdministratorTransferPage extends StatefulWidget {
  const TeacherAdministratorTransferPage({
    super.key,
    required this.api,
    required this.onSessionInvalid,
  });

  final TeacherWorkspaceApi api;
  final VoidCallback onSessionInvalid;

  @override
  State<TeacherAdministratorTransferPage> createState() =>
      _TeacherAdministratorTransferPageState();
}

class _TeacherAdministratorTransferPageState
    extends State<TeacherAdministratorTransferPage> {
  late Future<Map<String, dynamic>> _future = _load();
  bool _busy = false;

  Future<Map<String, dynamic>> _load() async {
    try {
      return await widget.api.request('GET', 'administrator-transfers');
    } on TeacherSessionExpired {
      widget.onSessionInvalid();
      rethrow;
    }
  }

  Future<void> _refresh() async {
    setState(() => _future = _load());
    await _future;
  }

  Future<Map<String, String>?> _credentials({required bool withCode}) async {
    final password = TextEditingController();
    final code = TextEditingController();
    final result = await showDialog<Map<String, String>>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(withCode ? 'Verifikasi Guru' : 'Siapkan MFA'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(
              controller: password,
              obscureText: true,
              autofillHints: const [AutofillHints.password],
              decoration: const InputDecoration(labelText: 'Kata sandi'),
            ),
            if (withCode) ...[
              const SizedBox(height: 12),
              TextField(
                controller: code,
                keyboardType: TextInputType.number,
                autofillHints: const [AutofillHints.oneTimeCode],
                decoration: const InputDecoration(
                  labelText: 'Kode authenticator terbaru',
                ),
              ),
            ],
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () {
              if (password.text.isEmpty || (withCode && code.text.length < 6)) {
                return;
              }
              Navigator.pop(dialogContext, {
                'password': password.text,
                if (withCode) 'code': code.text,
              });
            },
            child: const Text('Lanjutkan'),
          ),
        ],
      ),
    );
    await Future<void>.delayed(const Duration(milliseconds: 250));
    password.clear();
    code.clear();
    password.dispose();
    code.dispose();
    return result;
  }

  Future<void> _beginEnrollment(int transferId) async {
    final credentials = await _credentials(withCode: false);
    if (credentials == null) return;
    setState(() => _busy = true);
    try {
      final enrollment = await widget.api.request(
        'POST',
        'administrator-transfers/$transferId/mfa/enrollment',
        body: credentials,
      );
      credentials.clear();
      await _confirmEnrollment(transferId, enrollment);
    } on TeacherSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showError(error);
    } finally {
      credentials.clear();
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _confirmEnrollment(
    int transferId,
    Map<String, dynamic> enrollment,
  ) async {
    final password = TextEditingController();
    final code = TextEditingController();
    final credentials = await showDialog<Map<String, String>>(
      context: context,
      barrierDismissible: false,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Hubungkan authenticator'),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'Masukkan secret ini secara manual ke aplikasi authenticator. Secret hanya tersedia selama sesi ini.',
              ),
              const SizedBox(height: 12),
              SelectableText(
                enrollment['secret']?.toString() ?? '',
                style: Theme.of(context).textTheme.titleMedium
                    ?.copyWith(fontFamily: 'monospace'),
              ),
              const SizedBox(height: 16),
              TextField(
                controller: password,
                obscureText: true,
                decoration: const InputDecoration(labelText: 'Kata sandi'),
              ),
              TextField(
                controller: code,
                keyboardType: TextInputType.number,
                decoration: const InputDecoration(
                  labelText: 'Kode authenticator',
                ),
              ),
            ],
          ),
        ),
        actions: [
          FilledButton(
            onPressed: () {
              if (password.text.isEmpty || code.text.length < 6) return;
              Navigator.pop(dialogContext, {
                'password': password.text,
                'code': code.text,
              });
            },
            child: const Text('Aktifkan MFA'),
          ),
        ],
      ),
    );
    await Future<void>.delayed(const Duration(milliseconds: 250));
    password.clear();
    code.clear();
    password.dispose();
    code.dispose();
    if (credentials == null) return;
    try {
      final result = await widget.api.request(
        'POST',
        'administrator-transfers/$transferId/mfa/enrollment/confirm',
        body: credentials,
      );
      credentials.clear();
      await _showRecoveryCodes(result['recovery_codes'] as List? ?? const []);
      if (mounted) await _refresh();
    } on TeacherSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showError(error);
    } finally {
      credentials.clear();
    }
  }

  Future<void> _showRecoveryCodes(List codes) async {
    var saved = false;
    await showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (dialogContext) => StatefulBuilder(
        builder: (context, update) => AlertDialog(
          title: const Text('Simpan recovery code'),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Kode hanya tampil sekali. Simpan di tempat aman dan jangan bagikan.',
                ),
                const SizedBox(height: 12),
                SelectableText(codes.map((item) => '$item').join('\n')),
                CheckboxListTile(
                  contentPadding: EdgeInsets.zero,
                  value: saved,
                  onChanged: (value) => update(() => saved = value ?? false),
                  title: const Text('Saya sudah menyimpan kode dengan aman.'),
                ),
              ],
            ),
          ),
          actions: [
            FilledButton(
              onPressed: saved ? () => Navigator.pop(dialogContext) : null,
              child: const Text('Lanjutkan'),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _accept(int transferId) async {
    final credentials = await _credentials(withCode: true);
    if (!mounted || credentials == null) return;
    final accepted = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Terima undangan?'),
        content: const Text(
          'Penerimaan ini belum mengubah role. Administrator masih harus menyelesaikan konfirmasi akhir.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, false),
            child: const Text('Kembali'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(dialogContext, true),
            child: const Text('Saya menerima'),
          ),
        ],
      ),
    );
    if (accepted != true) {
      credentials.clear();
      return;
    }
    setState(() => _busy = true);
    try {
      await widget.api.request(
        'POST',
        'administrator-transfers/$transferId/accept',
        body: {...credentials, 'accepted': true},
      );
      _showMessage(
        'Undangan diterima. Role Anda tetap Guru sampai konfirmasi Administrator.',
      );
      await _refresh();
    } on TeacherSessionExpired {
      widget.onSessionInvalid();
    } catch (error) {
      _showError(error);
    } finally {
      credentials.clear();
      if (mounted) setState(() => _busy = false);
    }
  }

  void _showError(Object error) {
    if (!mounted) return;
    ScaffoldMessenger.of(context)
        .showSnackBar(SnackBar(content: Text(error.toString())));
  }

  void _showMessage(String message) {
    if (!mounted) return;
    ScaffoldMessenger.of(context)
        .showSnackBar(SnackBar(content: Text(message)));
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: const Text('Pengalihan Administrator'),
      actions: [
        IconButton(
          tooltip: 'Muat ulang',
          onPressed: _busy ? null : _refresh,
          icon: const AppIcon(name: AppIconName.refresh),
        ),
      ],
    ),
    body: SafeArea(
      child: FutureBuilder<Map<String, dynamic>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState != ConnectionState.done) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Text('Permintaan belum dapat dimuat.'),
                    const SizedBox(height: 12),
                    FilledButton(
                      onPressed: _refresh,
                      child: const Text('Coba lagi'),
                    ),
                  ],
                ),
              ),
            );
          }
          final items = teacherItems(snapshot.data?['items']);
          if (items.isEmpty) {
            return const Center(
              child: Padding(
                padding: EdgeInsets.all(24),
                child: Text(
                  'Tidak ada undangan pengalihan administrator untuk akun ini.',
                ),
              ),
            );
          }
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Text(
                'Tinjau undangan yang ditujukan kepada akun Guru Anda. Role belum berubah sebelum semua langkah selesai.',
                style: Theme.of(context).textTheme.bodyLarge,
              ),
              const SizedBox(height: 12),
              for (final item in items)
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          item['school']?.toString() ?? 'Sekolah yang sama',
                          style: Theme.of(context).textTheme.titleMedium
                              ?.copyWith(
                                color: AksesKelasColors.navyOf(context),
                                fontWeight: FontWeight.w700,
                              ),
                        ),
                        const SizedBox(height: 6),
                        Text(
                          'Dari ${item['initiator'] ?? 'Administrator'} · Status ${item['status'] ?? '-'}',
                        ),
                        Text('Berlaku sampai ${item['expires_at'] ?? '-'}'),
                        const SizedBox(height: 8),
                        Text('${item['reason'] ?? ''}'),
                        const SizedBox(height: 12),
                        if (item['mfa_ready'] == true)
                          FilledButton(
                            onPressed: _busy
                                ? null
                                : () => _accept(int.parse('${item['id']}')),
                            child: const Text('Terima undangan'),
                          )
                        else
                          OutlinedButton(
                            onPressed: _busy
                                ? null
                                : () => _beginEnrollment(
                                    int.parse('${item['id']}'),
                                  ),
                            child: const Text('Siapkan MFA'),
                          ),
                      ],
                    ),
                  ),
                ),
            ],
          );
        },
      ),
    ),
  );
}
