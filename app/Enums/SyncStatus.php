<?php

namespace App\Enums;

enum SyncStatus: string
{
    case Pending = 'pending';
    case Synced = 'synced';
    case Failed = 'failed';
    case Unsupported = 'unsupported';
    case NotConfigured = 'not_configured';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Sinkronisasi',
            self::Synced => 'Tersinkronisasi',
            self::Failed => 'Gagal Sinkronisasi',
            self::Unsupported => 'Akses Tidak Didukung',
            self::NotConfigured => 'Belum Dikonfigurasi',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-blue-50 text-blue-700 ring-blue-200',
            self::Synced => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            self::Failed => 'bg-red-50 text-red-700 ring-red-200',
            self::Unsupported => 'bg-amber-50 text-amber-700 ring-amber-200',
            self::NotConfigured => 'bg-slate-100 text-slate-600 ring-slate-200',
        };
    }
}
