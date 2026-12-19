<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $identifier = Str::lower($request->string('email')->toString());
        $field = str_contains($identifier, '@') ? 'email' : 'username';
        $credentials = [$field => $identifier, 'password' => $request->input('password')];
        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => __('auth.failed')]);
        }

        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('Votre compte est actuellement désactivé. Contactez l’administration.')]);
        }

        $request->session()->regenerate();

        AuditLog::record('auth.login', $user, ['role' => $user->role?->value], $user, $request);

        if ($user->password_change_required) {
            return redirect()->route('profile.edit');
        }

        return redirect()->intended(route($user->role->dashboardRoute()));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            AuditLog::record('auth.logout', $user, [], $user, $request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', __('Vous avez été déconnecté avec succès.'));
    }
}
