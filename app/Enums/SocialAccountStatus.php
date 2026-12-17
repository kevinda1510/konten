<?php

namespace App\Enums;

enum SocialAccountStatus: string
{
    case Connected = 'connected';
    case Disconnected = 'disconnected';
    case Expired = 'expired';
    case Error = 'error';
    case NotConfigured = 'not_configured';

    public function label(): string
    {
        return match ($this) {
            self::Connected => 'Terhubung',
            self::Disconnected => 'Terputus',
            self::Expired => 'Token Kedaluwarsa',
            self::Error => 'Bermasalah',
            self::NotConfigured => 'Belum Dikonfigurasi',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Connected => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            self::Disconnected => 'bg-slate-100 text-slate-600 ring-slate-200',
            self::Expired => 'bg-amber-50 text-amber-700 ring-amber-200',
            self::Error => 'bg-red-50 text-red-700 ring-red-200',
            self::NotConfigured => 'bg-gray-100 text-gray-600 ring-gray-200',
        };
    }
}
