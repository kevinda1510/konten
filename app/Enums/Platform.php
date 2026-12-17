<?php

namespace App\Enums;

enum Platform: string
{
    case Instagram = 'instagram';
    case TikTok = 'tiktok';
    case YouTube = 'youtube';
    case Facebook = 'facebook';

    public function label(): string
    {
        return match ($this) {
            self::Instagram => 'Instagram',
            self::TikTok => 'TikTok',
            self::YouTube => 'YouTube',
            self::Facebook => 'Facebook',
        };
    }

    public function colorHex(): string
    {
        return match ($this) {
            self::Instagram => '#E1306C',
            self::TikTok => '#0F172A',
            self::YouTube => '#DC2626',
            self::Facebook => '#2563EB',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Instagram => 'bg-pink-50 text-pink-700 ring-pink-200',
            self::TikTok => 'bg-slate-100 text-slate-800 ring-slate-200',
            self::YouTube => 'bg-red-50 text-red-700 ring-red-200',
            self::Facebook => 'bg-blue-50 text-blue-700 ring-blue-200',
        };
    }
}
