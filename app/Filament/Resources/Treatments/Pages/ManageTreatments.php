<?php

namespace App\Filament\Resources\Treatments\Pages;

use App\Filament\Erp\CsvImport;
use App\Filament\Resources\Treatments\TreatmentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTreatments extends ManageRecords
{
    protected static string $resource = TreatmentResource::class;

    public function getSubheading(): ?string
    {
        return 'Dipakai di booking & kasir. Harga hanya terlihat di admin, tidak tampil di website.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah layanan'),
            CsvImport::action('kategori;nama;durasi;harga;harga_home;kode;deskripsi', fn (array $r) => TreatmentResource::importRow($r)),
        ];
    }
}
