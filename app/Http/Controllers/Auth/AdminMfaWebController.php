<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AdminMfaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class AdminMfaWebController extends Controller
{
    public function show(Request $request, AdminMfaService $mfa): Response|RedirectResponse
    {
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

    public function verify(Request $request, AdminMfaService $mfa): RedirectResponse|View
    {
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
