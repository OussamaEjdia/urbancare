<?php

namespace Database\Seeders;

use App\Enums\ReactionType;
use App\Enums\ReportImageType;
use App\Enums\ReportPriority;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\AgentRating;
use App\Models\Category;
use App\Models\City;
use App\Models\Comment;
use App\Models\Department;
use App\Models\Neighborhood;
use App\Models\Reaction;
use App\Models\Report;
use App\Models\ReportAssignment;
use App\Models\ReportImage;
use App\Models\ReportStatusHistory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use LogicException;

class PresentationDemoSeeder extends Seeder
{
    private const REPORT_COUNT = 70;

    private const PRESENTATION_PREFIX = 'URB-PRES-2026-';

    public function run(): void
    {
        $this->assertSafeEnvironment();

        $categories = Category::query()->active()->with('defaultDepartment')->orderBy('sort_order')->get();
        $neighborhoods = Neighborhood::query()->active()->with('city')->orderBy('id')->get();
        $departments = Department::query()->active()->orderBy('id')->get();
        $cities = City::query()->active()->orderBy('id')->get();

        if ($categories->count() < 7 || $neighborhoods->isEmpty() || $departments->isEmpty() || $cities->isEmpty()) {
            throw new LogicException('Seed the UrbanCare departments, cities, neighborhoods, and categories first.');
        }

        $admin = $this->presentationAdmin();
        $presentationAgents = $this->presentationAgents($departments, $cities);
        $presentationCitizens = $this->presentationCitizens($cities);
        $this->seedUniqueProfilePhotos();

        $agents = User::query()->agents()->active()->orderBy('id')->get();
        $reporters = User::query()
            ->where('role', UserRole::DECLARANT->value)
            ->where('is_active', true)
            ->where(fn ($query) => $query->where('email', 'like', 'demo.citizen%@urbancare.ma')
                ->orWhere('email', 'like', 'presentation.citizen%@urbancare.ma'))
            ->orderBy('id')
            ->get();
        $adminActor = User::query()->where('role', UserRole::ADMIN->value)->where('is_active', true)->orderBy('id')->first() ?? $admin;

        $presentationReportIds = Report::query()->where('reference', 'like', self::PRESENTATION_PREFIX.'%')->pluck('id');
        if ($presentationReportIds->isNotEmpty()) {
            DB::table('notifications')
                ->where('data->demo', 'presentation')
                ->where('data->type', 'report_assigned')
                ->whereIn('data->report_id', $presentationReportIds)
                ->delete();
        }

        $imageDisk = Storage::disk('report-photos');
        $imageAssets = $this->installReportPhotoAssets();

        // Upgrade only reports already marked as demo. Existing citizen submissions remain untouched.
        $legacyDemoReports = Report::query()->where('is_demo', true)->with(['category', 'neighborhood.city'])->orderBy('id')->get();
        ReportImage::query()->whereIn('report_id', $legacyDemoReports->pluck('id'))->delete();

        foreach ($legacyDemoReports as $index => $report) {
            $this->localizeLegacyDemoReport($report, $index);
            $this->attachReportPhotos($report, $index, $imageAssets, $imageDisk);
        }

        $resolvedAssignmentCursor = [];
        for ($index = 0; $index < self::REPORT_COUNT; $index++) {
            $category = $categories[$index % $categories->count()];
            $neighborhood = $neighborhoods[($index * 13) % $neighborhoods->count()];
            $status = $this->statusForIndex($index);
            $reporter = $reporters[($index * 7 + 3) % $reporters->count()];
            $department = $category->defaultDepartment;
            $departmentAgents = $agents->filter(fn (User $agent) => $agent->department_id === $department?->id)->values();
            $assignedAgent = null;
            if (in_array($status, [ReportStatus::VALIDATED, ReportStatus::IN_PROGRESS, ReportStatus::RESOLVED], true)) {
                if ($departmentAgents->isNotEmpty() && $status === ReportStatus::RESOLVED) {
                    $departmentCursor = $resolvedAssignmentCursor[$department->id] ?? 0;
                    $assignedAgent = $departmentAgents[$departmentCursor % $departmentAgents->count()];
                    $resolvedAssignmentCursor[$department->id] = $departmentCursor + 1;
                } else {
                    $assignedAgent = $departmentAgents->isNotEmpty()
                        ? $departmentAgents[($index + intdiv($index, 7)) % $departmentAgents->count()]
                        : $agents[$index % $agents->count()];
                }
            }

            $daysAgo = 5 + (($index * 13) % 165);
            $createdAt = now()->subDays($daysAgo)->subHours(($index * 9) % 24);
            $validatedAt = in_array($status, [ReportStatus::VALIDATED, ReportStatus::IN_PROGRESS, ReportStatus::RESOLVED], true)
                ? $createdAt->copy()->addHours(3 + ($index % 9))
                : null;
            $startedAt = in_array($status, [ReportStatus::IN_PROGRESS, ReportStatus::RESOLVED], true)
                ? $validatedAt->copy()->addHours(8 + ($index % 20))
                : null;
            $resolvedAt = $status === ReportStatus::RESOLVED ? $startedAt->copy()->addDays(1 + ($index % 5)) : null;
            $rejectedAt = $status === ReportStatus::REJECTED ? $createdAt->copy()->addHours(8 + ($index % 22)) : null;
            $street = $this->streets()[$index % count($this->streets())];
            $copy = $this->reportCopy($category->slug, $neighborhood->name, $street, $index);
            $city = $neighborhood->city;
            $address = $street.', '.$neighborhood->name.', '.$city->name.', Maroc';
            $baseLatitude = (float) ($neighborhood->latitude ?? $city->latitude);
            $baseLongitude = (float) ($neighborhood->longitude ?? $city->longitude);
            $latitude = round($baseLatitude + (($index % 11) - 5) * 0.00019, 7);
            $longitude = round($baseLongitude + ((intdiv($index, 11) % 11) - 5) * 0.00022, 7);
            $priority = [ReportPriority::NORMAL, ReportPriority::NORMAL, ReportPriority::HIGH, ReportPriority::LOW, ReportPriority::URGENT][$index % 5];
            $rejectionReason = $status === ReportStatus::REJECTED
                ? 'Après vérification, le point indiqué ne correspond pas au domaine public communal. Le service concerné a contrôlé la localisation et clôturé le doublon sans intervention.'
                : null;
            $resolutionNote = $status === ReportStatus::RESOLVED
                ? 'Une équipe municipale est intervenue sur place. La zone a été sécurisée, les travaux nécessaires ont été réalisés et un contrôle final a confirmé le retour à une situation normale.'
                : null;
            $reference = sprintf('%s%04d', self::PRESENTATION_PREFIX, $index + 1);

            $report = Report::query()->updateOrCreate(
                ['reference' => $reference],
                [
                    'reporter_id' => $reporter->id,
                    'category_id' => $category->id,
                    'neighborhood_id' => $neighborhood->id,
                    'department_id' => $department?->id,
                    'assigned_agent_id' => $assignedAgent?->id,
                    'resolved_by_id' => $status === ReportStatus::RESOLVED ? $assignedAgent?->id : null,
                    'title' => $copy['title'],
                    'description' => $copy['description'],
                    'address' => $address,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'priority' => $priority->value,
                    'status' => $status->value,
                    'rejection_reason' => $rejectionReason,
                    'resolution_note' => $resolutionNote,
                    'validated_at' => $validatedAt,
                    'started_at' => $startedAt,
                    'resolved_at' => $resolvedAt,
                    'rejected_at' => $rejectedAt,
                    'resolution_notified_at' => $resolvedAt,
                    'is_demo' => true,
                ]
            );
            $report->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();

            $this->seedReportHistory($report, $reporter, $assignedAgent, $adminActor, $status, $createdAt, $validatedAt, $startedAt, $resolvedAt, $rejectedAt);
            if ($assignedAgent) {
                ReportAssignment::query()->where('report_id', $report->id)->where('is_current', true)->update(['is_current' => false]);
                $assignment = ReportAssignment::query()->updateOrCreate(
                    ['report_id' => $report->id, 'agent_id' => $assignedAgent->id],
                    [
                        'department_id' => $department?->id,
                        'assigned_by' => $adminActor->id,
                        'note' => 'Affectation au service compétent selon la catégorie et la localisation du signalement.',
                        'is_current' => true,
                    ]
                );
                $assignedAt = $validatedAt ?? $createdAt;
                $assignment->forceFill(['created_at' => $assignedAt, 'updated_at' => $assignedAt])->saveQuietly();
            }

            $this->seedConversation($report, $reporter, $assignedAgent, $adminActor, $status, $createdAt, $index);
            $this->attachReportPhotos($report, $index + 70, $imageAssets, $imageDisk);
            $this->seedReaction($report, $reporter, $index);
            $this->seedCitizenNotification($report, $reporter, $status, $createdAt, $index);
            if ($assignedAgent) {
                $this->seedAgentAssignmentNotification($report, $assignedAgent, $createdAt, $index);
            }
        }

        $this->seedRatingsAndNotifications($adminActor);

        $this->command?->info('UrbanCare presentation demo data is ready: 55 demo users, 70 presentation reports, and real local photographs.');
    }

