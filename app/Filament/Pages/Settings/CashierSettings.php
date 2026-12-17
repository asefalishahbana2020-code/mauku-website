<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class CashierSettings extends ErpSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static ?string $navigationLabel = 'Kasir, nota & pajak';

    protected static ?string $title = 'Kasir, nota & pajak';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'pengaturan/kasir-nota';

    public function getSubheading(): ?string
    {
        return 'Nomor nota, catatan di struk digital, dan pajak.';
    }

    protected function plain(): ?array
    {
        return [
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
