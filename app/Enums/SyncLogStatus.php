<?php

namespace App\Enums;

enum SyncLogStatus: string
{
    case Success = 'success';
    case Failed = 'failed';
    case RateLimited = 'rate_limited';
    case AuthFailed = 'auth_failed';
    case PermissionDenied = 'permission_denied';
    case Unavailable = 'unavailable';
    case NotConfigured = 'not_configured';

    public function label(): string
    {
        return match ($this) {
            self::Success => 'Berhasil',
            self::Failed => 'Gagal',
            self::RateLimited => 'Batas Kuota API',
            self::AuthFailed => 'Autentikasi Gagal',
            self::PermissionDenied => 'Izin Ditolak',
            self::Unavailable => 'API Tidak Tersedia',
            self::NotConfigured => 'Belum Dikonfigurasi',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Success => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            self::Failed => 'bg-red-50 text-red-700 ring-red-200',
            self::RateLimited => 'bg-amber-50 text-amber-700 ring-amber-200',
            self::AuthFailed => 'bg-orange-50 text-orange-700 ring-orange-200',
            self::PermissionDenied => 'bg-rose-50 text-rose-700 ring-rose-200',
            self::Unavailable => 'bg-slate-100 text-slate-700 ring-slate-200',
            self::NotConfigured => 'bg-gray-100 text-gray-600 ring-gray-200',
        };
    }
}
