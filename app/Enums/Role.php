<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Teknisi = 'teknisi';
    case Pelapor = 'pelapor';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Teknisi => 'Teknisi',
            self::Pelapor => 'Pelapor',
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
