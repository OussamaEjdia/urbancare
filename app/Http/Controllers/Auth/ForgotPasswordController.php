<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    public function showLinkRequestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        try {
            $status = Password::sendResetLink($request->only('email'));
        } catch (\Throwable $e) {
            Log::error('Échec d’envoi du lien de réinitialisation : '.$e->getMessage());

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => __('Impossible d’envoyer l’e-mail de réinitialisation. Vérifiez la configuration SMTP.'),
                ]);
        }

        if ($status === Password::RESET_LINK_SENT) {
            $note = config('mail.default') === 'log'
                ? __(' (Mode développement : le lien a été enregistré dans storage/logs/laravel.log).')
                : '';

            return back()->with('status', __($status).$note);
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => __($status)]);
    }
}
