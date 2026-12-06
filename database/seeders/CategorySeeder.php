<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Department;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $departments = Department::query()->pluck('id', 'code');

        $categories = [
            [
                'name' => 'Voirie et nids-de-poule',
                'slug' => 'voirie-nids-de-poule',
                'description' => 'Dégradations de la chaussée, affaissements, nids-de-poule et fissures dangereuses.',
                'icon' => 'road',
                'color' => '#DC2626',
                'dept_code' => 'VOIRIE',
                'sort_order' => 1,
            ],
            [
                'name' => 'Éclairage public défectueux',
                'slug' => 'eclairage-public-defectueux',
                'description' => 'Lampadaires éteints, câbles apparents, pannes de secteur dans les rues et places publiques.',
                'icon' => 'light',
                'color' => '#D97706',
                'dept_code' => 'ECLAIRAGE',
                'sort_order' => 2,
            ],
            [
                'name' => 'Propreté et déchets urbains',
                'slug' => 'proprete-dechets-urbains',
                'description' => 'Dépôts sauvages, bacs débordants, accumulation de gravats ou encombrants.',
                'icon' => 'trash',
                'color' => '#087F8C',
                'dept_code' => 'PROPRETE',
                'sort_order' => 3,
            ],
            [
                'name' => 'Assainissement et fuites d’eau',
                'slug' => 'assainissement-fuites-eau',
                'description' => 'Regards obstrués, eaux stagnantes, tampons manquants ou fuites sur la voie publique.',
                'icon' => 'water',
                'color' => '#0284C7',
                'dept_code' => 'ASSAINISSEMENT',
                'sort_order' => 4,
            ],
            [
                'name' => 'Espaces verts et arbres',
                'slug' => 'espaces-verts-arbres',
                'description' => 'Branches menaçantes, dégradation de jardins publics, bancs ou systèmes d’arrosage.',
                'icon' => 'tree',
                'color' => '#15803D',
                'dept_code' => 'ESPACES_VERTS',
                'sort_order' => 5,
            ],
            [
                'name' => 'Trottoirs et mobilier urbain',
                'slug' => 'trottoirs-mobilier-urbain',
                'description' => 'Trottoirs endommagés, potelets arrachés, barrières ou abribus détériorés.',
                'icon' => 'wrench',
                'color' => '#475569',
                'dept_code' => 'TRAVAUX_PUBLICS',
                'sort_order' => 6,
            ],
            [
                'name' => 'Signalisation routière',
                'slug' => 'signalisation-routiere',
                'description' => 'Panneaux manquants ou illisibles, feux tricolores en panne, passages piétons effacés.',
                'icon' => 'sign',
                'color' => '#7C3AED',
                'dept_code' => 'VOIRIE',
                'sort_order' => 7,
            ],
        ];

        foreach ($categories as $item) {
            Category::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'icon' => $item['icon'],
                    'color' => $item['color'],
                    'default_department_id' => $departments[$item['dept_code']] ?? null,
                    'is_active' => true,
                    'sort_order' => $item['sort_order'],
                ]
            );
        }
    }
}
