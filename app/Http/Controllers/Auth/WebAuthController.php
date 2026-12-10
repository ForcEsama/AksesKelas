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

class WebAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('auth.success');
        }

        return view('auth.login');
    }

    public function login(Request $request, AdminMfaService $mfa, AdminSecurityReadiness $securityReadiness): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'credentials' => 'Email atau kata sandi tidak sesuai.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();
        $user = $request->user();

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'credentials' => 'Akun tidak aktif. Hubungi administrator sekolah.',
            ])->onlyInput('email');
        }

        if (! $user->activeRole()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'credentials' => 'Role akun tidak valid. Hubungi administrator.',
            ])->onlyInput('email');
        }

        if ($user->hasRole('admin')) {
            if (! $securityReadiness->isAvailable()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'credentials' => 'Login administrator sementara tidak tersedia karena skema keamanan belum siap.',
                ])->onlyInput('email');
            }

            $challenge = $mfa->issueChallenge($user, 'web');
            $remember = $request->boolean('remember');
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put([
                'admin_mfa_challenge' => $challenge['challenge_id'],
                'admin_mfa_remember' => $remember,
            ]);

            return redirect()->route('admin.mfa.show');
        }

        $request->session()->flash('ak_play_intro', true);

        return redirect()->route('auth.success');
    }

    public function success(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        $role = $user->activeRole()?->slug;

        if (! $role) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'credentials' => 'Role akun tidak valid. Hubungi administrator.',
            ]);
        }

        if ($request->session()->has('ak_play_intro')) {
            $request->session()->keep(['ak_play_intro']);
        }

        if ($role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if ($role === 'student') {
            return redirect()->route('student.dashboard');
        }

        if ($role === 'teacher') {
            return redirect()->route('teacher.dashboard');
        }

        $response = response()->view('auth.success', [
            'user' => $user,
            'role' => $role,
            'roleLabel' => match ($role) {
                'admin' => 'Admin',
                'teacher' => 'Guru',
                'student' => 'Siswa',
            },
        ]);

        return $response->header('Cache-Control', 'no-store, private');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Anda telah keluar dari AksesKelas.');
    }
}
