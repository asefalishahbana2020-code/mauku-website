<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Support\Icons\Heroicon;

class HoursSettings extends ErpSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $navigationLabel = 'Jam buka, home care & absen';

    protected static ?string $title = 'Jam buka, home care & absen';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'pengaturan/jam-buka';

    public function getSubheading(): ?string
    {
        return 'Jam kerja standar terapis, waktu perjalanan home care, dan lokasi absen.';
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
            Section::make('Lokasi absen')->description('Absen dari HP hanya bisa di salon: HP karyawan mengirim lokasinya saat menekan Absen. Karyawan yang boleh absen dari luar (mis. khusus home care) diatur di data karyawan.')->schema([
                Toggle::make('erp_att_geo')->label('Absen hanya di lokasi salon')->live(),
                Grid::make(3)->visible(fn (Get $get) => (bool) $get('erp_att_geo'))->schema([
                    TextInput::make('erp_att_lat')->label('Garis lintang (latitude)')->numeric()->minValue(-90)->maxValue(90)->required(fn (Get $get) => (bool) $get('erp_att_geo')),
                    TextInput::make('erp_att_lng')->label('Garis bujur (longitude)')->numeric()->minValue(-180)->maxValue(180)->required(fn (Get $get) => (bool) $get('erp_att_geo')),
                    TextInput::make('erp_att_radius')->label('Jarak maksimal')->numeric()->minValue(30)->maxValue(1000)->suffix('meter')->required(fn (Get $get) => (bool) $get('erp_att_geo'))
                        ->helperText('Disarankan 100 m (GPS di dalam ruangan kurang tepat).'),
                ]),
                View::make('filament.pages.partials.att-here')->visible(fn (Get $get) => (bool) $get('erp_att_geo')),
            ]),
        ];
    }
}
