<?php

namespace App\Filament\Pages;

use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

/** Pengaturan ERP: jam buka, nota, pajak (default nonaktif). */
class ErpSettings extends SiteSettings
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Pengaturan ERP';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $title = 'Pengaturan ERP';

    protected static ?int $navigationSort = 0;

    protected static ?string $slug = 'erp/pengaturan';

    public function getSubheading(): ?string
    {
        return 'Jam buka salon, struk, cashback & bonus top up, dan pajak.';
    }

    protected function plain(): ?array
    {
        return [
            Section::make('Jam buka')->description('Jadwal standar terapis bila jadwal kerjanya belum diatur.')->schema([
                Grid::make(2)->schema([
                    TextInput::make('erp_open')->label('Buka')->type('time')->required(),
                    TextInput::make('erp_close')->label('Tutup')->type('time')->required(),
                ]),
            ]),
            Section::make('Home care')->schema([
                TextInput::make('erp_travel_min')->label('Waktu perjalanan terapis (sekali jalan)')->numeric()->minValue(0)->maxValue(180)->suffix('menit')->required()
                    ->helperText('Jadwal terapis dikunci sebelum & sesudah home care selama waktu ini, agar tidak dibooking orang lain. Bisa diubah per booking.'),
            ]),
            Section::make('Struk digital')->schema([
                Grid::make(2)->schema([
                    TextInput::make('erp_invoice_prefix')->label('Awalan nomor nota')->maxLength(6)->required()->alphaNum()
                        ->helperText('Contoh: INV → INV-261217-0001'),
                    TextInput::make('erp_receipt_footer')->label('Catatan di bawah struk')->maxLength(150),
                ]),
            ]),
            Section::make('Saldo, cashback & voucher hadiah')->schema([
                Grid::make(2)->schema([
                    TextInput::make('erp_cashback_default')->label('Cashback pelanggan terdaftar (bukan member)')->numeric()->minValue(0)->maxValue(100)->suffix('%')
                        ->helperText('Member memakai cashback tingkat membernya. 0 = tidak ada.'),
                    TextInput::make('erp_gift_voucher_days')->label('Masa berlaku voucher hadiah')->numeric()->minValue(7)->maxValue(3650)->suffix('hari'),
                ]),
                Repeater::make('erp_topup_bonus')->label('Bonus top up saldo')->addActionLabel('Tambah aturan bonus')->columns(2)->defaultItems(0)
                    ->schema([
                        TextInput::make('min')->label('Top up minimal')->numeric()->required()->minValue(10000)->prefix('Rp'),
                        TextInput::make('rate')->label('Bonus')->numeric()->required()->minValue(0)->maxValue(100)->suffix('%'),
                    ])->helperText('Contoh: top up Rp 500.000 dapat bonus 10%. Dipakai aturan dengan minimal terbesar yang terpenuhi.'),
            ]),
            Section::make('Pajak')->description('Biarkan 0 bila tidak memungut pajak.')->schema([
                Grid::make(3)->schema([
                    TextInput::make('erp_tax_name')->label('Nama pajak')->maxLength(20)->placeholder('PB1'),
                    TextInput::make('erp_tax_rate')->label('Persen')->numeric()->minValue(0)->maxValue(30)->suffix('%'),
                    Toggle::make('erp_tax_inclusive')->label('Sudah termasuk di harga')->inline(false),
                ]),
            ]),
            Section::make('Saldo awal keuangan')->description('Isi sekali: uang di laci/brankas dan di rekening bank pada tanggal mulai memakai menu Keuangan.')->schema([
                Grid::make(3)->schema([
                    DatePicker::make('erp_fin_open_date')->label('Tanggal mulai')->native(false)->displayFormat('d M Y'),
                    TextInput::make('erp_fin_open_kas')->label('Saldo kas (tunai)')->numeric()->prefix('Rp'),
                    TextInput::make('erp_fin_open_bank')->label('Saldo bank')->numeric()->prefix('Rp'),
                ]),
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
                Textarea::make('erp_crm_birthday_template')->label('Pesan ulang tahun')->rows(3)->maxLength(500)->helperText('Kode otomatis: {nama} {tanggal}.'),
                Textarea::make('erp_reminder_template')->label('Pesan pengingat booking (H-1)')->rows(5)->maxLength(600)
                    ->helperText('Kode otomatis: {nama} {hari} {tanggal} {jam} {layanan} {terapis} {tempat}. Jangan cantumkan harga.'),
            ]),
        ];
    }
}
