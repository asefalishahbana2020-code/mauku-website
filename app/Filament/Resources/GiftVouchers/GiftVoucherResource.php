<?php

namespace App\Filament\Resources\GiftVouchers;

use App\Filament\Resources\GiftVouchers\Pages\ManageGiftVouchers;
use App\Models\GiftVoucher;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Voucher hadiah: dijual di kasir (deposit), ditukar penerima menjadi saldo. */
class GiftVoucherResource extends Resource
{
    use RoleGate;

    protected static ?string $model = GiftVoucher::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGiftTop;

    protected static ?string $modelLabel = 'voucher hadiah';

    protected static ?string $pluralModelLabel = 'Voucher hadiah';

    protected static ?string $navigationLabel = 'Voucher hadiah';

    protected static string|\UnitEnum|null $navigationGroup = Erp::G_SALES;

    protected static ?string $slug = 'erp/voucher-hadiah';

    protected static ?int $navigationSort = 4;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['buyer', 'redeemer', 'soldTransaction']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('code')->label('Kode')->weight('bold')->searchable()->copyable()
                    ->description(fn (GiftVoucher $r) => 'Nota '.$r->soldTransaction?->number),
                TextColumn::make('amount')->label('Nilai')->formatStateUsing(fn ($state) => Erp::rp($state)),
                TextColumn::make('buyer.name')->label('Pembeli')->placeholder('Umum'),
                TextColumn::make('status')->label('Status')->badge()
                    ->state(fn (GiftVoucher $r) => $r->status === 'aktif' && $r->expires_on->lt(today()) ? 'kedaluwarsa' : $r->status)
                    ->color(fn ($state) => match ($state) {
                        'aktif' => 'success', 'ditukar' => 'info', default => 'gray'
                    })
                    ->formatStateUsing(fn ($state) => ucfirst($state))
                    ->description(fn (GiftVoucher $r) => $r->status === 'ditukar' ? 'oleh '.$r->redeemer?->name.' · '.$r->redeemed_at?->translatedFormat('d M Y') : 's/d '.$r->expires_on->translatedFormat('d M Y')),
            ])
            ->filters([SelectFilter::make('status')->options(['aktif' => 'Aktif', 'ditukar' => 'Ditukar', 'batal' => 'Batal'])])
            ->emptyStateHeading('Belum ada voucher hadiah')
            ->emptyStateDescription('Dijual dari Kasir (jenis item "Voucher hadiah").');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ManageGiftVouchers::route('/')];
    }
}
