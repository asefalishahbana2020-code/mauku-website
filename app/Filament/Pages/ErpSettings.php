<?php

namespace App\Filament\Pages;

use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Forms\Components\Repeater;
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

    protected static string|\UnitEnum|null $navigationGroup = Erp::GROUP;

    protected static ?string $title = 'Pengaturan ERP';

    protected static ?int $navigationSort = 90;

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
        ];
    }
}