    public function reset(): void
    {
        $this->assertSafeEnvironment();

        $presentationUsers = User::query()->where('email', 'like', 'presentation.%@urbancare.ma')->get();
        $presentationUserIds = $presentationUsers->pluck('id');
        $presentationReports = Report::query()->where('reference', 'like', self::PRESENTATION_PREFIX.'%')->get();
        $presentationReportIds = $presentationReports->pluck('id');

        DB::transaction(function () use ($presentationUserIds, $presentationReportIds): void {
            if ($presentationReportIds->isNotEmpty() || $presentationUserIds->isNotEmpty()) {
                AgentRating::query()
                    ->where(function ($query) use ($presentationReportIds, $presentationUserIds): void {
                        $query->whereIn('report_id', $presentationReportIds);
                        if ($presentationUserIds->isNotEmpty()) {
                            $query->orWhereIn('citizen_id', $presentationUserIds)->orWhereIn('agent_id', $presentationUserIds);
                        }
                    })
                    ->delete();
            }

            DB::table('notifications')->where('data->demo', 'presentation')->delete();
            Report::query()->whereIn('id', $presentationReportIds)->delete();
            User::query()->whereIn('id', $presentationUserIds)->delete();
        });

        foreach ($presentationUsers as $user) {
            if ($user->profile_photo_path) {
                Storage::disk('local')->delete($user->profile_photo_path);
            }
        }

        $this->command?->info('Removed only URB-PRES demo reports and presentation.* demo accounts. Existing accounts and reports were preserved.');
    }

