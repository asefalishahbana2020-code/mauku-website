<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Support\Icons\Heroicon;

class MessageSettings extends ErpSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static ?string $navigationLabel = 'Pesan WhatsApp otomatis';

    protected static ?string $title = 'Pesan WhatsApp otomatis';

    /** Tampil sebagai tab di menu "WhatsApp otomatis" (CsSettings). */
    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'pengaturan/pesan-wa';

    public function getSubheading(): ?string
    {
        return 'Pengingat booking H-1, follow-up pelanggan lama, dan ucapan ulang tahun.';
    }

    protected function plain(): ?array
    {
        return [
            View::make('filament.partials.wa-tabs')->viewData(['active' => 'pesan']),
            Section::make('Pengingat booking (H-1)')->schema([
                Textarea::make('erp_reminder_template')->label('Pesan pengingat')->rows(5)->maxLength(600)
                    ->helperText('Kode otomatis: {nama} {hari} {tanggal} {jam} {layanan} {terapis} {tempat}. Jangan cantumkan harga.'),
            ]),
            Section::make('Follow-up pelanggan')->description('Daftar pelanggan yang lama tidak datang, dikirimi WhatsApp oleh staf (semi-otomatis).')->schema([
                Grid::make(3)->schema([
                    TextInput::make('erp_crm_inactive_days')->label('Dianggap hilang setelah')->numeric()->minValue(15)->maxValue(365)->suffix('hari')
                        ->helperText('Mulai muncul di daftar 15 hari sebelumnya.'),
                    TextInput::make('erp_crm_cooldown_days')->label('Jeda sebelum dihubungi lagi')->numeric()->minValue(7)->maxValue(180)->suffix('hari'),
                    TextInput::make('erp_crm_return_days')->label('Dihitung "kembali" bila datang dalam')->numeric()->minValue(7)->maxValue(90)->suffix('hari'),
                ]),
                Textarea::make('erp_crm_template')->label('Pesan follow-up')->rows(3)->maxLength(500)
                    ->helperText('Kode otomatis: {nama} {hari} {layanan} {terapis}. Jangan cantumkan harga.'),
            ]),
            Section::make('Ulang tahun')->schema([
                Textarea::make('erp_crm_birthday_template')->label('Pesan ulang tahun')->rows(3)->maxLength(500)->helperText('Kode otomatis: {nama} {tanggal}.'),
            ]),
        ];
    }
}
