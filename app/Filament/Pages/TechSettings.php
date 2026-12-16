<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Support\Icons\Heroicon;

/** Pengaturan teknis: token AI, verifikasi Google. Kode iklan ada di AdSettings. Isi website ada di SiteSettings. */
class TechSettings extends SiteSettings
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $navigationLabel = 'Token AI & Search Console';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $title = 'Pengaturan';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'pengaturan';

    public function getSubheading(): ?string
    {
        return 'Diisi sekali saja. Token dan kode di sini tidak tampil di website. Jangan kirim token ke chat siapa pun.';
    }

    protected function tabs(): array
    {
        return static::techTabs();
    }
}
