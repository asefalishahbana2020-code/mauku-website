<?php

namespace App\Filament\Pages;

use App\Support\RoleGate;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

/** Pengaturan teknis: token AI, verifikasi Google. Kode iklan ada di AdSettings. Isi website ada di SiteSettings. */
class TechSettings extends SiteSettings
{
    // Tampil lewat sub menu Pengaturan (App\Support\SettingsMenu)
    protected static bool $shouldRegisterNavigation = false;

    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $navigationLabel = 'Token AI';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $title = 'Token AI';

    protected static ?int $navigationSort = 11;

    protected static ?string $slug = 'token-ai';

    public function getSubheading(): ?string
    {
        return 'Kunci AI untuk menulis konten, laporan mingguan, dan cari KOL. Diisi sekali saja, tidak tampil di website. Jangan kirim token ke chat siapa pun.';
    }

    protected function plain(): ?array
    {
        return static::tokenAiSchema();
    }
}
