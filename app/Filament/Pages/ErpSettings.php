<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Settings\HoursSettings;
use Filament\Pages\Page;

/**
 * Halaman lama "Pengaturan ERP" sudah dipecah ke menu Pengaturan.
 * File ini sengaja tetap ada: auto-deploy hanya mengirim file yang berubah
 * (tidak menghapus file lama di hosting), jadi file ini menimpa versi lama
 * agar menunya hilang. Alamat lama diarahkan ke Jam buka & home care.
 */
class ErpSettings extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'erp/pengaturan';

    protected static ?string $title = 'Pengaturan';

    public static function canAccess(): bool
    {
        return HoursSettings::canAccess();
    }

    public function mount(): void
    {
        $this->redirect(HoursSettings::getUrl());
    }
}
