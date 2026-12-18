<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Filament\Pages\TherapistCalendar;
use App\Filament\Resources\Bookings\BookingResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageBookings extends ManageRecords
{
    protected static string $resource = BookingResource::class;

    public function getSubheading(): ?string
    {
        return 'Sistem menolak jadwal bentrok dan jam di luar jadwal kerja terapis.';
    }

    protected function getHeaderActions(): array
    {
        return [
            BookingResource::walkInAction(),
            Action::make('add')->label('Tambah booking')->icon(Heroicon::OutlinedPlus)->color('gray')
                ->modalHeading('Booking baru')->modalWidth('4xl')->modalSubmitActionLabel('Simpan booking')
                ->schema(BookingResource::formSchema())
                ->action(fn (array $data, Action $action) => BookingResource::persist(null, $data, $action)),
            Action::make('cal')->label('Jadwal terapis')->icon(Heroicon::OutlinedViewColumns)->color('gray')
                ->url(fn () => TherapistCalendar::getUrl()),
        ];
    }
}
