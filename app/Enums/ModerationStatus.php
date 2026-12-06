<?php

namespace App\Enums;

enum ModerationStatus: string
{
    case Normal = 'normal';
    case UnderReview = 'under_review';
    case Unpublished = 'unpublished';

    public function label(): string
    {
        return match ($this) {
            self::Normal => 'Normal',
            self::UnderReview => 'Dalam Peninjauan',
            self::Unpublished => 'Di-unpublish',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
