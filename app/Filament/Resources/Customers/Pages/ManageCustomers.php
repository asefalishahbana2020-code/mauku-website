<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Erp\CsvImport;
use App\Filament\Resources\Customers\CustomerResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCustomers extends ManageRecords
{
    protected static string $resource = CustomerResource::class;

    public function getSubheading(): ?string
    {
        return 'Data pelanggan hanya untuk operasional salon. Jangan dibagikan ke luar (UU PDP).';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah pelanggan'),
            CsvImport::action('nama;hp;jenis_kelamin;tanggal_lahir;alamat;catatan', fn (array $r) => CustomerResource::importRow($r)),
        ];
    }
}
