<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'platform_name', 'value' => 'UrbanCare', 'group' => 'general', 'type' => 'string', 'label' => 'Nom de la plateforme'],
            ['key' => 'platform_tagline', 'value' => 'Portail Citoyen de Gestion Urbaine du Maroc', 'group' => 'general', 'type' => 'string', 'label' => 'Slogan officiel'],
            ['key' => 'support_email', 'value' => 'support@urbancare.ma', 'group' => 'general', 'type' => 'string', 'label' => 'Email de support municipal'],
            ['key' => 'default_map_lat', 'value' => '31.7917', 'group' => 'map', 'type' => 'string', 'label' => 'Latitude initiale de la carte (Maroc)'],
            ['key' => 'default_map_lng', 'value' => '-7.0926', 'group' => 'map', 'type' => 'string', 'label' => 'Longitude initiale de la carte (Maroc)'],
            ['key' => 'default_map_zoom', 'value' => '6', 'group' => 'map', 'type' => 'integer', 'label' => 'Zoom initial de la carte'],
            ['key' => 'max_upload_mb', 'value' => '5', 'group' => 'uploads', 'type' => 'integer', 'label' => 'Taille maximale par image (Mo)'],
            ['key' => 'max_images_per_report', 'value' => '5', 'group' => 'uploads', 'type' => 'integer', 'label' => 'Nombre maximum de photos par signalement'],
            ['key' => 'allow_public_registration', 'value' => '1', 'group' => 'security', 'type' => 'boolean', 'label' => 'Autoriser l’inscription citoyenne'],
            ['key' => 'allow_department_claim', 'value' => '1', 'group' => 'workflow', 'type' => 'boolean', 'label' => 'Permettre aux agents de prendre en charge les signalements de leur service'],
        ];

        foreach ($settings as $setting) {
            SystemSetting::setValue(
                $setting['key'],
                $setting['value'],
                $setting['group'],
                $setting['type'],
                $setting['label']
            );
        }
    }
}
