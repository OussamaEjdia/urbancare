<?php

namespace App\Enums;

enum ReactionType: string
{
    case LIKE = 'like';
    case LOVE = 'love';
    case SAD = 'sad';
    case ANGRY = 'angry';
    case SUPPORT = 'support';

    public function label(): string
    {
        return match ($this) {
            self::LIKE => 'J’aime',
            self::LOVE => 'J’adore',
            self::SAD => 'Triste',
            self::ANGRY => 'En colère',
            self::SUPPORT => 'Soutien',
        };
    }
}
