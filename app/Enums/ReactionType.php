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
            self::LIKE => __('J’aime'),
            self::LOVE => __('J’adore'),
            self::SAD => __('Triste'),
            self::ANGRY => __('En colère'),
            self::SUPPORT => __('Soutien'),
        };
    }
}
