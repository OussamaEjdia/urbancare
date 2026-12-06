<?php

namespace Database\Seeders;

use App\Enums\ReportImageType;
use App\Enums\ReportPriority;
use App\Enums\ReportStatus;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Department;
use App\Models\Neighborhood;
use App\Models\Report;
use App\Models\ReportAssignment;
use App\Models\ReportImage;
use App\Models\ReportStatusHistory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DemoReportSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('DemoReportSeeder skipped outside local/testing.');

            return;
        }

        if (Report::query()->where('is_demo', true)->exists()) {
            return;
        }

        $admin = User::query()->where('email', 'admin@urbancare.ma')->first();
        $citizen1 = User::query()->where('email', 'citoyen@urbancare.ma')->first();
        $citizen2 = User::query()->where('email', 'fatima.citoyenne@urbancare.ma')->first();

        $agents = User::query()->agents()->get()->keyBy('email');
        $categories = Category::query()->pluck('id', 'slug');
        $departments = Department::query()->pluck('id', 'code');
        $neighborhoods = Neighborhood::query()->pluck('id', 'slug');

        if (! $admin || ! $citizen1 || ! $citizen2) {
            return;
        }

        // Generate valid local PNG files for demo report images
        $demoInitialPath = $this->ensureDemoPng('demo/demo-initial.png', [180, 60, 45], [230, 145, 70]);
        $demoResolutionPath = $this->ensureDemoPng('demo/demo-resolution.png', [21, 128, 61], [16, 185, 129]);

        $samples = [
            [
                'reference' => 'URB-1001',
                'reporter_id' => $citizen1->id,
                'category_slug' => 'voirie-nids-de-poule',
                'neighborhood_slug' => 'casablanca-maarif',
                'dept_code' => 'VOIRIE',
                'agent_email' => 'voirie.agent@urbancare.ma',
                'title' => '[Démo] Affaissement de chaussée Boulevard Zerktouni',
                'description' => 'Donnée de démonstration : affaissement important de la voie droite causant un ralentissement du trafic et un risque pour les deux-roues.',
                'address' => 'Boulevard Zerktouni, Maârif, Casablanca',
                'latitude' => 33.5841200,
                'longitude' => -7.6324100,
                'priority' => ReportPriority::HIGH->value,
                'status' => ReportStatus::RESOLVED->value,
                'days_ago' => 14,
                'resolved_days_ago' => 11,
                'resolution_note' => 'Chaussée rabotée, remblayée et enrobé à chaud appliqué par l’équipe voirie.',
            ],
            [
                'reference' => 'URB-1002',
                'reporter_id' => $citizen2->id,
                'category_slug' => 'eclairage-public-defectueux',
                'neighborhood_slug' => 'rabat-agdal',
                'dept_code' => 'ECLAIRAGE',
                'agent_email' => 'eclairage.agent@urbancare.ma',
                'title' => '[Démo] Trois lampadaires éteints Avenue Fal Ould Oumeir',
                'description' => 'Donnée de démonstration : coupure d’éclairage public sur environ 120 mètres devant les commerces et le passage piéton.',
                'address' => 'Avenue Fal Ould Oumeir, Agdal, Rabat',
                'latitude' => 34.0008400,
                'longitude' => -6.8479500,
                'priority' => ReportPriority::HIGH->value,
                'status' => ReportStatus::IN_PROGRESS->value,
                'days_ago' => 5,
            ],
            [
                'reference' => 'URB-1003',
                'reporter_id' => $citizen1->id,
                'category_slug' => 'proprete-dechets-urbains',
                'neighborhood_slug' => 'marrakech-gueliz',
                'dept_code' => 'PROPRETE',
                'agent_email' => 'proprete.agent@urbancare.ma',
                'title' => '[Démo] Débordement de points de collecte près du Jardin Harti',
                'description' => 'Donnée de démonstration : accumulation de déchets verts et d’emballages autour des conteneurs enterrés.',
                'address' => 'Avenue Mohammed V, Guéliz, Marrakech',
                'latitude' => 31.6358000,
                'longitude' => -8.0108000,
                'priority' => ReportPriority::NORMAL->value,
                'status' => ReportStatus::VALIDATED->value,
                'days_ago' => 3,
            ],
            [
                'reference' => 'URB-1004',
                'reporter_id' => $citizen2->id,
                'category_slug' => 'assainissement-fuites-eau',
                'neighborhood_slug' => 'fes-ville-nouvelle',
                'dept_code' => 'ASSAINISSEMENT',
                'agent_email' => 'assainissement.agent@urbancare.ma',
                'title' => '[Démo] Regard d’évacuation pluviale obstrué Avenue Hassan II',
                'description' => 'Donnée de démonstration : stagnation d’eau pluviale suite à l’obstruction du regard d’angle.',
                'address' => 'Avenue Hassan II, Ville Nouvelle, Fès',
                'latitude' => 34.0351000,
                'longitude' => -5.0021000,
                'priority' => ReportPriority::URGENT->value,
                'status' => ReportStatus::RESOLVED->value,
                'days_ago' => 22,
                'resolved_days_ago' => 19,
                'resolution_note' => 'Curage hydrodynamique effectué et grille remplacée.',
            ],
            [
                'reference' => 'URB-1005',
                'reporter_id' => $citizen1->id,
                'category_slug' => 'signalisation-routiere',
                'neighborhood_slug' => 'tanger-malabata',
                'dept_code' => null,
                'agent_email' => null,
                'title' => '[Démo] Panneau Stop renversé sur la Corniche',
                'description' => 'Donnée de démonstration : panneau de signalisation plié à l’intersection secondaire menant vers Malabata.',
                'address' => 'Boulevard Mohammed VI, Malabata, Tanger',
                'latitude' => 35.7749000,
                'longitude' => -5.7842000,
                'priority' => ReportPriority::HIGH->value,
                'status' => ReportStatus::RECEIVED->value,
                'days_ago' => 1,
            ],
            [
                'reference' => 'URB-1006',
                'reporter_id' => $citizen2->id,
                'category_slug' => 'trottoirs-mobilier-urbain',
                'neighborhood_slug' => 'agadir-talborjt',
                'dept_code' => 'TRAVAUX_PUBLICS',
                'agent_email' => null,
                'title' => '[Démo] Bordure de trottoir endommagée Place des Martyrs',
                'description' => 'Donnée de démonstration : plusieurs dalles descellées sur l’allée piétonne principale.',
                'address' => 'Quartier Talborjt, Agadir',
                'latitude' => 30.4274000,
                'longitude' => -9.5949000,
                'priority' => ReportPriority::NORMAL->value,
                'status' => ReportStatus::VALIDATED->value,
                'days_ago' => 8,
            ],
            [
                'reference' => 'URB-1007',
                'reporter_id' => $citizen1->id,
                'category_slug' => 'espaces-verts-arbres',
                'neighborhood_slug' => 'beni-mellal-centre-ville',
                'dept_code' => 'ESPACES_VERTS',
                'agent_email' => null,
                'title' => '[Démo] Branches cassées menaçant le trottoir Boulevard Mohammed V',
                'description' => 'Donnée de démonstration : suite aux rafales de vent, deux grosses branches gênent le passage piéton.',
                'address' => 'Boulevard Mohammed V, Centre Ville, Beni Mellal',
                'latitude' => 32.3379000,
                'longitude' => -6.3490000,
                'priority' => ReportPriority::NORMAL->value,
                'status' => ReportStatus::RECEIVED->value,
                'days_ago' => 2,
            ],
            [
                'reference' => 'URB-1008',
                'reporter_id' => $citizen2->id,
                'category_slug' => 'voirie-nids-de-poule',
                'neighborhood_slug' => 'fquih-ben-salah-centre-ville',
                'dept_code' => 'VOIRIE',
                'agent_email' => 'voirie.agent@urbancare.ma',
                'title' => '[Démo] Nid-de-poule profond à l’entrée de la Place Al Massira',
                'description' => 'Donnée de démonstration : dégradation de revêtement sur 1,5 mètre nécessitant un rebouchage rapide.',
                'address' => 'Centre Ville, Fquih Ben Salah',
                'latitude' => 32.5019000,
                'longitude' => -6.6881000,
                'priority' => ReportPriority::HIGH->value,
                'status' => ReportStatus::IN_PROGRESS->value,
                'days_ago' => 6,
            ],
            [
                'reference' => 'URB-1009',
                'reporter_id' => $citizen1->id,
                'category_slug' => 'proprete-dechets-urbains',
                'neighborhood_slug' => 'oujda-centre-ville',
                'dept_code' => null,
                'agent_email' => null,
                'title' => '[Démo] Signalement hors compétence municipale (terrain privé clos)',
                'description' => 'Donnée de démonstration illustrant un dossier rejeté avec motif explicite pour le déclarant.',
                'address' => 'Rue Al Mouqawama, Oujda',
                'latitude' => 34.6817000,
                'longitude' => -1.9080000,
                'priority' => ReportPriority::LOW->value,
                'status' => ReportStatus::REJECTED->value,
                'days_ago' => 11,
                'rejection_reason' => 'L’emplacement signalé relève d’une parcelle privée fermée et non du domaine public municipal.',
            ],
            [
                'reference' => 'URB-1010',
                'reporter_id' => $citizen2->id,
                'category_slug' => 'eclairage-public-defectueux',
                'neighborhood_slug' => 'khouribga-centre-ville',
                'dept_code' => 'ECLAIRAGE',
                'agent_email' => 'eclairage.agent@urbancare.ma',
                'title' => '[Démo] Remplacement de projecteur LED Parc Al Massira',
                'description' => 'Donnée de démonstration : extinction intermittente du mât d’éclairage central du parc.',
                'address' => 'Avenue Mohammed VI, Khouribga',
                'latitude' => 32.8814000,
                'longitude' => -6.9062000,
                'priority' => ReportPriority::NORMAL->value,
                'status' => ReportStatus::RESOLVED->value,
                'days_ago' => 32,
                'resolved_days_ago' => 28,
                'resolution_note' => 'Bloc LED et relais crépusculaire remplacés avec succès.',
            ],
        ];

        foreach ($samples as $item) {
            $categoryId = $categories[$item['category_slug']] ?? Category::query()->value('id');
            $neighborhoodId = $neighborhoods[$item['neighborhood_slug']] ?? Neighborhood::query()->value('id');
            $departmentId = $item['dept_code'] ? ($departments[$item['dept_code']] ?? null) : null;
            $agent = $item['agent_email'] ? ($agents[$item['agent_email']] ?? null) : null;

            $createdAt = now()->subDays($item['days_ago']);
            $status = ReportStatus::from($item['status']);
            $validatedAt = in_array($status, [ReportStatus::VALIDATED, ReportStatus::IN_PROGRESS, ReportStatus::RESOLVED], true)
                ? $createdAt->copy()->addHours(4)
                : null;
            $startedAt = in_array($status, [ReportStatus::IN_PROGRESS, ReportStatus::RESOLVED], true)
                ? $createdAt->copy()->addDay()
                : null;
            $resolvedAt = $status === ReportStatus::RESOLVED
                ? now()->subDays($item['resolved_days_ago'] ?? 1)
                : null;
            $rejectedAt = $status === ReportStatus::REJECTED
                ? $createdAt->copy()->addHours(6)
                : null;

            $report = Report::query()->create([
                'reference' => $item['reference'],
                'reporter_id' => $item['reporter_id'],
                'category_id' => $categoryId,
                'neighborhood_id' => $neighborhoodId,
                'department_id' => $departmentId,
                'assigned_agent_id' => $agent?->id,
                'resolved_by_id' => $status === ReportStatus::RESOLVED ? $agent?->id : null,
                'title' => $item['title'],
                'description' => $item['description'],
                'address' => $item['address'],
                'latitude' => $item['latitude'],
                'longitude' => $item['longitude'],
                'priority' => $item['priority'],
                'status' => $status->value,
                'rejection_reason' => $item['rejection_reason'] ?? null,
                'resolution_note' => $item['resolution_note'] ?? null,
                'validated_at' => $validatedAt,
                'started_at' => $startedAt,
                'resolved_at' => $resolvedAt,
                'rejected_at' => $rejectedAt,
                'resolution_notified_at' => $resolvedAt,
                'is_demo' => true,
                'created_at' => $createdAt,
                'updated_at' => $resolvedAt ?? $startedAt ?? $validatedAt ?? $createdAt,
            ]);

            ReportImage::query()->create([
                'report_id' => $report->id,
                'user_id' => $item['reporter_id'],
                'image_path' => $demoInitialPath,
                'original_name' => 'photo-initiale-demo.png',
                'mime_type' => 'image/png',
                'file_size' => Storage::disk('report-photos')->size($demoInitialPath),
                'image_type' => ReportImageType::INITIAL->value,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            if ($status === ReportStatus::RESOLVED && $agent) {
                ReportImage::query()->create([
                    'report_id' => $report->id,
                    'user_id' => $agent->id,
                    'image_path' => $demoResolutionPath,
                    'original_name' => 'photo-resolution-demo.png',
                    'mime_type' => 'image/png',
                    'file_size' => Storage::disk('report-photos')->size($demoResolutionPath),
                    'image_type' => ReportImageType::RESOLUTION->value,
                    'created_at' => $resolvedAt,
                    'updated_at' => $resolvedAt,
                ]);
            }

            ReportStatusHistory::query()->create([
                'report_id' => $report->id,
                'changed_by' => $item['reporter_id'],
                'from_status' => null,
                'to_status' => ReportStatus::RECEIVED->value,
                'comment' => 'Signalement enregistré sur la plateforme.',
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            if ($validatedAt) {
                ReportStatusHistory::query()->create([
                    'report_id' => $report->id,
                    'changed_by' => $admin->id,
                    'from_status' => ReportStatus::RECEIVED->value,
                    'to_status' => ReportStatus::VALIDATED->value,
                    'comment' => 'Signalement vérifié et validé par l’administration.',
                    'created_at' => $validatedAt,
                    'updated_at' => $validatedAt,
                ]);
            }

            if ($departmentId) {
                ReportAssignment::query()->create([
                    'report_id' => $report->id,
                    'department_id' => $departmentId,
                    'agent_id' => $agent?->id,
                    'assigned_by' => $admin->id,
                    'note' => 'Affectation de démonstration au service technique compétent.',
                    'is_current' => true,
                    'created_at' => $validatedAt ?? $createdAt,
                    'updated_at' => $validatedAt ?? $createdAt,
                ]);
            }

            if ($startedAt && $agent) {
                ReportStatusHistory::query()->create([
                    'report_id' => $report->id,
                    'changed_by' => $agent->id,
                    'from_status' => ReportStatus::VALIDATED->value,
                    'to_status' => ReportStatus::IN_PROGRESS->value,
                    'comment' => 'Intervention prise en charge par l’équipe terrain.',
                    'created_at' => $startedAt,
                    'updated_at' => $startedAt,
                ]);
            }

            if ($resolvedAt && $agent) {
                ReportStatusHistory::query()->create([
                    'report_id' => $report->id,
                    'changed_by' => $agent->id,
                    'from_status' => ReportStatus::IN_PROGRESS->value,
                    'to_status' => ReportStatus::RESOLVED->value,
                    'comment' => $item['resolution_note'] ?? 'Problème réparé.',
                    'created_at' => $resolvedAt,
                    'updated_at' => $resolvedAt,
                ]);

                Comment::query()->create([
                    'report_id' => $report->id,
                    'user_id' => $agent->id,
                    'content' => 'Intervention terminée sur site. Merci pour votre vigilance citoyenne.',
                    'is_internal' => false,
                    'created_at' => $resolvedAt,
                    'updated_at' => $resolvedAt,
                ]);

                Comment::query()->create([
                    'report_id' => $report->id,
                    'user_id' => $agent->id,
                    'content' => 'Note interne : bon d’intervention validé et clôturé dans le registre technique.',
                    'is_internal' => true,
                    'created_at' => $resolvedAt,
                    'updated_at' => $resolvedAt,
                ]);
            }

            if ($rejectedAt) {
                ReportStatusHistory::query()->create([
                    'report_id' => $report->id,
                    'changed_by' => $admin->id,
                    'from_status' => ReportStatus::RECEIVED->value,
                    'to_status' => ReportStatus::REJECTED->value,
                    'comment' => $item['rejection_reason'],
                    'created_at' => $rejectedAt,
                    'updated_at' => $rejectedAt,
                ]);
            }
        }
    }

    /**
     * Generates a valid PNG image on disk using PHP's built-in zlib (no GD dependency required).
     *
     * @param  array{int, int, int}  $bg
     * @param  array{int, int, int}  $accent
     */
    private function ensureDemoPng(string $relativePath, array $bg, array $accent): string
    {
        $disk = Storage::disk('report-photos');
        if ($disk->exists($relativePath)) {
            return $relativePath;
        }

        $width = 320;
        $height = 200;
        $raw = '';
        for ($y = 0; $y < $height; $y++) {
            $raw .= "\x00"; // filter type 0
            $isBand = ($y >= 70 && $y <= 130);
            $rgb = $isBand ? $accent : $bg;
            $pixel = chr($rgb[0]).chr($rgb[1]).chr($rgb[2]);
            $raw .= str_repeat($pixel, $width);
        }

        $ihdr = pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0);
        $idat = gzcompress($raw, 6);

        $png = "\x89PNG\r\n\x1a\n"
            .$this->pngChunk('IHDR', $ihdr)
            .$this->pngChunk('IDAT', $idat)
            .$this->pngChunk('IEND', '');

        $disk->put($relativePath, $png);

        return $relativePath;
    }

    private function pngChunk(string $type, string $data): string
    {
        return pack('N', strlen($data))
            .$type
            .$data
            .pack('N', crc32($type.$data));
    }
}
