<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\AuditLog;
use App\Models\City;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function showRegistrationForm(): View
    {
        $cities = City::query()->active()->orderBy('name')->get();
        $registrationEnabled = SystemSetting::isEnabled('allow_public_registration');

        return view('auth.register', compact('cities', 'registrationEnabled'));
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'phone' => $data['phone'] ?? null,
            'city_id' => $data['city_id'] ?? null,
            'address' => $data['address'] ?? null,
            'password' => Hash::make($data['password']),
            'role' => UserRole::DECLARANT->value,
            'locale' => 'fr',
            'is_active' => true,
        ]);

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        AuditLog::record('auth.register', $user, [], $user, $request);

        return redirect()
            ->route('citizen.dashboard')
            ->with('success', __('Bienvenue sur UrbanCare ! Votre compte citoyen a été créé.'));
    }
}
