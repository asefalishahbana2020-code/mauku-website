<?php

namespace App\Filament\Pages\Settings;

use App\Services\Erp\Survey;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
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
        return 'Survei kepuasan, pengingat booking H-1, follow-up pelanggan lama, dan ucapan ulang tahun.';
    }

    protected function plain(): ?array
    {
        return [
            Section::make('Survei kepuasan')->description('Dikirim CS AI lewat WhatsApp setelah nota lunas. Pelanggan menilai 1–5 tiap layanan; nilai masuk KPI terapis/kapster. Semua yang menjawab ditawari link ulasan Google (aturan Google: tidak boleh hanya untuk yang puas). Yang kurang puas ditangani Owner dulu.')->schema([
                Grid::make(3)->schema([
                    Toggle::make('erp_survey_on')->label('Kirim survei otomatis')->inline(false),
                    TextInput::make('erp_survey_delay_min')->label('Dikirim setelah bayar')->numeric()->minValue(0)->maxValue(1440)->suffix('menit')
                        ->helperText('Malam (≥ 20.00) ditunda ke 10.00 besok.'),
                    Toggle::make('cs_wa_official')->label('Nomor CS WhatsApp resmi (Meta)')->inline(false)
                        ->helperText('Resmi: di luar 24 jam sejak pelanggan terakhir chat, survei hanya bisa lewat template.'),
                ]),
                Grid::make(3)->schema([
                    TextInput::make('erp_survey_template')->label('Nama template survei')->maxLength(100)->columnSpan(2)
                        ->helperText('Nama template yang sudah disetujui Meta di Sendwia. Isi 2 kolom: {{1}} nama, {{2}} daftar layanan. Kosongkan bila belum ada.'),
                    TextInput::make('erp_survey_template_lang')->label('Bahasa template')->maxLength(10)->placeholder('id'),
                ]),
                Textarea::make('erp_survey_thanks')->label('Balasan bila puas (nilai 4–5)')->rows(3)->maxLength(600)->placeholder(Survey::THANKS)
                    ->helperText('Kosongkan untuk memakai teks bawaan. Kode: {nama} {google} (link ulasan Google).'),
                Textarea::make('erp_survey_sorry')->label('Balasan bila kurang puas (nilai 1–3)')->rows(3)->maxLength(600)->placeholder(Survey::SORRY)
                    ->helperText('Kosongkan untuk memakai teks bawaan. Owner (nomor WA Owner di Pengaturan) langsung diberi tahu. Kode: {nama} {google}.'),
            ]),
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
