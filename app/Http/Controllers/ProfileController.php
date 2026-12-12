<?php

namespace App\Http\Controllers;

use App\Models\City;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->load(['city', 'department']);
        $cities = City::query()->active()->orderBy('name')->get();

        return view('profile.edit', compact('user', 'cities'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'address' => ['nullable', 'string', 'max:255'],
            'locale' => ['nullable', Rule::in(['fr', 'ar'])],
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => mb_strtolower($validated['email']),
            'phone' => $validated['phone'] ?? null,
            'city_id' => $validated['city_id'] ?? null,
            'address' => $validated['address'] ?? null,
            'locale' => $validated['locale'] ?? $user->locale ?? 'fr',
        ]);

        if (! empty($validated['locale'])) {
            $request->session()->put('locale', $validated['locale']);
        }

        return back()->with('success', 'Votre profil a été mis à jour avec succès.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        $temporary = $user->password_change_required;
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => [
                'required', 'confirmed', Password::min(8)->letters()->numbers(),
                Rule::when($temporary, ['different:current_password']),
            ],
        ]);

        $user->password = Hash::make($validated['password']);
        if ($temporary) {
            $user->password_change_required = false;
            $user->setRememberToken(Str::random(60));
        }
        $user->save();

        $redirect = $temporary
            ? redirect()->intended(route($user->role->dashboardRoute()))
            : back();

        return $redirect->with('success', 'Votre mot de passe a été modifié avec succès.');
    }
}
