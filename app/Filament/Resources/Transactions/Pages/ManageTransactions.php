<?php

namespace App\Filament\Resources\Transactions\Pages;

use App\Filament\Pages\Cashier;
use App\Filament\Resources\Transactions\TransactionResource;
use App\Models\Transaction;
use App\Support\Erp;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageTransactions extends ManageRecords
{
    protected static string $resource = TransactionResource::class;

    public function getSubheading(): ?string
    {
        $q = Transaction::whereDate('trx_date', today())->where('status', 'lunas');

        return 'Hari ini: '.$q->count().' nota · '.Erp::rp((clone $q)->sum('total')).'. Nota tidak bisa dihapus, hanya dibatalkan dengan alasan.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pos')->label('Ke kasir')->icon(Heroicon::OutlinedCalculator)->url(fn () => Cashier::getUrl()),
        ];
    }
}
