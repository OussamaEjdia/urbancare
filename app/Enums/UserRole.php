<?php

namespace App\Enums;

enum UserRole: string
{
    case DECLARANT = 'declarant';
    case AGENT = 'agent';
    case ADMIN = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::DECLARANT => __('Citoyen / Déclarant'),
            self::AGENT => __('Agent municipal'),
            self::ADMIN => __('Administrateur'),
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::DECLARANT => 'citizen.dashboard',
            self::AGENT => 'agent.dashboard',
            self::ADMIN => 'admin.dashboard',
        };
    }
}
