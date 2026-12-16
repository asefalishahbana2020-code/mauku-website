<?php

namespace App\Filament\Resources\GiftVouchers\Pages;

use App\Filament\Resources\GiftVouchers\GiftVoucherResource;
use App\Models\Customer;
use App\Services\Erp\Loyalty;
use App\Support\Erp;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use RuntimeException;

class ManageGiftVouchers extends ManageRecords
{
    protected static string $resource = GiftVoucherResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('redeem')->label('Tukar voucher')->icon(Heroicon::OutlinedArrowsRightLeft)
                ->modalHeading('Tukar voucher hadiah jadi saldo')->modalWidth('md')->modalSubmitActionLabel('Tukar')
                ->schema([
                    TextInput::make('code')->label('Kode voucher')->required()->placeholder('GV-XXXX-XXXX'),
                    Select::make('customer_id')->label('Pelanggan penerima')->required()->searchable()
                        ->getSearchResultsUsing(fn (string $search) => Customer::where('name', 'like', "%{$search}%")->orWhere('phone', 'like', '%'.preg_replace('/\D/', '', $search).'%')
                            ->limit(20)->get()->mapWithKeys(fn ($c) => [$c->id => $c->name.($c->phone ? ' · '.$c->phone : '')]))
                        ->helperText('Belum terdaftar? Tambahkan dulu di menu Pelanggan.'),
                ])
                ->action(function (array $data, Action $action) {
                    try {
                        $v = Loyalty::redeem($data['code'], (int) $data['customer_id']);
                        Notification::make()->success()->title('Saldo bertambah '.Erp::rp($v->amount))->send();
                    } catch (RuntimeException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                        $action->halt();
                    }
                }),
        ];
    }
}
