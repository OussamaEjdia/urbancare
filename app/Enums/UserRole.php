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
            self::DECLARANT => 'Citoyen / Déclarant',
            self::AGENT => 'Agent municipal',
            self::ADMIN => 'Administrateur',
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
