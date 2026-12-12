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
use App\Services\ReportStorageService;
use Illuminate\Http\UploadedFile;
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

    public function test_private_triage_keeps_report_data_and_notes_scoped_to_their_audience(): void
    {
        Mail::fake();
        [$reporter, $report] = $this->makeReport();
        $agent = $this->makeAgentForReport($report);
        $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
        $report->update(['assigned_agent_id' => $agent->id]);

        $this->get('/')->assertOk()->assertDontSee($report->reference);
        $this->get(route('public.reports.index'))->assertOk()->assertDontSee($report->reference);
        $this->get(route('public.reports.show', $report))->assertForbidden();
        $this->getJson(route('api.map.reports'))->assertJsonPath('count', 0);
        $this->actingAs($agent)->get(route('agent.reports.index'))->assertOk()->assertDontSee($report->reference);
        $this->get(route('agent.reports.show', $report))->assertForbidden();

        $this->actingAs($reporter)->get(route('citizen.reports.show', $report))->assertOk();
        $this->post(route('citizen.reports.comments.store', $report), ['content' => 'Private reporter message'])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)->get(route('admin.reports.show', $report))
            ->assertOk()->assertSee('Private reporter message');
        $this->post(route('admin.reports.assign', $report), ['assigned_agent_id' => $agent->id])->assertForbidden();
        $this->post(route('admin.reports.validate', $report), [
            'assigned_agent_id' => $agent->id,
            'note' => 'Private approval note',
        ])->assertSessionHasNoErrors();

        $this->actingAs($agent)->get(route('agent.reports.index'))->assertOk()->assertSee($report->reference);
        $this->post(route('agent.reports.comments.store', $report), ['content' => 'Private staff note'])
            ->assertSessionHasNoErrors();
        $this->post(route('agent.reports.comments.store', $report), ['content' => 'Public staff update', 'is_internal' => '0'])
            ->assertSessionHasNoErrors();
        $this->get(route('agent.reports.show', $report))
            ->assertOk()->assertSee('Private staff note')->assertSee('Private approval note');

        $this->actingAs($reporter)->get(route('citizen.reports.show', $report))
            ->assertOk()->assertSee('Private reporter message')->assertSee('Public staff update')
            ->assertDontSee('Private staff note')->assertDontSee('Private approval note');
        $this->get(route('citizen.reports.edit', $report))->assertForbidden();
        auth()->forgetGuards();
        $this->get(route('public.reports.show', $report))
            ->assertOk()->assertSee('Public staff update')->assertDontSee($reporter->name)
            ->assertDontSee('Private reporter message')->assertDontSee('Private staff note')->assertDontSee('Private approval note');
        $this->getJson(route('api.map.reports'))->assertJsonPath('count', 1);
    }

    public function test_photo_reencoding_removes_embedded_metadata_and_keeps_the_upload_private(): void
    {
        Storage::fake('report-photos');
        [$reporter, $report] = $this->makeReport(status: ReportStatus::VALIDATED);
        $jpeg = UploadedFile::fake()->image('photo.jpg', 24, 12)->get();
        $metadata = 'Private photo coordinates and owner name';
        $jpeg = substr($jpeg, 0, 2)."\xFF\xFE".pack('n', strlen($metadata) + 2).$metadata.substr($jpeg, 2);
        $upload = UploadedFile::fake()->createWithContent('identifying-name.jpg', $jpeg);
        [$image] = app(ReportStorageService::class)->storeImages($report, $reporter, [$upload], ReportImageType::INITIAL);

        $stored = Storage::disk('report-photos')->get($image->image_path);
        $this->assertSame([24, 12, IMAGETYPE_JPEG], array_slice(getimagesizefromstring($stored), 0, 3));
        $this->assertStringNotContainsString($metadata, $stored);
        $this->assertNull($image->original_name);
        $this->get(route('reports.images.show', $image))->assertForbidden();
        $this->actingAs($reporter)->get(route('reports.images.show', $image))
            ->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_agent_work_queue_and_history_have_distinct_statuses(): void
    {
        [, $resolved] = $this->makeReport(status: ReportStatus::RESOLVED);
        [, $rejected] = $this->makeReport(status: ReportStatus::REJECTED);
        [, $active] = $this->makeReport(status: ReportStatus::IN_PROGRESS);
        [, $pending] = $this->makeReport();
        $agent = $this->makeAgentForReport($pending);
        $resolved->update(['resolved_by_id' => $agent->id]);
        $rejected->update(['assigned_agent_id' => $agent->id, 'rejection_reason' => 'Motif de test']);
        $active->update(['assigned_agent_id' => $agent->id]);

        $this->actingAs($agent)->get(route('agent.reports.index'))
            ->assertOk()->assertSee($active->reference)->assertDontSee($pending->reference)
            ->assertDontSee($rejected->reference)->assertDontSee($resolved->reference);
        $this->get(route('agent.reports.history'))
            ->assertOk()->assertSee($rejected->reference)->assertSee($resolved->reference)
            ->assertDontSee($active->reference)->assertDontSee($pending->reference);
        $this->get(route('agent.reports.show', $resolved))->assertOk();
        $this->post(route('agent.reports.comments.store', $rejected), ['content' => 'Closed case note'])->assertForbidden();
        $this->getJson(route('api.map.reports', ['scope' => 'agent']))
            ->assertJsonPath('count', 1)->assertJsonPath('reports.0.id', $active->id);
    }

    public function test_resolution_email_keeps_work_notes_private_and_rejection_email_discloses_the_reason(): void
    {
        [, $report] = $this->makeReport(status: ReportStatus::RESOLVED);
        $report->update(['resolution_note' => 'Private resolution note', 'rejection_reason' => 'Reason for the author']);
        $resolved = new ReportStatusMail($report, ReportStatus::RESOLVED, 'Private context note');
        $rejected = new ReportStatusMail($report, ReportStatus::REJECTED);

        $this->assertStringNotContainsString('Private resolution note', $resolved->render());
        $this->assertStringNotContainsString('Private context note', $resolved->render());
        $this->assertStringContainsString('Reason for the author', $rejected->render());
    }

    public function test_report_photos_are_served_through_authorization_from_private_storage(): void
    {
        Storage::fake('report-photos');
        Storage::fake('public');
        [$reporter, $report] = $this->makeReport(status: ReportStatus::VALIDATED);
        $image = $this->makeImage($report, $reporter, 'reports/private/photo.png');
        $png = UploadedFile::fake()->image('raster.png', 16, 12)->get();
        Storage::disk('report-photos')->put($image->image_path, $png);
        $image->update(['original_name' => 'identifying-name.png']);

        $this->get(route('reports.images.show', $image))->assertForbidden();
        $this->actingAs($reporter)->get(route('reports.images.show', $image))
            ->assertOk()->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('Content-Disposition', 'inline; filename="signalement.jpg"');
        $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
        $this->actingAs($admin)->post(route('admin.reports.photos.visibility', [$report, $image]), ['is_public' => 1])
            ->assertSessionHasNoErrors();
        auth()->forgetGuards();
        $this->get(route('reports.images.show', $image))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame($png, Storage::disk('report-photos')->get($image->image_path));
        Storage::disk('public')->assertMissing($image->image_path);

        $report->update(['status' => ReportStatus::REJECTED->value]);
        $this->get(route('reports.images.show', $image))->assertForbidden();
    }

    public function test_public_map_filters_reports_to_the_requested_viewport_and_hides_rejected_reports(): void
    {
        [$reporter, $visibleReport] = $this->makeReport(latitude: 34.0, longitude: -6.8, status: ReportStatus::VALIDATED);
        [, $outsideReport] = $this->makeReport(latitude: 31.0, longitude: -8.0, status: ReportStatus::VALIDATED);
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

    public function test_map_previews_use_the_initial_photo_and_respect_report_visibility(): void
    {
        [$reporter, $visible] = $this->makeReport(latitude: 33.5812345, longitude: -7.6212345, status: ReportStatus::VALIDATED);
        $visible->update(['description' => "Un nid-de-poule\n sur la chaussée. ".str_repeat('Une phrase de détail. ', 15)]);
        $resolution = $this->makeImage($visible, $reporter, 'resolution.png', ReportImageType::RESOLUTION);
        $this->makeImage($visible, $reporter, 'earlier-private.png');
        $initial = $this->makeImage($visible, $reporter, 'initial.png');
        $initial->update(['is_public' => true]);
        $this->makeImage($visible, $reporter, 'second-initial.png');
        [, $withoutPhoto] = $this->makeReport(status: ReportStatus::VALIDATED);
        [$privateReporter, $rejected] = $this->makeReport(status: ReportStatus::REJECTED);
        $private = $this->makeImage($rejected, $privateReporter, 'private.png');

        $response = $this->getJson(route('api.map.reports'))->assertOk()->assertJsonPath('count', 2);
        $reports = collect($response->json('reports'))->keyBy('id');
        $preview = $reports[$visible->id];
        $this->assertSame(route('reports.images.show', $initial, absolute: false), $preview['photo_url']);
        $this->assertSame($visible->category->name, $preview['category_name']);
        $this->assertSame(33.5812345, $preview['latitude']);
        $this->assertSame(-7.6212345, $preview['longitude']);
        $this->assertStringStartsWith('Un nid-de-poule sur la chaussée.', $preview['description']);
        $this->assertLessThanOrEqual(128, mb_strlen($preview['description']));
        $this->assertNull($reports[$withoutPhoto->id]['photo_url']);
        $this->assertFalse($reports->has($rejected->id));
        $response->assertDontSee(route('reports.images.show', $private, absolute: false), false)
            ->assertDontSee(route('reports.images.show', $resolution, absolute: false), false);
        $this->get(route('reports.images.show', $private))->assertForbidden();

        $admin = User::factory()->create(['role' => UserRole::ADMIN->value, 'is_active' => true]);
        $asAdmin = $this->actingAs($admin)->getJson(route('api.map.reports', ['scope' => 'admin']))->assertOk();
        $this->assertSame(
            route('reports.images.show', $private, absolute: false),
            collect($asAdmin->json('reports'))->firstWhere('id', $rejected->id)['photo_url'],
        );
    }

    public function test_map_shows_every_matching_report_in_its_viewport(): void
    {
        [, $report] = $this->makeReport(latitude: 34.0, longitude: -6.8, status: ReportStatus::VALIDATED);
        $rows = [];
        for ($i = 1; $i <= 300; $i++) {
            $rows[] = ['reference' => 'MAP-'.$i] + $report->getRawOriginal();
            unset($rows[$i - 1]['id']);
        }
        foreach (array_chunk($rows, 25) as $chunk) {
            Report::query()->insert($chunk);
        }

        $this->getJson(route('api.map.reports', ['south' => 33.5, 'west' => -7.2, 'north' => 34.5, 'east' => -6.3]))
            ->assertOk()
            ->assertJsonPath('count', 301)
            ->assertJsonCount(301, 'reports');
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

        app(ReportNotificationService::class)->notifyAssigned($report);

        $this->assertDatabaseCount('notifications', 1);
        Mail::assertQueued(ReportStatusMail::class, fn ($mail) => $mail->eventKind === 'ASSIGNED');
    }

    public function test_active_agent_can_process_a_report_routed_to_another_department(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
        [, $report] = $this->makeReport();
        $agent = $this->makeAgentForReport($report);
        $service = Department::query()->create([
            'name' => 'Éclairage',
            'slug' => 'test-eclairage',
            'code' => 'TEST-EC',
            'is_active' => true,
        ]);
        $report->category->update(['default_department_id' => $service->id]);
        $report->update(['department_id' => $service->id, 'assigned_agent_id' => null]);
        $this->assertNotSame($service->id, $agent->department_id);

        $this->actingAs($admin)->post(route('admin.reports.validate', $report), [
            'department_id' => $service->id,
            'assigned_agent_id' => $agent->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'department_id' => $service->id,
            'assigned_agent_id' => $agent->id,
        ]);
        $this->actingAs($agent)->get(route('agent.reports.show', $report))->assertOk();
        $this->post(route('agent.reports.start', $report))->assertSessionHasNoErrors();
        $this->assertSame(ReportStatus::IN_PROGRESS, $report->fresh()->status);
    }

    public function test_a_temporary_account_must_change_its_password_before_accessing_the_workspace(): void
    {
        $temporary = 'A1'.Str::random(30);
        $new = 'B2'.Str::random(30);
        $user = User::factory()->create([
            'username' => 'reporter-fixture',
            'password' => $temporary,
            'password_change_required' => true,
            'role' => UserRole::DECLARANT,
            'is_active' => true,
        ]);

        $this->post(route('login'), ['email' => $user->username, 'password' => $temporary])
            ->assertRedirect(route('profile.edit'));
        $this->get(route('citizen.dashboard'))->assertRedirect(route('profile.edit'));
        $this->put(route('profile.password'), [
            'current_password' => $temporary,
            'password' => $temporary,
            'password_confirmation' => $temporary,
        ])->assertSessionHasErrors('password');

        $this->put(route('profile.password'), [
            'current_password' => $temporary,
            'password' => $new,
            'password_confirmation' => $new,
        ])->assertRedirect(route('citizen.dashboard'));
        $this->assertFalse($user->fresh()->password_change_required);
        $this->get(route('citizen.dashboard'))->assertOk();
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
