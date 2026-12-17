<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class HoursSettings extends ErpSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $navigationLabel = 'Jam buka & home care';

    protected static ?string $title = 'Jam buka & home care';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'pengaturan/jam-buka';

    public function getSubheading(): ?string
    {
        return 'Jam kerja standar terapis dan waktu perjalanan home care.';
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
        ];
    }
}
