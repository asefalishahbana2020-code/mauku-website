<?php

namespace App\Filament\Resources\ActivityLogs\Pages;

use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use Filament\Resources\Pages\ManageRecords;

class ManageActivityLogs extends ManageRecords
{
    protected static string $resource = ActivityLogResource::class;

    public function getSubheading(): ?string
    {
        return 'Catatan otomatis siapa menambah, mengubah, atau menghapus data: harga, nota batal, koreksi absen, gaji, komisi, pengaturan. Tidak bisa diubah atau dihapus. Disimpan 1 tahun.';
    }
}
