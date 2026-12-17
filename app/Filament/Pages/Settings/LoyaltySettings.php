<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class LoyaltySettings extends ErpSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static ?string $navigationLabel = 'Saldo, cashback & voucher';

    protected static ?string $title = 'Saldo, cashback & voucher';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'pengaturan/saldo-cashback';

    public function getSubheading(): ?string
    {
        return 'Cashback pelanggan, bonus top up saldo, dan masa berlaku voucher hadiah.';
    }

    protected function plain(): ?array
    {
        return [
            Section::make('Cashback & voucher hadiah')->schema([
                Grid::make(2)->schema([
                    TextInput::make('erp_cashback_default')->label('Cashback pelanggan terdaftar (bukan member)')->numeric()->minValue(0)->maxValue(100)->suffix('%')
                        ->helperText('Member memakai cashback tingkat membernya. 0 = tidak ada.'),
                    TextInput::make('erp_gift_voucher_days')->label('Masa berlaku voucher hadiah')->numeric()->minValue(7)->maxValue(3650)->suffix('hari'),
                ]),
            ]),
            Section::make('Bonus top up saldo')->schema([
                Repeater::make('erp_topup_bonus')->hiddenLabel()->addActionLabel('Tambah aturan bonus')->columns(2)->defaultItems(0)
                    ->schema([
                        TextInput::make('min')->label('Top up minimal')->numeric()->required()->minValue(10000)->prefix('Rp'),
                        TextInput::make('rate')->label('Bonus')->numeric()->required()->minValue(0)->maxValue(100)->suffix('%'),
                    ])->helperText('Contoh: top up Rp 500.000 dapat bonus 10%. Dipakai aturan dengan minimal terbesar yang terpenuhi.'),
            ]),
        ];
    }
}
