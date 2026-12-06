<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            [
                'name' => 'Service de la voirie',
                'slug' => 'service-de-la-voirie',
                'code' => 'VOIRIE',
                'description' => 'Entretien des chaussées, réparation des nids-de-poule, pavage et signalisation horizontale et verticale.',
                'email' => 'voirie@urbancare.ma',
                'phone' => '+212 522 00 11 01',
            ],
            [
                'name' => "Service de l'éclairage public",
                'slug' => 'service-eclairage-public',
                'code' => 'ECLAIRAGE',
                'description' => 'Maintenance des candélabres, armoires électriques, remplacement des lampes LED et sécurisation nocturne.',
                'email' => 'eclairage@urbancare.ma',
                'phone' => '+212 522 00 11 02',
            ],
            [
                'name' => 'Service de propreté',
                'slug' => 'service-de-proprete',
                'code' => 'PROPRETE',
                'description' => 'Collecte des déchets ménagers, élimination des dépôts sauvages, balayage et nettoiement urbain.',
                'email' => 'proprete@urbancare.ma',
                'phone' => '+212 522 00 11 03',
            ],
            [
                'name' => 'Service des espaces verts',
                'slug' => 'service-des-espaces-verts',
                'code' => 'ESPACES_VERTS',
                'description' => 'Entretien des parcs, jardins publics, élagage des arbres, arrosage et préservation du patrimoine végétal.',
                'email' => 'espacesverts@urbancare.ma',
                'phone' => '+212 522 00 11 04',
            ],
            [
                'name' => "Service d'assainissement",
                'slug' => 'service-assainissement',
                'code' => 'ASSAINISSEMENT',
                'description' => 'Curage des regards, évacuation des eaux pluviales, réparation des fuites et réseaux d’assainissement.',
                'email' => 'assainissement@urbancare.ma',
                'phone' => '+212 522 00 11 05',
            ],
            [
                'name' => 'Service des travaux publics',
                'slug' => 'service-des-travaux-publics',
                'code' => 'TRAVAUX_PUBLICS',
                'description' => 'Réfection des trottoirs, mobilier urbain, barrières de sécurité et ouvrages d’art municipaux.',
                'email' => 'travaux@urbancare.ma',
                'phone' => '+212 522 00 11 06',
            ],
        ];

        foreach ($departments as $dept) {
            Department::query()->updateOrCreate(
                ['code' => $dept['code']],
                array_merge($dept, ['is_active' => true])
            );
        }
    }
}
