<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Models\AgentRating;
use App\Models\Category;
use App\Models\City;
use App\Models\Department;
use App\Models\Neighborhood;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ReportResolvedNotification;
use App\Services\AgentRatingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AgentRatingTest extends TestCase
{
    private function location(): array
    {
        $department = Department::create(['name' => 'Voirie', 'slug' => 'voirie', 'code' => 'VR']);
        $city = City::create(['name' => 'Rabat', 'slug' => 'rabat', 'region' => 'Rabat',
            'latitude' => 34, 'longitude' => -6.8, 'is_active' => true]);
        $neighborhood = Neighborhood::create([
            'city_id' => $city->id, 'name' => 'Agdal', 'slug' => 'agdal',
            'latitude' => 34, 'longitude' => -6.8, 'is_active' => true,
        ]);
        $category = Category::create([
            'name' => 'Route', 'slug' => 'route', 'default_department_id' => $department->id, 'is_active' => true,
        ]);

        return [$department, $neighborhood, $category];
    }

    private function scores(int $score = 4): array
    {
        return array_fill_keys(array_keys(AgentRating::CRITERIA), $score) + ['comment' => 'Intervention efficace.'];
    }

    public function test_resolved_report_rating_lifecycle_and_moderation(): void
    {
        Mail::fake();
        Storage::fake('report-photos');
        [$department, $neighborhood, $category] = $this->location();
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Agent Test', 'email' => 'agent@example.test', 'role' => 'agent',
            'department_id' => $department->id, 'password' => 'Example123',
            'password_confirmation' => 'Example123', 'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $agent = User::where('email', 'agent@example.test')->firstOrFail();
        $citizen = User::factory()->declarant()->create(['name' => 'Citizen Private']);
        $other = User::factory()->declarant()->create();

        $this->actingAs($citizen)->post(route('citizen.reports.store'), [
            'title' => 'Route à réparer', 'description' => 'Une dégradation de la chaussée gêne la circulation.',
            'category_id' => $category->id, 'neighborhood_id' => $neighborhood->id,
            'address' => 'Agdal Rabat', 'latitude' => 34, 'longitude' => -6.8,
        ])->assertSessionHasNoErrors();
        $report = Report::where('reporter_id', $citizen->id)->firstOrFail();
        $ratingUrl = route('citizen.reports.rating.store', $report);
        $this->post($ratingUrl, $this->scores())->assertForbidden();

        $this->actingAs($admin)->post(route('admin.reports.validate', $report), [
            'department_id' => $department->id, 'assigned_agent_id' => $agent->id,
        ])->assertSessionHasNoErrors();
        $this->actingAs($agent)->post(route('agent.reports.start', $report))->assertSessionHasNoErrors();
        $this->post(route('agent.reports.resolve', $report), [
            'resolution_confirmed' => 1,
            'resolution_images' => [UploadedFile::fake()->image('repair.jpg', 32, 32)],
        ])->assertSessionHasNoErrors();
        $this->assertSame(ReportStatus::RESOLVED, $report->fresh()->status);
        $notification = $citizen->notifications()->where('type', ReportResolvedNotification::class)->firstOrFail();
        $this->assertStringContainsString('#evaluation', $notification->data['url']);

        $this->actingAs($other)->post($ratingUrl, $this->scores())->assertForbidden();
        $this->actingAs($agent)->post($ratingUrl, $this->scores())->assertForbidden();
        $this->actingAs($admin)->post($ratingUrl, $this->scores())->assertForbidden();
        $this->actingAs($citizen)->post($ratingUrl, ['communication' => 6] + $this->scores())
            ->assertSessionHasErrors('communication');
        $this->get(route('citizen.reports.show', $report))->assertOk()->assertSee('Évaluer l’agent')->assertSee($agent->name);
        $this->post($ratingUrl, $this->scores())->assertRedirect()->assertSessionHas('success');
        $this->post($ratingUrl, $this->scores(5))->assertRedirect();
        $this->assertDatabaseCount('agent_ratings', 1);
        $rating = AgentRating::firstOrFail();
        $this->assertSame('5.00', $rating->overall_rating);
        $this->get(route('profile.edit'))->assertOk()->assertSee('Mes évaluations');
        $this->actingAs($agent)->get(route('profile.edit'))->assertOk()
            ->assertSee('Vue des évaluations')->assertSee('Intervention efficace.');
        $this->get(route('public.agents.show', $agent))->assertOk()
            ->assertSee('Intervention efficace.')->assertDontSee($citizen->name);
        $this->actingAs($admin)->get(route('admin.ratings.index', ['score' => 5, 'search' => $agent->name]))
            ->assertOk()->assertSee('Intervention efficace.')->assertSee('Note moyenne')
            ->assertSee('Satisfaction des agents')->assertSee('Détail des critères');
        $this->get(route('admin.ratings.index', ['score' => 1, 'from' => '', 'to' => '']))
            ->assertOk()->assertSee('Aucun avis ne correspond à ces filtres.');
        $this->patch(route('admin.ratings.moderate', $rating), ['action' => 'hide', 'reason' => 'À vérifier'])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('audit_logs', ['action' => 'agent_rating.hide', 'auditable_id' => $rating->id]);
        $this->get(route('public.agents.show', $agent))->assertOk()->assertDontSee('Intervention efficace.');
        $this->assertSame('Intervention efficace.', $rating->fresh()->comment);
        $this->actingAs($agent)->patch(route('admin.ratings.moderate', $rating), [
            'action' => 'restore', 'reason' => 'Test',
        ])->assertForbidden();
        $this->actingAs($admin)->patch(route('admin.ratings.moderate', $rating), [
            'action' => 'restore', 'reason' => 'Avis conforme',
        ])->assertSessionHas('success');
        $this->get(route('public.agents.show', $agent))->assertOk()->assertSee('Intervention efficace.');
    }

    public function test_profile_photo_is_available_on_the_agent_profile(): void
    {
        Storage::fake('local');
        $agent = User::factory()->agent()->create();
        $this->actingAs($agent)->post(route('profile.photo'), [
            'photo' => UploadedFile::fake()->image('portrait.png', 40, 40),
        ])->assertSessionHas('success');
        $this->assertNotNull($agent->fresh()->profile_photo_path);
        $this->get(route('profiles.photo', $agent))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get(route('public.agents.show', $agent))->assertOk()->assertSee(route('profiles.photo', $agent));
    }

    public function test_admin_can_filter_ratings_by_agent_score_and_date(): void
    {
        [, $neighborhood, $category] = $this->location();
        $admin = User::factory()->admin()->create();
        $citizen = User::factory()->declarant()->create();
        $agent = User::factory()->agent()->create(['name' => 'Oussama Test']);
        $other = User::factory()->agent()->create(['name' => 'Autre Agent']);
        $ratings = app(AgentRatingService::class);

        foreach ([[$agent, 1], [$agent, 5], [$other, 1]] as $index => [$assigned, $score]) {
            $report = Report::create([
                'reference' => 'URB-FILTER-'.$index, 'reporter_id' => $citizen->id,
                'assigned_agent_id' => $assigned->id, 'category_id' => $category->id,
                'neighborhood_id' => $neighborhood->id, 'title' => 'Intervention',
                'description' => 'Intervention terminée sur la voie publique.',
                'address' => 'Agdal Rabat', 'latitude' => 34, 'longitude' => -6.8,
                'priority' => 'normal', 'status' => ReportStatus::RESOLVED,
            ]);
            $ratings->save($citizen, $report, $this->scores($score));
        }

        $this->actingAs($admin)->get(route('admin.ratings.index', [
            'search' => 'oussama', 'score' => 1, 'from' => now()->toDateString(), 'to' => now()->toDateString(),
        ]))->assertOk()->assertViewHas('reviews', fn ($reviews) =>
            $reviews->total() === 1 && $reviews->first()->agent_id === $agent->id
            && (float) $reviews->first()->overall_rating === 1.0);
    }
}
