<?php

namespace Database\Seeders;

use App\Enums\ReportImageType;
use App\Enums\ReportPriority;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\City;
use App\Models\Comment;
use App\Models\Department;
use App\Models\Neighborhood;
use App\Models\Report;
use App\Models\ReportAssignment;
use App\Models\ReportImage;
use App\Models\ReportStatusHistory;
use App\Models\User;
use App\Notifications\ReportResolvedNotification;
use App\Notifications\ReportStatusNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use LogicException;

class UrbanCareDockerDemoSeeder extends Seeder
{
    private const REPORT_COUNT = 70;

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('UrbanCare demo data can only be seeded in local or testing environments.');
        }

        $categories = Category::query()->active()->with('defaultDepartment')->orderBy('sort_order')->get();
        $neighborhoods = Neighborhood::query()->active()->with('city')->orderBy('id')->get();
        $departments = Department::query()->active()->orderBy('id')->get();
        $cities = City::query()->active()->orderBy('id')->get();

        if ($categories->isEmpty() || $neighborhoods->isEmpty() || $departments->isEmpty() || $cities->isEmpty()) {
            throw new LogicException('Seed the UrbanCare municipal catalog before running UrbanCareDockerDemoSeeder.');
        }

        $existingAdmin = User::query()
            ->where('role', UserRole::ADMIN->value)
            ->where('email', 'not like', 'demo.admin%')
            ->orderBy('id')
            ->first();
        $existingAgent = User::query()
            ->where('role', UserRole::AGENT->value)
            ->where('email', 'not like', 'demo.agent%')
            ->orderBy('id')
            ->first();
        $existingCitizen = User::query()
            ->where('role', UserRole::DECLARANT->value)
            ->where('email', 'not like', 'demo.citizen%')
            ->orderBy('id')
            ->first();

        $demoAdmins = collect();
        for ($number = 1; $number <= ($existingAdmin ? 1 : 2); $number++) {
            $suffix = $number === 1 ? '' : sprintf('%02d', $number);
            $demoAdmins->push($this->demoAccount(
                email: 'demo.admin'.$suffix.'@urbancare.ma',
                name: $number === 1 ? 'Salma Administratrice Démo' : 'Youssef Administrateur Démo',
                password: 'DemoAdmin@2026',
                role: UserRole::ADMIN,
                departmentId: null,
                cityId: null,
                address: null,
                locale: 'fr',
            ));
        }
        $adminActor = $existingAdmin ?? $demoAdmins->first();

        $demoAgents = collect();
        for ($number = 1; $number <= ($existingAgent ? 4 : 5); $number++) {
            $department = $departments[($number - 1) % $departments->count()];
            $demoAgents->push($this->demoAccount(
                email: sprintf('demo.agent%02d@urbancare.ma', $number),
                name: ['Rachid El Amrani', 'Nadia Bennis', 'Omar El Fassi', 'Imane Alaoui', 'Mehdi Chraibi'][$number - 1],
                password: 'DemoAgent@2026',
                role: UserRole::AGENT,
                departmentId: $department->id,
                cityId: null,
                address: null,
                locale: $number === 4 ? 'ar' : 'fr',
            ));
        }

        $demoCitizens = collect();
        for ($number = 1; $number <= ($existingCitizen ? 29 : 30); $number++) {
            $city = $cities[($number * 3) % $cities->count()];
            $name = [
                'Hind El Idrissi', 'Yassine Amrani', 'Meryem Bennani', 'Adil Tazi', 'Sara Lahlou',
                'Hamza Chafai', 'Khadija Mansouri', 'Anas Belkacem', 'Nour El Khatib', 'Othmane Zahraoui',
                'Salma Rami', 'Mehdi Berrada', 'Imane Kabbaj', 'Amine Fikri', 'Chaimae Naciri',
                'Soufiane Azzouzi', 'Aya Benjelloun', 'Ilyas Bennis', 'Lina El Fadili', 'Bilal Gharbi',
                'Oumaima Chraibi', 'Zakaria Ouazzani', 'Nisrine El Mansouri', 'Ayoub Tahiri', 'Rania Benomar',
                'Marouane Belhaj', 'Dounia Kettani', 'Khalid El Gharbi', 'Rim El Alaoui', 'Anouar Saidi',
            ][$number - 1];

            $demoCitizens->push($this->demoAccount(
                email: sprintf('demo.citizen%02d@urbancare.ma', $number),
                name: $name,
                password: 'DemoCitizen@2026',
                role: UserRole::DECLARANT,
                departmentId: null,
                cityId: $city->id,
                address: 'Maroc, '.$city->name,
                locale: $number % 5 === 0 ? 'ar' : 'fr',
            ));
        }

        $reporters = $existingCitizen
            ? collect([$existingCitizen])->concat($demoCitizens)->values()
            : $demoCitizens->values();
        $agents = User::query()->agents()->active()->orderBy('id')->get();

        if ($reporters->count() < 30 || $agents->count() < 5 || ! $adminActor) {
            throw new LogicException('UrbanCare demo accounts could not be prepared with the expected role counts.');
        }

        $initialImagePath = $this->ensureDemoPng('demo/urbancare-initial.png', [145, 112, 81], [224, 157, 72]);
        $resolutionImagePath = $this->ensureDemoPng('demo/urbancare-resolution.png', [37, 111, 87], [81, 183, 143]);
        $imageDisk = Storage::disk('report-photos');
        $createdReports = 0;
        $anchorCitizenReportIndexes = [0, 14, 28, 46, 64];

        for ($index = 0; $index < self::REPORT_COUNT; $index++) {
            $reference = sprintf('URB-DM-2026-%04d', $index + 1);
            if (Report::query()->where('reference', $reference)->exists()) {
                continue;
            }

            $category = $categories[$index % $categories->count()];
            $neighborhood = $neighborhoods[($index * 17) % $neighborhoods->count()];
            $status = $this->statusForIndex($index);
            $reporter = in_array($index, $anchorCitizenReportIndexes, true)
                ? $reporters->first()
                : $reporters[1 + ($index % ($reporters->count() - 1))];
            $departmentId = $category->default_department_id;
            $matchingAgents = $agents->filter(fn (User $agent) => $agent->department_id === $departmentId)->values();
            $agent = in_array($status, [ReportStatus::VALIDATED, ReportStatus::IN_PROGRESS, ReportStatus::RESOLVED], true)
                ? ($matchingAgents->isNotEmpty() ? $matchingAgents[$index % $matchingAgents->count()] : $agents[$index % $agents->count()])
                : null;

            $daysAgo = 5 + (($index * 17) % 55);
            $createdAt = now()->subDays($daysAgo)->subHours(($index * 11) % 24);
            $validatedAt = in_array($status, [ReportStatus::VALIDATED, ReportStatus::IN_PROGRESS, ReportStatus::RESOLVED], true)
                ? $createdAt->copy()->addHours(4 + ($index % 6))
                : null;
            $startedAt = in_array($status, [ReportStatus::IN_PROGRESS, ReportStatus::RESOLVED], true)
                ? $validatedAt->copy()->addDay()
                : null;
            $resolvedAt = $status === ReportStatus::RESOLVED
                ? $startedAt->copy()->addDay()
                : null;
            $rejectedAt = $status === ReportStatus::REJECTED
                ? $createdAt->copy()->addHours(12)
                : null;

            $language = $index % 2 === 0 ? 'fr' : 'ar';
            $street = [
                'Avenue Mohammed V', 'Rue Ibn Sina', 'Boulevard Hassan II', 'Avenue Al Massira',
                'Rue des FAR', 'Boulevard Zerktouni', 'Avenue Fal Ould Oumeir',
            ][$index % 7];
            $copy = $this->reportCopy($category->slug, $language, $street);
            $city = $neighborhood->city;
            $address = $street.', '.$neighborhood->name.', '.$city->name.', Maroc';
            $baseLatitude = $neighborhood->latitude ?? $city->latitude;
            $baseLongitude = $neighborhood->longitude ?? $city->longitude;
            $latitude = round((float) $baseLatitude + (($index % 9) - 4) * 0.00023, 7);
            $longitude = round((float) $baseLongitude + ((intdiv($index, 9) % 9) - 4) * 0.00031, 7);
            $priorities = [ReportPriority::NORMAL, ReportPriority::NORMAL, ReportPriority::HIGH, ReportPriority::LOW, ReportPriority::URGENT];
            $priority = $priorities[$index % count($priorities)];
            $rejectionReason = $status === ReportStatus::REJECTED
                ? ($language === 'fr'
                    ? 'Le point signalé se trouve sur une propriété privée et ne relève pas du domaine public municipal.'
                    : 'الموقع المبلغ عنه يوجد داخل ملكية خاصة ولا يدخل ضمن الملك العمومي التابع للجماعة.')
                : null;
            $resolutionNote = $status === ReportStatus::RESOLVED
                ? ($language === 'fr'
                    ? 'L’équipe municipale est intervenue sur place, a sécurisé la zone et effectué la réparation nécessaire.'
                    : 'تدخل الفريق الجماعي في عين المكان، وتم تأمين المنطقة وإنجاز الإصلاح اللازم.')
                : null;

            DB::transaction(function () use (
                $reference,
                $reporter,
                $category,
                $neighborhood,
                $departmentId,
                $agent,
                $status,
                $createdAt,
                $validatedAt,
                $startedAt,
                $resolvedAt,
                $rejectedAt,
                $copy,
                $address,
                $latitude,
                $longitude,
                $priority,
                $rejectionReason,
                $resolutionNote,
                $adminActor,
                $index,
                $language,
                $initialImagePath,
                $resolutionImagePath,
                $imageDisk
            ): void {
                $report = Report::query()->create([
                    'reference' => $reference,
                    'reporter_id' => $reporter->id,
                    'category_id' => $category->id,
                    'neighborhood_id' => $neighborhood->id,
                    'department_id' => $departmentId,
                    'assigned_agent_id' => $agent?->id,
                    'resolved_by_id' => $status === ReportStatus::RESOLVED ? $agent?->id : null,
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
                ]);
                $this->setTimestamps($report, $createdAt);

                $initialImage = ReportImage::query()->create([
                    'report_id' => $report->id,
                    'user_id' => $reporter->id,
                    'image_path' => $initialImagePath,
                    'original_name' => 'photo-signalement-demo.png',
                    'mime_type' => 'image/png',
                    'file_size' => $imageDisk->size($initialImagePath),
                    'image_type' => ReportImageType::INITIAL->value,
                    'is_public' => false,
                ]);
                $this->setTimestamps($initialImage, $createdAt);

                $this->recordHistory($report, $reporter, null, ReportStatus::RECEIVED, 'Signalement enregistré sur la plateforme.', $createdAt);
                if ($validatedAt) {
                    $this->recordHistory(
                        $report,
                        $adminActor,
                        ReportStatus::RECEIVED,
                        ReportStatus::VALIDATED,
                        $language === 'fr' ? 'Signalement vérifié et validé par l’administration.' : 'تم التحقق من البلاغ والمصادقة عليه من طرف الإدارة.',
                        $validatedAt,
                    );

                    $assignment = ReportAssignment::query()->create([
                        'report_id' => $report->id,
                        'department_id' => $departmentId,
                        'agent_id' => $agent->id,
                        'assigned_by' => $adminActor->id,
                        'note' => $language === 'fr'
                            ? 'Affectation au service municipal compétent pour traitement.'
                            : 'أُحيل البلاغ إلى المصلحة الجماعية المختصة لمعالجته.',
                        'is_current' => true,
                    ]);
                    $this->setTimestamps($assignment, $validatedAt);
                }

                if ($startedAt) {
                    $this->recordHistory(
                        $report,
                        $agent,
                        ReportStatus::VALIDATED,
                        ReportStatus::IN_PROGRESS,
                        $language === 'fr' ? 'L’équipe terrain a pris en charge l’intervention.' : 'باشر الفريق الميداني التدخل لمعالجة المشكل.',
                        $startedAt,
                    );
                }

                if ($resolvedAt) {
                    $this->recordHistory($report, $agent, ReportStatus::IN_PROGRESS, ReportStatus::RESOLVED, $resolutionNote, $resolvedAt);
                    $resolutionImage = ReportImage::query()->create([
                        'report_id' => $report->id,
                        'user_id' => $agent->id,
                        'image_path' => $resolutionImagePath,
                        'original_name' => 'photo-apres-intervention-demo.png',
                        'mime_type' => 'image/png',
                        'file_size' => $imageDisk->size($resolutionImagePath),
                        'image_type' => ReportImageType::RESOLUTION->value,
                        'is_public' => false,
                    ]);
                    $this->setTimestamps($resolutionImage, $resolvedAt);
                }

                if ($rejectedAt) {
                    $this->recordHistory($report, $adminActor, ReportStatus::RECEIVED, ReportStatus::REJECTED, $rejectionReason, $rejectedAt);
                }

                if ($index % 3 === 0) {
                    $citizenComment = Comment::query()->create([
                        'report_id' => $report->id,
                        'user_id' => $reporter->id,
                        'content' => $language === 'fr'
                            ? 'Le problème gêne les riverains et les piétons du quartier. Merci de tenir compte de ce signalement.'
                            : 'تسبب هذه المشكلة إزعاجاً للسكان والمارة في الحي. المرجو أخذ هذا البلاغ بعين الاعتبار.',
                        'is_internal' => false,
                        'is_public' => true,
                    ]);
                    $this->setTimestamps($citizenComment, $createdAt->copy()->addHour());
                }

                if ($agent && in_array($status, [ReportStatus::VALIDATED, ReportStatus::IN_PROGRESS, ReportStatus::RESOLVED], true)) {
                    $agentComment = Comment::query()->create([
                        'report_id' => $report->id,
                        'user_id' => $agent->id,
                        'content' => $status === ReportStatus::RESOLVED
                            ? ($language === 'fr' ? 'Intervention terminée et zone vérifiée par notre équipe.' : 'انتهى التدخل وقام فريقنا بمعاينة المكان بعد الإصلاح.')
                            : ($language === 'fr' ? 'Votre demande a été transmise à l’équipe municipale concernée.' : 'تمت إحالة طلبكم إلى الفريق الجماعي المختص.'),
                        'is_internal' => false,
                        'is_public' => true,
                    ]);
                    $this->setTimestamps($agentComment, $resolvedAt ?? $startedAt ?? $validatedAt);

                    if ($status === ReportStatus::RESOLVED || ($index % 3 === 1 && $status === ReportStatus::IN_PROGRESS)) {
                        $internalComment = Comment::query()->create([
                            'report_id' => $report->id,
                            'user_id' => $agent->id,
                            'content' => $language === 'fr'
                                ? 'Note interne : intervention planifiée dans le registre technique de la commune.'
                                : 'ملاحظة داخلية: تمت برمجة التدخل في السجل التقني للجماعة.',
                            'is_internal' => true,
                            'is_public' => false,
                        ]);
                        $this->setTimestamps($internalComment, $resolvedAt ?? $startedAt);
                    }
                }

                if ($status === ReportStatus::REJECTED) {
                    $rejectionComment = Comment::query()->create([
                        'report_id' => $report->id,
                        'user_id' => $adminActor->id,
                        'content' => $rejectionReason,
                        'is_internal' => false,
                        'is_public' => true,
                    ]);
                    $this->setTimestamps($rejectionComment, $rejectedAt);
                }

                if ($status === ReportStatus::RESOLVED) {
                    $reporter->notify(new ReportResolvedNotification($report));
                } else {
                    $reporter->notify(new ReportStatusNotification($report, $status, $rejectionReason));
                }
            });

            $createdReports++;
        }

        $this->command?->info(sprintf(
            'UrbanCare demo data ready: %d reports created; %d total demo reports; %d citizens, %d agents, %d administrators.',
            $createdReports,
            Report::query()->where('is_demo', true)->count(),
            User::query()->where('role', UserRole::DECLARANT->value)->count(),
            User::query()->where('role', UserRole::AGENT->value)->count(),
            User::query()->where('role', UserRole::ADMIN->value)->count(),
        ));
    }

    private function demoAccount(
        string $email,
        string $name,
        string $password,
        UserRole $role,
        ?int $departmentId,
        ?int $cityId,
        ?string $address,
        string $locale,
    ): User {
        $existing = User::query()->where('email', $email)->first();
        if ($existing) {
            if (! $existing->hasRole($role)) {
                throw new LogicException("The reserved demo account {$email} already exists with another role.");
            }

            return $existing;
        }

        return User::query()->create([
            'name' => $name,
            'email' => $email,
            'phone' => '+212 6'.str_pad((string) random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT),
            'password' => $password,
            'role' => $role->value,
            'department_id' => $departmentId,
            'city_id' => $cityId,
            'address' => $address,
            'locale' => $locale,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    private function statusForIndex(int $index): ReportStatus
    {
        return match (true) {
            $index < 14 => ReportStatus::RECEIVED,
            $index < 28 => ReportStatus::VALIDATED,
            $index < 46 => ReportStatus::IN_PROGRESS,
            $index < 64 => ReportStatus::RESOLVED,
            default => ReportStatus::REJECTED,
        };
    }

    /** @return array{title: string, description: string} */
    private function reportCopy(string $categorySlug, string $language, string $street): array
    {
        $copy = [
            'voirie-nids-de-poule' => [
                'fr' => ['Nid-de-poule dangereux près de '.$street, 'Un affaissement profond de la chaussée retient l’eau et oblige les voitures à dévier vers la voie opposée. Merci de sécuriser et réparer cet endroit.'],
                'ar' => ['حفرة خطرة في الطريق قرب '.$street, 'توجد حفرة عميقة في الطريق تتجمع فيها المياه، ما يدفع السيارات إلى الانحراف نحو المسار المقابل. المرجو تأمين هذا المكان وإصلاحه.'],
            ],
            'eclairage-public-defectueux' => [
                'fr' => ['Lampadaires éteints sur '.$street, 'Plusieurs lampadaires ne fonctionnent plus depuis quelques jours. Le passage piéton et les commerces voisins restent dans l’obscurité après la tombée de la nuit.'],
                'ar' => ['انقطاع الإنارة العمومية في '.$street, 'توقفت عدة مصابيح عن العمل منذ أيام، وأصبح ممر الراجلين والمحلات المجاورة في الظلام بعد غروب الشمس. المرجو إصلاحها.'],
            ],
            'proprete-dechets-urbains' => [
                'fr' => ['Déchets accumulés près de '.$street, 'Les bacs de collecte sont pleins et des sacs ainsi que des cartons encombrent le trottoir. Une collecte supplémentaire éviterait les nuisances et les mauvaises odeurs.'],
                'ar' => ['تراكم النفايات قرب '.$street, 'امتلأت حاويات جمع النفايات وانتشرت الأكياس والكرتون على الرصيف. المرجو القيام بجولة إضافية لتفادي الروائح وإزعاج السكان.'],
            ],
            'assainissement-fuites-eau' => [
                'fr' => ['Écoulement d’eau près de '.$street, 'Une fuite forme une flaque persistante le long de la chaussée et gêne l’accès aux habitations. Merci de vérifier la canalisation et de nettoyer la zone.'],
                'ar' => ['تسرب للمياه قرب '.$street, 'يتسبب تسرب للمياه في تجمع مستمر على جانب الطريق ويعيق الولوج إلى المنازل. المرجو فحص القناة وتنظيف المكان.'],
            ],
            'espaces-verts-arbres' => [
                'fr' => ['Branche menaçante près de '.$street, 'Une branche abîmée penche au-dessus du cheminement piéton et pourrait tomber en cas de vent. Merci de sécuriser l’arbre et de dégager le passage.'],
                'ar' => ['غصن مكسور يهدد المارة قرب '.$street, 'يميل غصن متضرر فوق ممر الراجلين وقد يسقط عند هبوب الرياح. المرجو تأمين الشجرة وإزالة ما يعيق المرور.'],
            ],
            'trottoirs-mobilier-urbain' => [
                'fr' => ['Trottoir détérioré sur '.$street, 'Plusieurs dalles sont descellées et créent un risque de chute, notamment pour les personnes âgées et les poussettes. Une remise en état est nécessaire.'],
                'ar' => ['رصيف متضرر في '.$street, 'تحركت عدة بلاطات من مكانها وأصبحت تشكل خطراً على المارة، خصوصاً المسنين والأطفال. المرجو إعادة تهيئة الرصيف.'],
            ],
            'signalisation-routiere' => [
                'fr' => ['Signalisation peu visible près de '.$street, 'Le panneau à l’intersection est incliné et difficile à voir pour les conducteurs. Merci de le remettre en place afin de sécuriser le carrefour.'],
                'ar' => ['علامة مرورية غير واضحة قرب '.$street, 'العلامة الموجودة عند التقاطع مائلة ويصعب على السائقين رؤيتها. المرجو تثبيتها من جديد لتأمين حركة المرور.'],
            ],
        ];

        $selected = $copy[$categorySlug][$language]
            ?? ($language === 'fr'
                ? ['Anomalie urbaine signalée sur '.$street, 'Une anomalie gêne les riverains et les usagers de la voie publique. Merci de vérifier la situation et d’organiser une intervention si nécessaire.']
                : ['اختلال حضري تم التبليغ عنه في '.$street, 'تسبب هذه الحالة إزعاجاً للسكان ومستعملي الطريق. المرجو معاينة المكان وتنظيم تدخل عند الحاجة.']);

        return ['title' => $selected[0], 'description' => $selected[1]];
    }

    private function recordHistory(
        Report $report,
        User $actor,
        ?ReportStatus $fromStatus,
        ReportStatus $toStatus,
        ?string $comment,
        Carbon $at,
    ): void {
        $history = ReportStatusHistory::query()->create([
            'report_id' => $report->id,
            'changed_by' => $actor->id,
            'from_status' => $fromStatus?->value,
            'to_status' => $toStatus->value,
            'comment' => $comment,
        ]);
        $this->setTimestamps($history, $at);
    }

    private function setTimestamps(Model $model, Carbon $at): void
    {
        $model->forceFill(['created_at' => $at, 'updated_at' => $at])->saveQuietly();
    }

    /**
     * Write a small valid PNG without requiring the GD extension in the Laravel container.
     *
     * @param  array{int, int, int}  $background
     * @param  array{int, int, int}  $accent
     */
    private function ensureDemoPng(string $path, array $background, array $accent): string
    {
        $disk = Storage::disk('report-photos');
        if ($disk->exists($path)) {
            return $path;
        }

        $width = 320;
        $height = 200;
        $raw = '';
        for ($y = 0; $y < $height; $y++) {
            $raw .= "\x00";
            $rgb = $y >= 70 && $y <= 130 ? $accent : $background;
            $raw .= str_repeat(chr($rgb[0]).chr($rgb[1]).chr($rgb[2]), $width);
        }

        $png = "\x89PNG\r\n\x1a\n"
            .$this->pngChunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0))
            .$this->pngChunk('IDAT', gzcompress($raw, 6))
            .$this->pngChunk('IEND', '');
        $disk->put($path, $png);

        return $path;
    }

    private function pngChunk(string $type, string $data): string
    {
        return pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
    }
}