    private function assertSafeEnvironment(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('UrbanCare presentation demo data can only be changed in local or testing environments.');
        }
    }

    private function presentationAdmin(): User
    {
        return User::query()->updateOrCreate(
            ['email' => 'presentation.admin@urbancare.ma'],
            [
                'name' => 'Youssef El Mansouri',
                'phone' => '+212 600 100 001',
                'password' => 'DemoAdmin@2026',
                'role' => UserRole::ADMIN->value,
                'department_id' => null,
                'city_id' => null,
                'address' => null,
                'locale' => 'fr',
                'is_active' => true,
            ]
        );
    }

    /** @param \Illuminate\Support\Collection<int, Department> $departments
     *  @param \Illuminate\Support\Collection<int, City> $cities
     *  @return list<User>
     */
    private function presentationAgents($departments, $cities): array
    {
        $profiles = [
            ['Nadia El Fassi', 'ECLAIRAGE', 2],
            ['Omar Benchekroun', 'VOIRIE', 1],
            ['Imane Berrada', 'PROPRETE', 3],
            ['Mehdi Alaoui', 'ASSAINISSEMENT', 4],
            ['Kenza Tazi', 'ESPACES_VERTS', 5],
        ];
        $departmentsByCode = Department::query()->active()->get()->keyBy('code');
        $agents = [];

        foreach ($profiles as $index => [$name, $departmentCode, $cityIndex]) {
            $department = $departmentsByCode->get($departmentCode) ?? $departments[$index % $departments->count()];
            $city = $cities[$cityIndex % $cities->count()];
            $agents[] = User::query()->updateOrCreate(
                ['email' => sprintf('presentation.agent%02d@urbancare.ma', $index + 1)],
                [
                    'name' => $name,
                    'phone' => sprintf('+212 600 200 %03d', $index + 1),
                    'password' => 'DemoAgent@2026',
                    'role' => UserRole::AGENT->value,
                    'department_id' => $department->id,
                    'city_id' => $city->id,
                    'address' => 'Antenne municipale, '.$city->name.', Maroc',
                    'locale' => 'fr',
                    'is_active' => true,
                ]
            );
        }

        return $agents;
    }

    /** @param \Illuminate\Support\Collection<int, City> $cities
     *  @return list<User>
     */
    private function presentationCitizens($cities): array
    {
        $names = [
            'Wafa El Khatib', 'Anas El Idrissi', 'Zineb Lahlou', 'Soufiane Bennani', 'Fatima Zahra Amrani',
            'Ayoub Chraibi', 'Leila Mansouri', 'Mehdi Fikri', 'Hajar Bennis', 'Youssef Saidi',
            'Mariam Naciri', 'Rami Belhaj', 'Ghita Kabbaj', 'Amine Ouazzani', 'Kenza Tahiri',
        ];
        $citizens = [];

        foreach ($names as $index => $name) {
            $city = $cities[($index * 3 + 1) % $cities->count()];
            $citizens[] = User::query()->updateOrCreate(
                ['email' => sprintf('presentation.citizen%02d@urbancare.ma', $index + 1)],
                [
                    'name' => $name,
                    'phone' => sprintf('+212 600 300 %03d', $index + 1),
                    'password' => 'DemoCitizen@2026',
                    'role' => UserRole::DECLARANT->value,
                    'department_id' => null,
                    'city_id' => $city->id,
                    'address' => 'Quartier résidentiel, '.$city->name.', Maroc',
                    'locale' => 'fr',
                    'is_active' => true,
                ]
            );
        }

        return $citizens;
    }

    private function seedUniqueProfilePhotos(): void
    {
        $femaleFirstNames = [
            'aya', 'chaimae', 'dounia', 'fatima', 'ghita', 'hajar', 'hind', 'imane', 'kenza', 'khadija', 'leila',
            'lina', 'mariam', 'meryem', 'nadia', 'nisrine', 'nour', 'oumaima', 'rania', 'rim', 'sara', 'salma', 'wafa', 'zineb',
        ];
        $demoUsers = User::query()
            ->where(fn ($query) => $query->where('email', 'like', 'demo.admin%@urbancare.ma')
                ->orWhere('email', 'like', 'demo.agent%@urbancare.ma')
                ->orWhere('email', 'like', 'demo.citizen%@urbancare.ma')
                ->orWhere('email', 'like', 'presentation.%@urbancare.ma'))
            ->orderBy('id')
            ->get();

        $indices = ['men' => 0, 'women' => 0];
        foreach ($demoUsers as $user) {
            $firstName = mb_strtolower(Str::before($user->name, ' '));
            $gender = in_array($firstName, $femaleFirstNames, true) ? 'women' : 'men';
            $indices[$gender]++;
            $fileName = sprintf('%s-%02d.jpg', $gender, $indices[$gender]);
            $source = resource_path('demo-assets/profiles/'.$fileName);

            if (! is_file($source)) {
                throw new LogicException('Missing local demo profile photograph: '.$fileName);
            }

            $path = 'profile-photos/demo/'.$user->id.'.jpg';
            Storage::disk('local')->put($path, file_get_contents($source));
            $user->forceFill(['profile_photo_path' => $path])->saveQuietly();
        }
    }

    /** @return array<string, true> */
    private function installReportPhotoAssets(): array
    {
        $files = [
            'road-pothole.jpg', 'road-repair.jpg', 'road-warning.jpg', 'waste-fes.jpg', 'waste-azemmour.jpg',
            'lighting-broken.jpg', 'lighting-lamppost.jpg', 'sidewalk-broken.jpg', 'sidewalk-cracked.jpg',
            'water-leak.jpg', 'water-main.jpg', 'garden-pruning.jpg', 'garden-worker.jpg', 'drainage-overflow.jpg',
            'drainage-flooding.jpg', 'sign-damaged.jpg', 'sign-adana.jpg', 'street-marrakech.jpg',
        ];
        $disk = Storage::disk('report-photos');

        foreach ($files as $file) {
            $source = resource_path('demo-assets/reports/'.$file);
            if (! is_file($source)) {
                throw new LogicException('Missing local demo report photograph: '.$file);
            }

            $path = 'demo/assets/'.$file;
            if (! $disk->exists($path)) {
                $disk->put($path, file_get_contents($source));
            }
        }

        return array_fill_keys($files, true);
    }

    private function localizeLegacyDemoReport(Report $report, int $index): void
    {
        $neighborhood = $report->neighborhood;
        $street = $this->streets()[$index % count($this->streets())];
        $copy = $this->reportCopy($report->category->slug, $neighborhood->name, $street, $index + 300);
        $report->forceFill([
            'title' => $copy['title'],
            'description' => $copy['description'],
            'rejection_reason' => $report->status === ReportStatus::REJECTED
                ? 'Après vérification, ce point est situé hors du domaine public communal ou correspond à un signalement déjà enregistré. Le dossier est clôturé avec cette explication.'
                : null,
            'resolution_note' => $report->status === ReportStatus::RESOLVED
                ? 'Les agents municipaux ont réalisé l’intervention prévue, sécurisé les abords et vérifié sur place que le problème était résolu.'
                : null,
        ])->saveQuietly();
    }

    /** @param array<string, true> $imageAssets */
    private function attachReportPhotos(Report $report, int $index, array $imageAssets, $imageDisk): void
    {
        $categorySlug = $report->category->slug;
        $initialFiles = match ($categorySlug) {
            'voirie-nids-de-poule' => ['road-pothole.jpg', 'road-warning.jpg', 'road-repair.jpg'],
            'eclairage-public-defectueux' => ['lighting-broken.jpg', 'lighting-lamppost.jpg'],
            'proprete-dechets-urbains' => ['waste-fes.jpg', 'waste-azemmour.jpg'],
            'assainissement-fuites-eau' => ['water-leak.jpg', 'water-main.jpg', 'drainage-overflow.jpg'],
            'espaces-verts-arbres' => ['garden-pruning.jpg', 'garden-worker.jpg'],
            'trottoirs-mobilier-urbain' => ['sidewalk-broken.jpg', 'sidewalk-cracked.jpg'],
            default => ['sign-damaged.jpg', 'sign-adana.jpg'],
        };
        $resolutionFiles = match ($categorySlug) {
            'voirie-nids-de-poule' => ['road-repair.jpg'],
            'eclairage-public-defectueux' => ['lighting-lamppost.jpg'],
            'proprete-dechets-urbains' => ['street-marrakech.jpg'],
            'assainissement-fuites-eau' => ['water-main.jpg'],
            'espaces-verts-arbres' => ['garden-worker.jpg'],
            'trottoirs-mobilier-urbain' => ['sidewalk-cracked.jpg'],
            default => ['street-marrakech.jpg'],
        };

        $initialFile = $initialFiles[$index % count($initialFiles)];
        $isPublic = $report->isPubliclyVisible();
        $this->upsertImage($report, $initialFile, ReportImageType::INITIAL, $isPublic, $index);

        if ($report->status === ReportStatus::RESOLVED) {
            $resolutionFile = $resolutionFiles[$index % count($resolutionFiles)];
            $this->upsertImage($report, $resolutionFile, ReportImageType::RESOLUTION, true, $index + 900);
        }
    }

    private function upsertImage(Report $report, string $file, ReportImageType $type, bool $isPublic, int $index): void
    {
        $path = 'demo/assets/'.$file;
        $size = Storage::disk('report-photos')->size($path);
        $image = ReportImage::query()->updateOrCreate(
            ['report_id' => $report->id, 'image_type' => $type->value, 'image_path' => $path],
            [
                'user_id' => $report->reporter_id,
                'original_name' => $type === ReportImageType::INITIAL ? 'photo-signalement-'.($index + 1).'.jpg' : 'photo-apres-intervention-'.($index + 1).'.jpg',
                'mime_type' => 'image/jpeg',
                'file_size' => $size,
                'is_public' => $isPublic,
            ]
        );
        $createdAt = $type === ReportImageType::RESOLUTION ? ($report->resolved_at ?? $report->created_at) : $report->created_at;
        $image->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();
    }

    private function seedReportHistory(
        Report $report,
        User $reporter,
        ?User $agent,
        User $admin,
        ReportStatus $status,
        Carbon $createdAt,
        ?Carbon $validatedAt,
        ?Carbon $startedAt,
        ?Carbon $resolvedAt,
        ?Carbon $rejectedAt,
    ): void {
        $history = [ReportStatus::RECEIVED];
        if (in_array($status, [ReportStatus::VALIDATED, ReportStatus::IN_PROGRESS, ReportStatus::RESOLVED], true)) {
            $history[] = ReportStatus::VALIDATED;
        }
        if (in_array($status, [ReportStatus::IN_PROGRESS, ReportStatus::RESOLVED], true)) {
            $history[] = ReportStatus::IN_PROGRESS;
        }
        $history[] = match ($status) {
            ReportStatus::RESOLVED => ReportStatus::RESOLVED,
            ReportStatus::REJECTED => ReportStatus::REJECTED,
            default => $status,
        };
        $history = array_values(array_unique($history, SORT_REGULAR));
        $actor = $reporter;
        $previous = null;

        foreach ($history as $step => $toStatus) {
            $changedAt = match ($toStatus) {
                ReportStatus::RECEIVED => $createdAt,
                ReportStatus::VALIDATED => $validatedAt ?? $createdAt,
                ReportStatus::IN_PROGRESS => $startedAt ?? $createdAt,
                ReportStatus::RESOLVED => $resolvedAt ?? $createdAt,
                ReportStatus::REJECTED => $rejectedAt ?? $createdAt,
            };
            $changer = $step === 0 ? $reporter : ($toStatus === ReportStatus::VALIDATED ? $admin : ($agent ?? $admin));
            $comment = match ($toStatus) {
                ReportStatus::RECEIVED => 'Signalement reçu avec une localisation et une photographie pour instruction.',
                ReportStatus::VALIDATED => 'La demande a été vérifiée et transmise au service municipal compétent.',
                ReportStatus::IN_PROGRESS => 'Une équipe de terrain a commencé l’intervention et informera le déclarant de son avancement.',
                ReportStatus::RESOLVED => $report->resolution_note,
                ReportStatus::REJECTED => 'Le motif de clôture a été communiqué au déclarant : '.$report->rejection_reason,
            };
            $historyRow = ReportStatusHistory::query()->firstOrCreate(
                ['report_id' => $report->id, 'to_status' => $toStatus->value, 'comment' => $comment],
                ['changed_by' => $changer->id, 'from_status' => $previous?->value]
            );
            $historyRow->forceFill(['changed_by' => $changer->id, 'from_status' => $previous?->value, 'created_at' => $changedAt, 'updated_at' => $changedAt])->saveQuietly();
            $previous = $toStatus;
        }
    }

    private function seedConversation(Report $report, User $reporter, ?User $agent, User $admin, ReportStatus $status, Carbon $createdAt, int $index): void
    {
        $citizenContent = [
            'La photo montre bien le problème depuis le trottoir. Merci de me tenir informé de la suite donnée à la demande.',
            'Le problème est particulièrement visible le matin et gêne les habitants qui passent par cette rue.',
            'J’ai ajouté la localisation exacte du point concerné afin de faciliter le contrôle de l’équipe municipale.',
            'Plusieurs riverains ont constaté la même situation. Une intervention rapide permettrait de sécuriser le passage.',
        ][$index % 4];
        $citizenCommentAt = $createdAt->copy()->addMinutes(12);
        $this->upsertComment($report, $reporter, $citizenContent, $index, $citizenCommentAt);
        $commentRecipient = $agent ?? $admin;
        $this->upsertCommentNotification($report, $commentRecipient, $reporter->publicCommentName(), $citizenContent, 'citizen-comment', $citizenCommentAt, $index % 3 === 0);

        if ($agent) {
            $agentContent = $status === ReportStatus::RESOLVED
                ? 'L’équipe est intervenue et a terminé les travaux. Le site a été contrôlé après l’intervention.'
                : 'La demande a été prise en charge par notre équipe. Une vérification sur place est programmée et nous vous tiendrons informé.';
            $agentCommentAt = $createdAt->copy()->addDay();
            $this->upsertComment($report, $agent, $agentContent, $index + 1000, $agentCommentAt);
            $this->upsertCommentNotification($report, $reporter, $agent->publicCommentName(), $agentContent, 'agent-comment', $agentCommentAt, $index % 4 === 1);
        } elseif ($status === ReportStatus::REJECTED) {
            $rejectionContent = 'Après contrôle, le point se trouve hors du domaine public ou fait déjà l’objet d’un dossier existant. Le motif complet est indiqué dans le suivi du signalement.';
            $rejectionCommentAt = $createdAt->copy()->addHours(8);
            $this->upsertComment($report, $admin, $rejectionContent, $index + 2000, $rejectionCommentAt, false);
            $this->upsertCommentNotification($report, $reporter, $admin->publicCommentName(), $rejectionContent, 'rejection-comment', $rejectionCommentAt, true);
        }
    }

    private function upsertCommentNotification(Report $report, User $recipient, string $author, string $content, string $event, Carbon $createdAt, bool $unread): void
    {
        $this->upsertNotification($recipient, $report, $event, 'new_comment', [
            'type' => 'new_comment',
            'report_id' => $report->id,
            'reference' => $report->reference,
            'title' => $report->title,
            'commenter' => $author,
            'subject' => 'Nouveau commentaire sur un signalement',
            'message' => Str::limit($content, 180),
            'url' => $recipient->isAgent() ? route('agent.reports.show', $report) : route('citizen.reports.show', $report),
        ], $createdAt, $unread);
    }

    private function upsertComment(Report $report, User $user, string $content, int $tokenNumber, Carbon $createdAt, bool $isPublic = true): void
    {
        $token = $this->stableUuid('comment:'.$report->reference.':'.$user->email.':'.$tokenNumber);
        $comment = Comment::query()->updateOrCreate(
            ['report_id' => $report->id, 'user_id' => $user->id, 'submission_token' => $token],
            ['content' => $content, 'is_internal' => false, 'is_public' => $isPublic]
        );
        $comment->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();
    }

    private function seedReaction(Report $report, User $reporter, int $index): void
    {
        if (! $report->isPubliclyVisible()) {
            return;
        }

        Reaction::query()->updateOrCreate(
            ['user_id' => $reporter->id, 'report_id' => $report->id],
            ['comment_id' => null, 'reaction_type' => [ReactionType::LIKE, ReactionType::SUPPORT, ReactionType::LOVE][$index % 3]->value]
        );
    }

    private function seedCitizenNotification(Report $report, User $citizen, ReportStatus $status, Carbon $createdAt, int $index): void
    {
        $eventKind = $status->value;
        $label = $status->label();
        $subject = match ($status) {
            ReportStatus::RECEIVED => 'Signalement enregistré (#'.$report->reference.')',
            ReportStatus::VALIDATED => 'Signalement validé (#'.$report->reference.')',
            ReportStatus::IN_PROGRESS => 'Intervention en cours (#'.$report->reference.')',
            ReportStatus::RESOLVED => 'Votre signalement a été résolu !',
            ReportStatus::REJECTED => 'Signalement rejeté (#'.$report->reference.')',
        };
        $message = match ($status) {
            ReportStatus::RECEIVED => 'Votre demande « '.$report->title.' » a bien été reçue et sera examinée par le service compétent.',
            ReportStatus::VALIDATED => 'Votre signalement a été vérifié et transmis à l’équipe municipale concernée.',
            ReportStatus::IN_PROGRESS => 'Une équipe de terrain intervient actuellement sur votre signalement.',
            ReportStatus::RESOLVED => 'Les travaux ont été terminés. Vous pouvez consulter les informations et la photo après intervention.',
            ReportStatus::REJECTED => 'Votre signalement a été clôturé après vérification. Motif : '.$report->rejection_reason,
        };
        $type = $status === ReportStatus::RESOLVED ? 'report_resolved' : 'report_status';

        $this->upsertNotification($citizen, $report, 'citizen-status', $type, [
            'type' => $type,
            'event_kind' => $eventKind,
            'report_id' => $report->id,
            'reference' => $report->reference,
            'title' => $report->title,
            'category' => $report->category->name,
            'status' => $status->value,
            'status_label' => $label,
            'rejection_reason' => $status === ReportStatus::REJECTED ? $report->rejection_reason : null,
            'subject' => $subject,
            'message' => $message,
            'url' => route('citizen.reports.show', $report),
        ], $createdAt->copy()->addHours(2), $index % 4 === 0);
    }

    private function seedAgentAssignmentNotification(Report $report, User $agent, Carbon $createdAt, int $index): void
    {
        $this->upsertNotification($agent, $report, 'agent-assigned', 'report_assigned', [
            'type' => 'report_assigned',
            'report_id' => $report->id,
            'reference' => $report->reference,
            'title' => $report->title,
            'category' => $report->category->name,
            'status' => $report->status->value,
            'subject' => 'Nouveau signalement affecté',
            'message' => 'Le dossier '.$report->reference.' vous a été affecté pour le suivi du service municipal.',
            'url' => route('agent.reports.show', $report),
        ], $createdAt->copy()->addHours(3), $index % 3 === 0);
    }

    private function seedRatingsAndNotifications(User $admin): void
    {
        $resolvedReports = Report::query()
            ->where('is_demo', true)
            ->where('status', ReportStatus::RESOLVED->value)
            ->whereNotNull('assigned_agent_id')
            ->with(['reporter', 'assignedAgent', 'category'])
            ->orderBy('created_at')
            ->get();

        foreach ($resolvedReports as $index => $report) {
            $scores = [
                'service_quality' => 4 + ($index % 2),
                'communication' => 3 + ($index % 3),
                'response_time' => 4 + (($index + 1) % 2),
                'professionalism' => 4 + ($index % 2),
                'satisfaction' => 3 + (($index + 2) % 3),
            ];
            $overall = round(array_sum($scores) / count($scores), 2);
            $rating = AgentRating::query()->updateOrCreate(
                ['citizen_id' => $report->reporter_id, 'report_id' => $report->id],
                array_merge($scores, [
                    'agent_id' => $report->assigned_agent_id,
                    'overall_rating' => $overall,
                    'comment' => [
                        'Intervention efficace et échanges clairs avec l’équipe. La situation a été corrigée dans le délai annoncé.',
                        'Agent ponctuel et professionnel. La réparation est propre et les abords ont été remis en état.',
                        'Bonne prise en charge du dossier, avec un suivi utile jusqu’à la confirmation de la résolution.',
                        'Le problème a été traité sérieusement et le résultat a été vérifié sur place.',
                    ][$index % 4],
                    'review_hidden_at' => null,
                    'moderated_by' => null,
                    'moderation_reason' => null,
                ])
            );
            $ratedAt = ($report->resolved_at ?? $report->created_at)->copy()->addHours(6 + ($index % 12));
            $rating->forceFill(['created_at' => $ratedAt, 'updated_at' => $ratedAt])->saveQuietly();

            $this->upsertNotification($report->assignedAgent, $report, 'rating-received', 'new_rating', [
                'type' => 'new_rating',
                'report_id' => $report->id,
                'reference' => $report->reference,
                'title' => $report->title,
                'rating' => $overall,
                'subject' => 'Nouvel avis citoyen reçu',
                'message' => 'Un citoyen a évalué votre intervention sur « '.$report->title.' ».',
                'url' => route('agent.reports.show', $report),
            ], $ratedAt, $index % 4 === 1);
        }
    }

    private function upsertNotification(User $user, Report $report, string $event, string $type, array $data, Carbon $createdAt, bool $unread): void
    {
        $data['demo'] = 'presentation';
        $id = $this->stableUuid('notification:'.$user->id.':'.$report->reference.':'.$event);
        DB::table('notifications')->updateOrInsert(
            ['id' => $id],
            [
                'type' => $type,
                'notifiable_type' => User::class,
                'notifiable_id' => $user->id,
                'data' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'read_at' => $unread ? null : $createdAt->copy()->addHours(1),
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]
        );
    }

    private function stableUuid(string $value): string
    {
        $hex = substr(hash('sha256', $value), 0, 32);
        return substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-4'.substr($hex, 13, 3).'-a'.substr($hex, 17, 3).'-'.substr($hex, 20, 12);
    }

    /** @return list<string> */
    private function streets(): array
    {
        return [
            'Avenue Mohammed V', 'Rue Ibn Sina', 'Boulevard Hassan II', 'Avenue Al Massira',
            'Rue des FAR', 'Boulevard Zerktouni', 'Avenue Fal Ould Oumeir', 'Rue Moulay Ismaïl',
        ];
    }

    /** @return array{title: string, description: string} */
    private function reportCopy(string $slug, string $neighborhood, string $street, int $index): array
    {
        $variants = [
            'voirie-nids-de-poule' => [
                ['Nid-de-poule profond à proximité du passage piéton', 'Une cavité s’est formée dans la chaussée sur '.$street.', dans le quartier '.$neighborhood.'. Elle s’élargit après les passages répétés et oblige les automobilistes à faire un écart brusque. La zone est signalée avant le carrefour et mérite une réparation pour éviter les chutes et les dégâts aux véhicules.'],
                ['Affaissement de chaussée devant les commerces du quartier', 'Le revêtement s’est affaissé à hauteur de '.$street.', quartier '.$neighborhood.'. Une flaque masque partiellement le défaut par temps de pluie. Les habitants demandent un contrôle de la structure et un rebouchage durable, car les deux roues circulent à proximité.'],
                ['Revêtement fissuré sur une voie très fréquentée', 'Plusieurs fissures et un trou de bord de chaussée sont visibles sur '.$street.', à '.$neighborhood.'. Les bus et véhicules lourds passent à cet endroit tout au long de la journée. Le bord de la chaussée se désagrège et les gravillons se dispersent vers le trottoir.'],
            ],
            'eclairage-public-defectueux' => [
                ['Lampadaire hors service près de l’arrêt de bus', 'Le candélabre situé sur '.$street.', quartier '.$neighborhood.', ne s’allume plus depuis plusieurs soirs. L’arrêt de bus et le cheminement piéton restent dans l’obscurité après la tombée de la nuit. Merci de contrôler la lampe, le boîtier et le raccordement électrique.'],
                ['Éclairage intermittent sur le boulevard du quartier', 'Plusieurs habitants signalent une panne intermittente du lampadaire de '.$street.' à '.$neighborhood.'. La lumière clignote puis s’éteint, ce qui réduit la visibilité au niveau du passage piéton. Une vérification du luminaire et de son alimentation est souhaitée.'],
                ['Câble apparent au pied d’un candélabre', 'Un câble est visible à la base du candélabre public de '.$street.', dans le quartier '.$neighborhood.'. L’installation se trouve près d’un cheminement piéton et présente un risque de contact. Merci de sécuriser rapidement le coffret et de vérifier le circuit d’éclairage.'],
            ],
            'proprete-dechets-urbains' => [
                ['Dépôt de déchets ménagers au coin de la rue', 'Des sacs et cartons s’accumulent depuis plusieurs jours au croisement de '.$street.' et de la rue voisine, à '.$neighborhood.'. Le dépôt gêne le passage sur le trottoir et attire des animaux. Les riverains demandent une collecte et un contrôle de la fréquence de passage des équipes.'],
                ['Bacs de collecte débordants près du marché', 'Les bacs situés sur '.$street.', quartier '.$neighborhood.', sont pleins et plusieurs sacs restent déposés au sol. Le vent disperse les emballages sur la voie et l’accès au commerce voisin est réduit. Une collecte supplémentaire et le nettoyage du point sont nécessaires.'],
                ['Gravats abandonnés sur le trottoir', 'Un dépôt de gravats et d’encombrants occupe une partie du trottoir de '.$street.' à '.$neighborhood.'. Les piétons doivent contourner les débris en passant près de la circulation. Merci de faire évacuer les matériaux et de rappeler les consignes de dépôt aux riverains.'],
            ],
            'assainissement-fuites-eau' => [
                ['Fuite d’eau persistante à proximité d’un regard', 'De l’eau s’écoule en continu au niveau du regard situé sur '.$street.', quartier '.$neighborhood.'. Une zone humide s’étend vers la chaussée et reste glissante pour les piétons. Merci de vérifier la conduite et l’évacuation afin d’éviter un affaissement du revêtement.'],
                ['Regard d’évacuation obstrué après les dernières pluies', 'Le regard sur '.$street.' à '.$neighborhood.' est obstrué par des feuilles et des déchets. L’eau pluviale stagne contre le trottoir et déborde lors des averses. Un curage et une inspection du conduit permettraient de rétablir l’écoulement normal.'],
                ['Eaux stagnantes autour d’un tampon d’assainissement', 'Une flaque persistante entoure le tampon d’assainissement de '.$street.', quartier '.$neighborhood.'. Une odeur se dégage du point et l’eau reste présente même plusieurs heures après la pluie. Merci de contrôler l’étanchéité du regard et l’état du réseau.'],
            ],
            'espaces-verts-arbres' => [
                ['Branche fragilisée au-dessus d’une allée publique', 'Une branche basse et fragilisée surplombe l’allée du jardin de '.$neighborhood.', près de '.$street.'. Elle gêne le passage des poussettes et pourrait tomber par vent fort. Un élagage raisonné et un contrôle de l’arbre sont demandés pour préserver la sécurité des usagers.'],
                ['Arrosage en panne dans le jardin du quartier', 'Le système d’arrosage du petit espace vert de '.$neighborhood.' ne fonctionne plus depuis plusieurs jours. Plusieurs plantations se dessèchent et une fuite semble présente près du regard d’alimentation, côté '.$street.'. Merci de vérifier le réseau et les programmateurs.'],
                ['Banc détérioré et plantations abîmées dans le parc', 'Un banc est endommagé et plusieurs jeunes plants ont été arrachés dans le jardin public de '.$neighborhood.', près de '.$street.'. Les vis du banc dépassent et peuvent accrocher les vêtements. Une remise en état du mobilier et un passage d’entretien sont souhaités.'],
            ],
            'trottoirs-mobilier-urbain' => [
                ['Dalles de trottoir soulevées devant l’école', 'Plusieurs dalles se sont soulevées sur le trottoir de '.$street.', quartier '.$neighborhood.'. L’irrégularité est difficile à repérer à la sortie de l’école et présente un risque de chute, notamment pour les personnes âgées. Une reprise du niveau et un contrôle du bord de chaussée sont demandés.'],
                ['Potelet arraché et fixation métallique exposée', 'Un potelet manque à l’entrée du passage piéton sur '.$street.' à '.$neighborhood.'. La fixation métallique reste apparente et réduit l’espace libre du trottoir. Merci de retirer ou protéger la pièce saillante et de remettre le mobilier en place.'],
                ['Trottoir fissuré et difficilement accessible', 'Le cheminement piéton est fissuré et partiellement affaissé sur '.$street.', quartier '.$neighborhood.'. Les personnes en fauteuil doivent contourner la zone par la chaussée. Une réparation accessible et durable permettrait de rétablir la continuité du passage.'],
            ],
            'signalisation-routiere' => [
                ['Panneau de priorité incliné à l’approche du carrefour', 'Le panneau de priorité situé sur '.$street.', quartier '.$neighborhood.', est incliné et partiellement masqué par une branche. Les conducteurs qui arrivent du carrefour voisin ne voient pas clairement l’indication. Merci de redresser le support et de vérifier sa fixation.'],
                ['Marquage du passage piéton devenu peu visible', 'Le marquage au sol du passage piéton de '.$street.' à '.$neighborhood.' est fortement effacé. Les véhicules ralentissent tardivement, surtout le soir lorsque l’éclairage est faible. Un renouvellement de la peinture et un contrôle des panneaux sont souhaités.'],
                ['Feu de signalisation en panne au carrefour', 'Le feu de signalisation au croisement de '.$street.' et de l’avenue voisine reste éteint depuis ce matin. La circulation est dense et les piétons traversent sans indication claire. Merci de sécuriser le carrefour et de contrôler l’armoire de commande.'],
            ],
        ];

        [$title, $description] = $variants[$slug][$index % count($variants[$slug])];

        return ['title' => $title, 'description' => $description];
    }

    private function statusForIndex(int $index): ReportStatus
    {
        return match (true) {
            $index < 12 => ReportStatus::RECEIVED,
            $index < 26 => ReportStatus::VALIDATED,
            $index < 42 => ReportStatus::IN_PROGRESS,
            $index < 62 => ReportStatus::RESOLVED,
            default => ReportStatus::REJECTED,
        };
    }
}
