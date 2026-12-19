<?php

namespace Tests\Feature;

use App\Enums\ReportImageType;
use App\Enums\ReportPriority;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Mail\ReportStatusMail;
use App\Models\Category;
use App\Models\City;
use App\Models\Department;
use App\Models\Neighborhood;
use App\Models\Report;
use App\Models\ReportImage;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AdminStatisticsService;
use App\Services\ReportNotificationService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class UrbanCareCoreTest extends TestCase
{
    public function test_home_page_loads_against_a_fresh_database(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_signed_in_roles_can_comment_on_public_reports(): void
    {
        [, $report] = $this->makeReport();

        foreach ([UserRole::DECLARANT, UserRole::AGENT, UserRole::ADMIN] as $role) {
            $user = User::factory()->create(['role' => $role->value, 'is_active' => true]);
            $message = 'Commentaire public de '.$role->value;

            $this->actingAs($user)->get(route('public.reports.show', $report))
                ->assertOk()->assertSee('Écrire un commentaire...');
            $this->actingAs($user)->post(route('public.reports.comments.store', $report), [
                'content' => $message,
            ])->assertRedirect()->assertSessionHas('success');

            $this->assertDatabaseHas('comments', [
                'report_id' => $report->id,
                'user_id' => $user->id,
                'content' => $message,
                'is_internal' => false,
            ]);
        }

        $this->get(route('public.reports.show', $report))
            ->assertSee('Commentaire public de declarant')
            ->assertSee('Commentaire public de agent')
            ->assertSee('Commentaire public de admin');
    }

    public function test_public_comment_form_requires_sign_in_and_only_accepts_public_reports(): void
    {
        [, $report] = $this->makeReport();
        $this->get(route('public.reports.show', $report))->assertOk()
            ->assertSee('Connectez-vous pour commenter');
        $this->post(route('public.reports.comments.store', $report), ['content' => 'Bonjour'])
            ->assertRedirect(route('login'));

        $user = User::factory()->create(['role' => UserRole::DECLARANT->value, 'is_active' => true]);
        $report->update(['status' => ReportStatus::REJECTED->value]);
        $this->actingAs($user)->post(route('public.reports.comments.store', $report), ['content' => 'Bonjour'])
            ->assertForbidden();
        $this->assertDatabaseMissing('comments', ['report_id' => $report->id, 'user_id' => $user->id]);
    }

    public function test_discussion_shows_roles_newest_first_and_deduplicates_submissions(): void
    {
        [$reporter, $report] = $this->makeReport();
        $admin = User::factory()->create(['role' => UserRole::ADMIN->value, 'is_active' => true]);
        $url = route('public.reports.comments.store', $report);
        $token = (string) Str::uuid();

        $this->actingAs($reporter)->post($url, ['content' => 'Message du reporter'])->assertRedirect();
        $this->actingAs($admin)->post($url, ['content' => 'Message récent', 'submission_token' => $token])->assertRedirect();
        $this->actingAs($admin)->post($url, ['content' => 'Message récent', 'submission_token' => $token])->assertRedirect();
        $this->assertDatabaseCount('comments', 2);

        $this->actingAs($admin)->post(route('admin.reports.comments.store', $report), [
            'content' => 'Note réservée', 'is_internal' => true,
        ])->assertRedirect();

        $this->get(route('public.reports.show', $report))->assertOk()
            ->assertSeeInOrder(['Message récent', 'Message du reporter'])
            ->assertSee('Administrateur')->assertSee('Reporter')->assertDontSee('Note réservée');
        $this->get(route('admin.reports.show', $report))->assertOk()->assertSee('Note réservée');
        $this->actingAs($admin)->post($url, ['content' => '   '])->assertSessionHasErrors('content');
    }

    public function test_all_roles_can_toggle_one_reaction_per_report_and_public_comment(): void
    {
        [$reporter, $report] = $this->makeReport();
        $comment = $report->comments()->create([
            'user_id' => $reporter->id, 'content' => 'Commentaire public', 'is_internal' => false,
        ]);
        $url = route('reactions.store');
        $users = [$reporter];
        foreach ([UserRole::DECLARANT, UserRole::AGENT, UserRole::ADMIN] as $role) {
            $users[] = User::factory()->create(['role' => $role->value, 'is_active' => true]);
        }

        foreach ($users as $index => $user) {
            $this->actingAs($user)->postJson($url, [
                'target_type' => 'report', 'target_id' => $report->id, 'reaction_type' => 'like',
            ])->assertOk()->assertJsonPath('summary.counts.like', $index + 1)
                ->assertJsonPath('summary.selected', 'like');
            $this->postJson($url, [
                'target_type' => 'comment', 'target_id' => $comment->id, 'reaction_type' => 'support',
            ])->assertOk()->assertJsonPath('summary.counts.support', $index + 1);
        }

        $this->actingAs($reporter)->postJson($url, [
            'target_type' => 'report', 'target_id' => $report->id, 'reaction_type' => 'love',
        ])->assertOk()->assertJsonPath('summary.counts.like', 3)->assertJsonPath('summary.counts.love', 1);
        $this->postJson($url, [
            'target_type' => 'report', 'target_id' => $report->id, 'reaction_type' => 'love',
        ])->assertOk()->assertJsonPath('summary.counts.love', 0)->assertJsonPath('summary.selected', null);
        $this->assertDatabaseCount('reactions', 7);
        $this->get(route('public.reports.show', $report))->assertOk()
            ->assertSee('data-reaction-picker', false)->assertSee('aria-pressed="true"', false);
    }

    public function test_reactions_require_a_valid_target_and_public_comments(): void
    {
        [$reporter, $report] = $this->makeReport();
        $internal = $report->comments()->create([
            'user_id' => $reporter->id, 'content' => 'Note interne', 'is_internal' => true,
        ]);
        $url = route('reactions.store');
        $payload = ['target_type' => 'comment', 'target_id' => $internal->id, 'reaction_type' => 'like'];
        $this->postJson($url, $payload)->assertUnauthorized();
        $this->actingAs($reporter)->postJson($url, $payload)->assertNotFound();
        $this->postJson($url, ['target_type' => 'report', 'target_id' => $report->id, 'reaction_type' => 'invalid'])
            ->assertUnprocessable();
        $this->assertDatabaseCount('reactions', 0);
    }

    public function test_report_photos_are_served_through_authorization_from_private_storage(): void
    {
        Storage::fake('report-photos');
        Storage::fake('public');
        [$reporter, $report] = $this->makeReport();
        $image = $this->makeImage($report, $reporter, 'reports/private/photo.png');
        Storage::disk('report-photos')->put($image->image_path, 'private image bytes');

        $this->get(route('reports.images.show', $image))->assertOk();
        Storage::disk('public')->assertMissing($image->image_path);

        $report->update(['status' => ReportStatus::REJECTED->value]);
        $this->get(route('reports.images.show', $image))->assertForbidden();
    }

    public function test_public_map_filters_reports_to_the_requested_viewport_and_hides_rejected_reports(): void
    {
        [$reporter, $visibleReport] = $this->makeReport(latitude: 34.0, longitude: -6.8);
        [, $outsideReport] = $this->makeReport(latitude: 31.0, longitude: -8.0);
        [, $rejectedReport] = $this->makeReport(latitude: 34.1, longitude: -6.7, status: ReportStatus::REJECTED);

        $response = $this->getJson(route('api.map.reports', [
            'south' => 33.5,
            'west' => -7.2,
            'north' => 34.5,
            'east' => -6.3,
        ]));

        $response->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('displayed_count', 1)
            ->assertJsonPath('reports.0.id', $visibleReport->id)
            ->assertJsonMissingPath('reports.0.reporter');

        $this->assertNotSame($outsideReport->id, $visibleReport->id);
        $this->assertNotSame($rejectedReport->id, $visibleReport->id);
    }

    public function test_disabling_department_claim_hides_unassigned_reports_from_agent_views_and_map(): void
    {
        [, $report] = $this->makeReport(status: ReportStatus::VALIDATED);
        $department = Department::query()->create([
            'name' => 'Service de test',
            'slug' => 'service-test-'.uniqid(),
            'code' => 'TEST-'.uniqid(),
            'is_active' => true,
        ]);
        $agent = User::factory()->create([
            'role' => UserRole::AGENT->value,
            'department_id' => $department->id,
            'is_active' => true,
        ]);
        $report->update([
            'department_id' => $department->id,
            'assigned_agent_id' => null,
        ]);
        SystemSetting::setValue('allow_department_claim', false, 'workflow', 'boolean');

        $this->actingAs($agent)
            ->get(route('agent.reports.index', ['assignment' => 'department']))
            ->assertOk()
            ->assertDontSee($report->reference);

        $this->get(route('agent.dashboard'))
            ->assertOk()
            ->assertDontSee($report->reference);

        $this->getJson(route('api.map.reports', [
            'scope' => 'agent',
            'south' => 33.5,
            'west' => -7.2,
            'north' => 34.5,
            'east' => -6.3,
        ]))
            ->assertOk()
            ->assertJsonPath('count', 0)
            ->assertJsonPath('displayed_count', 0);
    }

    public function test_public_registration_page_explains_when_registration_is_disabled(): void
    {
        SystemSetting::setValue('allow_public_registration', false, 'security', 'boolean');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Les nouvelles inscriptions sont temporairement fermées.');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Se connecter pour signaler')
            ->assertDontSee('Créer un compte citoyen');
    }

    public function test_authorized_workspace_pages_render_for_each_user_role(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN->value, 'is_active' => true]);
        $this->actingAs($admin);
        foreach ([
            'admin.dashboard',
            'admin.reports.index',
            'admin.reports.map',
            'admin.users.index',
            'admin.categories.index',
            'admin.departments.index',
            'admin.locations.index',
            'admin.exports.index',
            'admin.settings.index',
        ] as $routeName) {
            $this->get(route($routeName))->assertOk();
        }

        $agent = User::factory()->create(['role' => UserRole::AGENT->value, 'is_active' => true]);
        $this->actingAs($agent);
        foreach (['agent.dashboard', 'agent.reports.index', 'agent.reports.history'] as $routeName) {
            $this->get(route($routeName))->assertOk();
        }

        $citizen = User::factory()->create(['role' => UserRole::DECLARANT->value, 'is_active' => true]);
        $this->actingAs($citizen);
        foreach ([
            'citizen.dashboard',
            'citizen.reports.index',
            'citizen.reports.create',
            'notifications.index',
            'profile.edit',
        ] as $routeName) {
            $this->get(route($routeName))->assertOk();
        }
    }

    public function test_monthly_resolution_chart_uses_resolved_at_instead_of_report_creation_month(): void
    {
        [, $report] = $this->makeReport(
            status: ReportStatus::RESOLVED,
            createdAt: now()->startOfMonth()->subMonth()->addDays(2),
            resolvedAt: now()->startOfMonth()->addDays(2),
        );

        $monthly = app(AdminStatisticsService::class)->getDashboardData()['charts']['monthly'];

        $this->assertSame(1, $monthly['created'][4]);
        $this->assertSame(1, $monthly['resolved'][5]);
        $this->assertSame(0, $monthly['resolved'][4]);
    }

    public function test_report_location_must_match_the_selected_neighborhood(): void
    {
        [$reporter, $report] = $this->makeReport();

        $this->actingAs($reporter)
            ->post(route('citizen.reports.store'), [
                'title' => 'Nid-de-poule sur la route',
                'description' => 'Un nid-de-poule important se trouve devant le passage piéton.',
                'category_id' => $report->category_id,
                'neighborhood_id' => $report->neighborhood_id,
                'address' => 'Agdal, Rabat',
                'latitude' => 20.5,
                'longitude' => -16.0,
                'priority' => ReportPriority::NORMAL->value,
            ])
            ->assertSessionHasErrors('latitude');

        $this->assertDatabaseCount('reports', 1);
    }

    public function test_report_edits_cannot_move_the_location_away_from_the_selected_neighborhood(): void
    {
        [$reporter, $report] = $this->makeReport();

        $this->actingAs($reporter)
            ->put(route('citizen.reports.update', $report), [
                'title' => 'Nid-de-poule sur la route',
                'description' => 'Un nid-de-poule important se trouve devant le passage piéton.',
                'category_id' => $report->category_id,
                'neighborhood_id' => $report->neighborhood_id,
                'address' => 'Agdal, Rabat',
                'latitude' => 20.5,
                'longitude' => -16.0,
                'priority' => ReportPriority::NORMAL->value,
            ])
            ->assertSessionHasErrors('latitude');
    }

    public function test_assignment_sends_both_database_and_queued_email_notifications(): void
    {
        Mail::fake();
        [$reporter, $report] = $this->makeReport();

        app(ReportNotificationService::class)->notifyAssigned($report, 'Transmis au service compétent.');

        $this->assertDatabaseCount('notifications', 1);
        Mail::assertQueued(ReportStatusMail::class, fn ($mail) => $mail->eventKind === 'ASSIGNED');
    }

    public function test_rejection_requires_a_reason_and_saves_it(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN->value, 'is_active' => true]);
        [, $report] = $this->makeReport();

        $this->actingAs($admin)
            ->post(route('admin.reports.reject', $report), [])
            ->assertSessionHasErrors('rejection_reason');

        $this->post(route('admin.reports.reject', $report), [
            'rejection_reason' => 'Ce problème concerne une propriété privée.',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'status' => ReportStatus::REJECTED->value,
            'rejection_reason' => 'Ce problème concerne une propriété privée.',
        ]);
    }

    public function test_resolution_is_blocked_without_evidence_and_succeeds_with_a_resolution_photo(): void
    {
        Storage::fake('report-photos');
        [, $report] = $this->makeReport(status: ReportStatus::IN_PROGRESS);
        $agent = $this->makeAgentForReport($report);

        $this->actingAs($agent)
            ->post(route('agent.reports.resolve', $report), ['resolution_confirmed' => '1'])
            ->assertSessionHasErrors('resolution_images');

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'status' => ReportStatus::IN_PROGRESS->value,
            'resolved_at' => null,
        ]);

        $resolutionImage = $this->makeImage($report, $agent, 'reports/resolution/proof.png', ReportImageType::RESOLUTION);
        Storage::disk('report-photos')->put($resolutionImage->image_path, 'resolution image bytes');

        $this->post(route('agent.reports.resolve', $report), [
            'resolution_confirmed' => '1',
            'resolution_note' => 'La chaussée a été réparée.',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'status' => ReportStatus::RESOLVED->value,
            'resolved_by_id' => $agent->id,
        ]);
        $this->assertDatabaseHas('report_status_histories', [
            'report_id' => $report->id,
            'from_status' => ReportStatus::IN_PROGRESS->value,
            'to_status' => ReportStatus::RESOLVED->value,
        ]);
    }

    public function test_resolution_notification_targets_the_reporter_and_is_not_duplicated(): void
    {
        Mail::fake();
        [$reporter, $report] = $this->makeReport(status: ReportStatus::RESOLVED);
        $otherCitizen = User::factory()->create(['role' => UserRole::DECLARANT->value]);

        $notifications = app(ReportNotificationService::class);
        $notifications->notifyStatusTransition($report, ReportStatus::IN_PROGRESS, ReportStatus::RESOLVED);
        $notifications->notifyStatusTransition($report, ReportStatus::IN_PROGRESS, ReportStatus::RESOLVED);

        $this->assertSame(1, $reporter->notifications()->count());
        $this->assertSame(0, $otherCitizen->notifications()->count());
        Mail::assertQueued(ReportStatusMail::class);
        Mail::assertQueuedCount(1);
    }

    /** @return array{User, Report} */
    private function makeReport(
        float $latitude = 34.0,
        float $longitude = -6.8,
        ReportStatus $status = ReportStatus::RECEIVED,
        mixed $createdAt = null,
        mixed $resolvedAt = null,
    ): array {
        $city = City::query()->create([
            'name' => 'Rabat '.uniqid(),
            'slug' => 'rabat-'.uniqid(),
            'region' => 'Rabat-Salé-Kénitra',
            'latitude' => 34.02,
            'longitude' => -6.83,
            'is_active' => true,
        ]);
        $neighborhood = Neighborhood::query()->create([
            'city_id' => $city->id,
            'name' => 'Agdal',
            'slug' => 'agdal-'.uniqid(),
            'latitude' => 34.0,
            'longitude' => -6.8,
            'is_active' => true,
        ]);
        $category = Category::query()->create([
            'name' => 'Voirie',
            'slug' => 'voirie-'.uniqid(),
            'is_active' => true,
        ]);
        $reporter = User::factory()->create([
            'role' => UserRole::DECLARANT->value,
            'is_active' => true,
        ]);

        $report = Report::query()->create([
            'reference' => 'URB-'.uniqid(),
            'reporter_id' => $reporter->id,
            'category_id' => $category->id,
            'neighborhood_id' => $neighborhood->id,
            'title' => 'Signalement de test',
            'description' => 'Description suffisamment longue pour un test de signalement.',
            'address' => 'Agdal, Rabat',
            'latitude' => $latitude,
            'longitude' => $longitude,
            'priority' => ReportPriority::NORMAL->value,
            'status' => $status->value,
            'is_demo' => false,
        ]);

        if ($createdAt) {
            $report->created_at = $createdAt;
        }
        if ($resolvedAt) {
            $report->resolved_at = $resolvedAt;
        }
        if ($createdAt || $resolvedAt) {
            $report->save();
        }

        return [$reporter, $report];
    }

    private function makeImage(
        Report $report,
        User $uploader,
        string $path,
        ReportImageType $type = ReportImageType::INITIAL,
    ): ReportImage {
        return ReportImage::query()->create([
            'report_id' => $report->id,
            'user_id' => $uploader->id,
            'image_path' => $path,
            'original_name' => 'photo.png',
            'mime_type' => 'image/png',
            'file_size' => 19,
            'image_type' => $type->value,
        ]);
    }

    private function makeAgentForReport(Report $report): User
    {
        $department = Department::query()->create([
            'name' => 'Service de voirie',
            'slug' => 'voirie-'.uniqid(),
            'code' => 'VOIRIE-'.uniqid(),
            'is_active' => true,
        ]);
        $agent = User::factory()->create([
            'role' => UserRole::AGENT->value,
            'department_id' => $department->id,
            'is_active' => true,
        ]);
        $report->update([
            'department_id' => $department->id,
            'assigned_agent_id' => $agent->id,
        ]);

        return $agent;
    }
}
