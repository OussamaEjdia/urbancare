<?php

namespace Tests\Feature;

use App\Enums\ReportPriority;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\City;
use App\Models\Neighborhood;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

class DiscussionReactionsTest extends TestCase
{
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
            'user_id' => $reporter->id, 'content' => 'Commentaire public', 'is_internal' => false, 'is_public' => true,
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

    private function makeReport(
        float $latitude = 34.0,
        float $longitude = -6.8,
        ReportStatus $status = ReportStatus::VALIDATED,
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

}
