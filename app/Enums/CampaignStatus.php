<?php

namespace App\Enums;

enum CampaignStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Paused = 'paused';
    case Completed = 'completed';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Active => 'Aktif',
            self::Paused => 'Dijeda',
            self::Completed => 'Selesai',
            self::Archived => 'Diarsipkan',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'bg-slate-100 text-slate-700 ring-slate-200',
            self::Active => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            self::Paused => 'bg-amber-50 text-amber-700 ring-amber-200',
            self::Completed => 'bg-blue-50 text-blue-700 ring-blue-200',
            self::Archived => 'bg-gray-100 text-gray-600 ring-gray-200',
        };
    }
}
