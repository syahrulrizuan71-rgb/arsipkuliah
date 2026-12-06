<?php

namespace App\Enums;

enum ReportStatus: string
{
    case Pending = 'pending';
    case Dismissed = 'dismissed';
    case ActionTaken = 'action_taken';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Tinjauan',
            self::Dismissed => 'Laporan Ditolak',
            self::ActionTaken => 'Tindakan Diambil',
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
