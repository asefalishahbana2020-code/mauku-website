<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class FinanceSettings extends ErpSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?string $navigationLabel = 'Saldo awal keuangan';

    protected static ?string $title = 'Saldo awal keuangan';

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'pengaturan/saldo-awal';

    public function getSubheading(): ?string
    {
        return 'Isi sekali saat mulai memakai menu Keuangan.';
    }

    protected function plain(): ?array
    {
        return [
            Section::make('Saldo awal')->description('Uang di laci/brankas dan di rekening bank pada tanggal mulai memakai menu Keuangan.')->schema([
                Grid::make(3)->schema([
                    DatePicker::make('erp_fin_open_date')->label('Tanggal mulai')->native(false)->displayFormat('d M Y'),
                    TextInput::make('erp_fin_open_kas')->label('Saldo kas (tunai)')->numeric()->prefix('Rp'),
                    TextInput::make('erp_fin_open_bank')->label('Saldo bank')->numeric()->prefix('Rp'),
                ]),
            ]),
        ];
    }
}
