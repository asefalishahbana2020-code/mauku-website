<?php

namespace App\Support;

use App\Filament\Pages\BackupPage;
use App\Filament\Pages\Cashier;
use App\Filament\Pages\FollowupPage;
use App\Filament\Pages\MyAttendance;
use App\Filament\Pages\ThemeSettings;
use App\Filament\Pages\TherapistCalendar;
use App\Filament\Pages\Tutorial;
use App\Filament\Pages\WaInbox;
use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\GiftVouchers\GiftVoucherResource;
use App\Filament\Resources\Transactions\TransactionResource;
use App\Filament\Resources\Users\UserResource;

/**
 * Hak akses per peran login. Owner = semua; Admin = semua kecuali kelola akun login.
 * Peran lain hanya membuka menu yang tercantum di MENUS. Menu yang tidak tercantum = owner & admin saja.
 */
class Access
{
    public const ROLES = ['owner' => 'Owner', 'admin' => 'Admin', 'kasir' => 'Kasir', 'terapis' => 'Terapis', 'karyawan' => 'Salon'];

    public const MENUS = [
        MyAttendance::class => ['owner', 'admin', 'kasir', 'terapis', 'karyawan'],
        Cashier::class => ['kasir'],
        TransactionResource::class => ['kasir'],
        BookingResource::class => ['kasir', 'karyawan'],
        TherapistCalendar::class => ['kasir', 'karyawan'],
        CustomerResource::class => ['kasir', 'karyawan'],
        GiftVoucherResource::class => ['kasir'],
        FollowupPage::class => ['kasir'],
        WaInbox::class => ['kasir', 'karyawan'],
        ThemeSettings::class => ['owner', 'admin', 'kasir', 'terapis', 'karyawan'],
        Tutorial::class => ['owner', 'admin', 'kasir', 'terapis', 'karyawan'],
    ];

    /** Menu khusus owner. */
    public const OWNER_ONLY = [UserResource::class, BackupPage::class, ActivityLogResource::class];

    public static function role(): ?string
    {
        $u = auth()->user();

        return $u ? ($u->role ?: 'owner') : null;
    }

    /** Owner / admin: akses penuh (atur harga, lembur, laporan, pengaturan). */
    public static function full(): bool
    {
        return in_array(self::role(), ['owner', 'admin'], true);
    }

    public static function owner(): bool
    {
        return self::role() === 'owner';
    }

    public static function allows(string $class): bool
    {
        $role = self::role();
        if (! $role) {
            return false;
        }
        if (in_array($class, self::OWNER_ONLY, true)) {
            return $role === 'owner';
        }
        if ($role === 'owner' || $role === 'admin') {
            return true;
        }

        return in_array($role, self::MENUS[$class] ?? [], true);
    }
}
