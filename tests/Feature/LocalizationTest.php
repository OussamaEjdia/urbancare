<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Models\User;
use App\Support\CatalogText;
use App\Support\Locales;
use App\Support\NotificationText;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    public function test_public_pages_switch_language_and_keep_it_on_navigation(): void
    {
        $labels = ['fr' => 'Carte du Maroc', 'en' => 'Map of Morocco', 'ar' => 'خريطة المغرب'];

        foreach (Locales::codes() as $locale) {
            $this->get(route('locale.switch', $locale))->assertRedirect();
            foreach (['home', 'public.about', 'public.map', 'public.reports.index', 'login', 'register', 'password.request'] as $route) {
                $response = $this->get(route($route))->assertOk();
                $response->assertSee('lang="'.$locale.'"', false);
                $response->assertSee('dir="'.($locale === 'ar' ? 'rtl' : 'ltr').'"', false);
                $response->assertSee($labels[$locale]);
            }
            $this->assertSame($locale, session('locale'));
        }
    }

    public function test_all_workspaces_and_profiles_use_the_selected_language(): void
    {
        $roles = [
            'admin' => ['admin.dashboard', 'admin.users.index', 'admin.ratings.index', 'admin.reports.index', 'admin.reports.map', 'admin.categories.index', 'admin.departments.index', 'admin.locations.index', 'admin.exports.index', 'admin.settings.index'],
            'agent' => ['agent.dashboard', 'agent.reports.index', 'agent.reports.history'],
            'declarant' => ['citizen.dashboard', 'citizen.reports.index', 'citizen.reports.create'],
        ];
        $dashboard = ['fr' => 'Tableau de bord', 'en' => 'Dashboard', 'ar' => 'لوحة التحكم'];

        foreach ($roles as $role => $routes) {
            $user = User::factory()->{$role}()->create();
            $this->actingAs($user);
            foreach (Locales::codes() as $locale) {
                $this->get(route('locale.switch', $locale))->assertRedirect();
                $this->assertDatabaseHas('users', ['id' => $user->id, 'locale' => $locale]);
                foreach ([...$routes, 'profile.edit', 'notifications.index'] as $route) {
                    $this->get(route($route))->assertOk()
                        ->assertSee('lang="'.$locale.'"', false)
                        ->assertSee('dir="'.($locale === 'ar' ? 'rtl' : 'ltr').'"', false)
                        ->assertSee($dashboard[$locale]);
                }
            }
        }
    }

    public function test_validation_and_dynamic_labels_follow_the_locale(): void
    {
        $required = ['fr' => 'adresse e-mail', 'en' => 'email address', 'ar' => 'البريد الإلكتروني'];
        $statuses = ['fr' => 'En cours', 'en' => 'In progress', 'ar' => 'قيد المعالجة'];

        foreach (Locales::codes() as $locale) {
            $this->get(route('locale.switch', $locale));
            $this->post(route('login'), [])->assertSessionHasErrors('email');
            $this->assertStringContainsString($required[$locale], session('errors')->first('email'));
            $this->assertSame($statuses[$locale], ReportStatus::IN_PROGRESS->label());
            $this->assertSame([
                'fr' => 'Signalisation routière',
                'en' => 'Road signage',
                'ar' => 'التشوير الطرقي',
            ][$locale], CatalogText::label('Signalisation routière'));
            $this->assertSame('Custom department', CatalogText::label('Custom department'));
        }
    }

    public function test_stored_notifications_are_rendered_in_the_current_language(): void
    {
        app()->setLocale('ar');
        $text = NotificationText::forDisplay([
            'type' => 'report_status', 'status' => 'VALIDATED',
            'reference' => 'URB-123', 'title' => 'Original citizen title',
        ]);
        $this->assertStringContainsString('تم التحقق', $text['subject']);
        $this->assertStringContainsString('URB-123', $text['message']);
        $this->assertStringContainsString('تحققت الإدارة', $text['message']);
    }
}
