<?php

namespace App\Filament\Pages;

use App\Support\Erp;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

/** Pengaturan ERP: jam buka, nota, pajak (default nonaktif). */
class ErpSettings extends SiteSettings
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Pengaturan ERP';

    protected static string|\UnitEnum|null $navigationGroup = Erp::GROUP;

    protected static ?string $title = 'Pengaturan ERP';

    protected static ?int $navigationSort = 90;

    protected static ?string $slug = 'erp/pengaturan';

    public function getSubheading(): ?string
    {
        return 'Jam buka salon, nomor & catatan struk, dan pajak.';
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
