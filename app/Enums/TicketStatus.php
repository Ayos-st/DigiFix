<?php

namespace App\Enums;

enum TicketStatus: string
{
    case MenungguPenugasan = 'menunggu_penugasan';
    case DalamPengerjaan = 'dalam_pengerjaan';
    case MenungguVerifikasi = 'menunggu_verifikasi';
    case Selesai = 'selesai';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::MenungguPenugasan => 'Menunggu Penugasan',
            self::DalamPengerjaan => 'Dalam Pengerjaan',
            self::MenungguVerifikasi => 'Menunggu Verifikasi',
            self::Selesai => 'Selesai',
            self::Ditolak => 'Ditolak',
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
