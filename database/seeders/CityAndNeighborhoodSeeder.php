<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Neighborhood;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CityAndNeighborhoodSeeder extends Seeder
{
    public function run(): void
    {
        $cities = [
            [
                'name' => 'Casablanca',
                'region' => 'Casablanca-Settat',
                'latitude' => 33.5731104,
                'longitude' => -7.5898434,
                'neighborhoods' => [
                    ['name' => 'Maârif', 'postal_code' => '20330', 'lat' => 33.5812, 'lng' => -7.6328],
                    ['name' => 'Anfa', 'postal_code' => '20050', 'lat' => 33.5914, 'lng' => -7.6584],
                    ['name' => 'Aïn Diab', 'postal_code' => '20180', 'lat' => 33.5975, 'lng' => -7.6742],
                    ['name' => 'Hay Hassani', 'postal_code' => '20200', 'lat' => 33.5535, 'lng' => -7.6691],
                    ['name' => 'Sidi Bernoussi', 'postal_code' => '20600', 'lat' => 33.6061, 'lng' => -7.4982],
                    ['name' => 'Derb Sultan', 'postal_code' => '20550', 'lat' => 33.5688, 'lng' => -7.6062],
                ],
            ],
            [
                'name' => 'Rabat',
                'region' => 'Rabat-Salé-Kénitra',
                'latitude' => 34.0208820,
                'longitude' => -6.8416500,
                'neighborhoods' => [
                    ['name' => 'Agdal', 'postal_code' => '10090', 'lat' => 34.0005, 'lng' => -6.8482],
                    ['name' => 'Hassan', 'postal_code' => '10020', 'lat' => 34.0222, 'lng' => -6.8278],
                    ['name' => 'Hay Riad', 'postal_code' => '10100', 'lat' => 33.9633, 'lng' => -6.8669],
                    ['name' => 'Souissi', 'postal_code' => '10170', 'lat' => 33.9781, 'lng' => -6.8355],
                    ['name' => 'Youssoufia', 'postal_code' => '10050', 'lat' => 33.9977, 'lng' => -6.8142],
                ],
            ],
            [
                'name' => 'Marrakech',
                'region' => 'Marrakech-Safi',
                'latitude' => 31.6294723,
                'longitude' => -7.9810845,
                'neighborhoods' => [
                    ['name' => 'Guéliz', 'postal_code' => '40000', 'lat' => 31.6355, 'lng' => -8.0102],
                    ['name' => 'Médina', 'postal_code' => '40030', 'lat' => 31.6295, 'lng' => -7.9854],
                    ['name' => 'Hivernage', 'postal_code' => '40020', 'lat' => 31.6212, 'lng' => -8.0087],
                    ['name' => 'Targa', 'postal_code' => '40140', 'lat' => 31.6487, 'lng' => -8.0531],
                ],
            ],
            [
                'name' => 'Fès',
                'region' => 'Fès-Meknès',
                'latitude' => 34.0181246,
                'longitude' => -5.0078451,
                'neighborhoods' => [
                    ['name' => 'Ville Nouvelle', 'postal_code' => '30000', 'lat' => 34.0345, 'lng' => -5.0012],
                    ['name' => 'Fès El Bali', 'postal_code' => '30110', 'lat' => 34.0631, 'lng' => -4.9746],
                    ['name' => 'Saïss', 'postal_code' => '30060', 'lat' => 34.0096, 'lng' => -4.9964],
                ],
            ],
            [
                'name' => 'Tanger',
                'region' => 'Tanger-Tétouan-Al Hoceïma',
                'latitude' => 35.7594651,
                'longitude' => -5.8339543,
                'neighborhoods' => [
                    ['name' => 'Malabata', 'postal_code' => '90060', 'lat' => 35.7752, 'lng' => -5.7834],
                    ['name' => 'Iberia', 'postal_code' => '90000', 'lat' => 35.7764, 'lng' => -5.8152],
                    ['name' => 'Boukhalef', 'postal_code' => '90100', 'lat' => 35.7365, 'lng' => -5.8878],
                ],
            ],
            [
                'name' => 'Agadir',
                'region' => 'Souss-Massa',
                'latitude' => 30.4277547,
                'longitude' => -9.5981072,
                'neighborhoods' => [
                    ['name' => 'Talborjt', 'postal_code' => '80000', 'lat' => 30.4271, 'lng' => -9.5944],
                    ['name' => 'Founty', 'postal_code' => '80010', 'lat' => 30.4018, 'lng' => -9.5982],
                    ['name' => 'Hay Mohammadi', 'postal_code' => '80020', 'lat' => 30.4152, 'lng' => -9.5471],
                ],
            ],
            [
                'name' => 'Meknès',
                'region' => 'Fès-Meknès',
                'latitude' => 33.8935200,
                'longitude' => -5.5472700,
                'neighborhoods' => [
                    ['name' => 'Hamria', 'postal_code' => '50000', 'lat' => 33.8955, 'lng' => -5.5488],
                    ['name' => 'Marjane', 'postal_code' => '50050', 'lat' => 33.8682, 'lng' => -5.5651],
                ],
            ],
            [
                'name' => 'Oujda',
                'region' => 'Oriental',
                'latitude' => 34.6813890,
                'longitude' => -1.9085830,
                'neighborhoods' => [
                    ['name' => 'Centre Ville', 'postal_code' => '60000', 'lat' => 34.6815, 'lng' => -1.9082],
                    ['name' => 'Hay Al Qods', 'postal_code' => '60050', 'lat' => 34.6725, 'lng' => -1.8834],
                ],
            ],
            [
                'name' => 'Kénitra',
                'region' => 'Rabat-Salé-Kénitra',
                'latitude' => 34.2610100,
                'longitude' => -6.5802000,
                'neighborhoods' => [
                    ['name' => 'Centre Ville', 'postal_code' => '14000', 'lat' => 34.2612, 'lng' => -6.5801],
                    ['name' => 'Bir Rami', 'postal_code' => '14020', 'lat' => 34.2435, 'lng' => -6.6012],
                ],
            ],
            [
                'name' => 'Safi',
                'region' => 'Marrakech-Safi',
                'latitude' => 32.2993900,
                'longitude' => -9.2371800,
                'neighborhoods' => [
                    ['name' => 'Plateau', 'postal_code' => '46000', 'lat' => 32.3012, 'lng' => -9.2375],
                    ['name' => 'Biada', 'postal_code' => '46020', 'lat' => 32.2881, 'lng' => -9.2244],
                ],
            ],
            [
                'name' => 'El Jadida',
                'region' => 'Casablanca-Settat',
                'latitude' => 33.2316326,
                'longitude' => -8.5007116,
                'neighborhoods' => [
                    ['name' => 'Plateau', 'postal_code' => '24000', 'lat' => 33.2388, 'lng' => -8.5021],
                    ['name' => 'Hay Essalam', 'postal_code' => '24020', 'lat' => 33.2225, 'lng' => -8.4932],
                ],
            ],
            [
                'name' => 'Beni Mellal',
                'region' => 'Béni Mellal-Khénifra',
                'latitude' => 32.3372500,
                'longitude' => -6.3498300,
                'neighborhoods' => [
                    ['name' => 'Centre Ville', 'postal_code' => '23000', 'lat' => 32.3378, 'lng' => -6.3492],
                    ['name' => 'Hay Takaddoum', 'postal_code' => '23010', 'lat' => 32.3451, 'lng' => -6.3602],
                ],
            ],
            [
                'name' => 'Fquih Ben Salah',
                'region' => 'Béni Mellal-Khénifra',
                'latitude' => 32.5015000,
                'longitude' => -6.6880000,
                'neighborhoods' => [
                    ['name' => 'Centre Ville', 'postal_code' => '23200', 'lat' => 32.5018, 'lng' => -6.6884],
                    ['name' => 'Hay Al Amal', 'postal_code' => '23205', 'lat' => 32.4962, 'lng' => -6.6789],
                ],
            ],
            [
                'name' => 'Khouribga',
                'region' => 'Béni Mellal-Khénifra',
                'latitude' => 32.8810800,
                'longitude' => -6.9063000,
                'neighborhoods' => [
                    ['name' => 'Centre Ville', 'postal_code' => '25000', 'lat' => 32.8815, 'lng' => -6.9061],
                    ['name' => 'Hay Al Massira', 'postal_code' => '25020', 'lat' => 32.8742, 'lng' => -6.9175],
                ],
            ],
            [
                'name' => 'Settat',
                'region' => 'Casablanca-Settat',
                'latitude' => 33.0010300,
                'longitude' => -7.6166200,
                'neighborhoods' => [
                    ['name' => 'Centre Ville', 'postal_code' => '26000', 'lat' => 33.0014, 'lng' => -7.6168],
                    ['name' => 'Hay Al Farah', 'postal_code' => '26020', 'lat' => 32.9942, 'lng' => -7.6244],
                ],
            ],
            [
                'name' => 'Essaouira',
                'region' => 'Marrakech-Safi',
                'latitude' => 31.5084926,
                'longitude' => -9.7595041,
                'neighborhoods' => [
                    ['name' => 'Médina', 'postal_code' => '44000', 'lat' => 31.5125, 'lng' => -9.7704],
                    ['name' => 'Borj', 'postal_code' => '44010', 'lat' => 31.5048, 'lng' => -9.7532],
                ],
            ],
            [
                'name' => 'Laâyoune',
                'region' => 'Laâyoune-Sakia El Hamra',
                'latitude' => 27.1536100,
                'longitude' => -13.2033300,
                'neighborhoods' => [
                    ['name' => 'Al Qods', 'postal_code' => '70000', 'lat' => 27.1522, 'lng' => -13.1965],
                    ['name' => 'Colomina', 'postal_code' => '70010', 'lat' => 27.1581, 'lng' => -13.2088],
                ],
            ],
            [
                'name' => 'Dakhla',
                'region' => 'Dakhla-Oued Ed-Dahab',
                'latitude' => 23.6847700,
                'longitude' => -15.9579800,
                'neighborhoods' => [
                    ['name' => 'Centre Ville', 'postal_code' => '73000', 'lat' => 23.6862, 'lng' => -15.9554],
                    ['name' => 'Hay Al Massira', 'postal_code' => '73010', 'lat' => 23.7024, 'lng' => -15.9482],
                ],
            ],
        ];

        foreach ($cities as $cityData) {
            $citySlug = Str::slug($cityData['name']);
            $city = City::query()->updateOrCreate(
                ['slug' => $citySlug],
                [
                    'name' => $cityData['name'],
                    'region' => $cityData['region'],
                    'latitude' => $cityData['latitude'],
                    'longitude' => $cityData['longitude'],
                    'is_active' => true,
                ]
            );

            foreach ($cityData['neighborhoods'] as $n) {
                $nSlug = Str::slug($cityData['name'].'-'.$n['name']);
                Neighborhood::query()->updateOrCreate(
                    ['slug' => $nSlug],
                    [
                        'city_id' => $city->id,
                        'name' => $n['name'],
                        'postal_code' => $n['postal_code'],
                        'latitude' => $n['lat'],
                        'longitude' => $n['lng'],
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
