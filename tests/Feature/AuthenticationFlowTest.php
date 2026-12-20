<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use App\Models\User;
use Tests\TestCase;

class AuthenticationFlowTest extends TestCase
{
    public function test_registration_and_login_keep_the_existing_session_and_route_flow(): void
    {
        SystemSetting::setValue('allow_public_registration', true, 'security', 'boolean');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-auth-switch-root', false)
            ->assertSee('data-auth-switch', false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('data-auth-switch-root', false)
            ->assertSee('data-auth-switch', false);

        $password = 'UrbanCare2026';
        $email = 'glass-auth@example.test';

        $this->post(route('register'), [
            'name' => 'Glass Auth Citizen',
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertRedirect(route('citizen.dashboard'));

        $user = User::query()->where('email', $email)->firstOrFail();
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();

        $this->post(route('login'), [
            'email' => $email,
            'password' => $password,
        ])->assertRedirect(route('citizen.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_login_still_returns_the_existing_field_error(): void
    {
        $this->from(route('login'))
            ->post(route('login'), [
                'email' => 'missing@example.test',
                'password' => 'WrongPassword1',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
    }
}
