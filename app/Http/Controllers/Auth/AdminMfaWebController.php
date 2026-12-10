<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AdminMfaService;
use App\Services\AdminSecurityReadiness;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class AdminMfaWebController extends Controller
{
    public function show(Request $request, AdminMfaService $mfa, AdminSecurityReadiness $securityReadiness): Response|RedirectResponse
    {
        if (! $securityReadiness->isAvailable()) {
            return redirect()->route('login')->withErrors([
                'credentials' => 'Layanan keamanan administrator belum siap. Silakan coba kembali nanti.',
            ]);
        }

        $challenge = $request->session()->get('admin_mfa_challenge');
        if (! is_string($challenge)) {
            return redirect()->route('login');
        }

        try {
            $enrollment = $mfa->beginEnrollment($challenge, 'web');
        } catch (HttpExceptionInterface) {
            $enrollment = null;
        }

        return response()
            ->view('auth.admin-mfa', [
                'enrollment' => $enrollment,
                'recoveryCodes' => $request->session()->pull('admin_mfa_recovery_codes', []),
            ])
            ->header('Cache-Control', 'no-store, private');
    }

    public function verify(Request $request, AdminMfaService $mfa, AdminSecurityReadiness $securityReadiness): RedirectResponse|View
    {
        if (! $securityReadiness->isAvailable()) {
            $request->session()->forget(['admin_mfa_challenge', 'admin_mfa_remember']);

            return redirect()->route('login')->withErrors([
                'credentials' => 'Layanan keamanan administrator belum siap. Silakan coba kembali nanti.',
            ]);
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'min:6', 'max:32'],
        ]);
        $challenge = $request->session()->get('admin_mfa_challenge');
        abort_unless(is_string($challenge), 401);

        try {
            $result = $mfa->verifyChallenge($challenge, $data['code'], 'web');
        } catch (HttpExceptionInterface $exception) {
            return back()->withErrors(['code' => $exception->getMessage()]);
        }

        Auth::login($result['user'], (bool) $request->session()->pull('admin_mfa_remember', false));
        $request->session()->forget('admin_mfa_challenge');
        $request->session()->regenerate();
        $mfa->registerVerifiedCredential($result['user'], 'web_session', $request->session()->getId());

        if ($result['recovery_codes'] !== []) {
            return response()
                ->view('auth.admin-mfa-recovery-codes', ['codes' => $result['recovery_codes']])
                ->header('Cache-Control', 'no-store, private');
        }

        return redirect()->route('admin.dashboard')->header('Cache-Control', 'no-store, private');
    }
}
