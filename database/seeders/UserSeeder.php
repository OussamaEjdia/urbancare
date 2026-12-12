<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\City;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('UserSeeder skipped outside local/testing. Create production administrators with urbancare:create-admin.');

            return;
        }

        $departments = Department::query()->pluck('id', 'code');
        $cities = City::query()->pluck('id', 'slug');

        User::query()->firstOrCreate(
            ['email' => 'admin@urbancare.ma'],
            [
                'name' => 'Mounir El Fassi',
                'phone' => '+212 661 00 00 01',
                'password' => Str::password(32),
                'role' => UserRole::ADMIN->value,
                'city_id' => $cities['rabat'] ?? null,
                'address' => 'Avenue Mohammed V, Rabat',
                'locale' => 'fr',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $agents = [
            [
                'email' => 'voirie.agent@urbancare.ma',
                'name' => 'Karim El Mansouri',
                'phone' => '+212 661 11 22 01',
                'dept' => 'VOIRIE',
                'city' => 'casablanca',
            ],
            [
                'email' => 'eclairage.agent@urbancare.ma',
                'name' => 'Salma Bennani',
                'phone' => '+212 661 11 22 02',
                'dept' => 'ECLAIRAGE',
                'city' => 'rabat',
            ],
            [
                'email' => 'proprete.agent@urbancare.ma',
                'name' => 'Youssef Tazi',
                'phone' => '+212 661 11 22 03',
                'dept' => 'PROPRETE',
                'city' => 'marrakech',
            ],
            [
                'email' => 'assainissement.agent@urbancare.ma',
                'name' => 'Nadia Chraïbi',
                'phone' => '+212 661 11 22 04',
                'dept' => 'ASSAINISSEMENT',
                'city' => 'fes',
            ],
        ];

        foreach ($agents as $agent) {
            User::query()->firstOrCreate(
                ['email' => $agent['email']],
                [
                    'name' => $agent['name'],
                    'phone' => $agent['phone'],
                    'password' => Str::password(32),
                    'role' => UserRole::AGENT->value,
                    'department_id' => $departments[$agent['dept']] ?? null,
                    'city_id' => $cities[$agent['city']] ?? null,
                    'locale' => 'fr',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
        }

        $citizens = [
            [
                'email' => 'citoyen@urbancare.ma',
                'name' => 'Amine Alaoui',
                'phone' => '+212 662 33 44 01',
                'city' => 'casablanca',
                'address' => 'Rue Jean Jaurès, Maârif, Casablanca',
            ],
            [
                'email' => 'fatima.citoyenne@urbancare.ma',
                'name' => 'Fatima Zahra Idrissi',
                'phone' => '+212 662 33 44 02',
                'city' => 'rabat',
                'address' => 'Avenue Fal Ould Oumeir, Agdal, Rabat',
            ],
        ];

        foreach ($citizens as $citizen) {
            User::query()->firstOrCreate(
                ['email' => $citizen['email']],
                [
                    'name' => $citizen['name'],
                    'phone' => $citizen['phone'],
                    'password' => Str::password(32),
                    'role' => UserRole::DECLARANT->value,
                    'city_id' => $cities[$citizen['city']] ?? null,
                    'address' => $citizen['address'],
                    'locale' => 'fr',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
