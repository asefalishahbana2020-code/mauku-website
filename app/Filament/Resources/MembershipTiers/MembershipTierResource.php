<?php

namespace App\Filament\Resources\MembershipTiers;

use App\Filament\Resources\MembershipTiers\Pages\ManageMembershipTiers;
use App\Models\CustomerMembership;
use App\Models\MembershipTier;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

/** Tingkat member: manfaatnya cashback ke saldo & promo khusus member (tanpa diskon member). */
class MembershipTierResource extends Resource
{
    use RoleGate;

    protected static ?string $model = MembershipTier::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static ?string $modelLabel = 'tingkat member';

    protected static ?string $pluralModelLabel = 'Member';

    protected static ?string $navigationLabel = 'Member';

    protected static string|\UnitEnum|null $navigationGroup = Erp::G_CUSTOMER;

    protected static ?string $slug = 'erp/member';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nama tingkat')->required()->maxLength(50)->placeholder('mis. Silver / Gold'),
            TextInput::make('cashback_rate')->label('Cashback ke saldo')->numeric()->minValue(0)->maxValue(100)->default(0)->suffix('%')
                ->helperText('Persen dari belanja yang dibayar uang (bukan saldo).'),
            TextInput::make('price')->label('Biaya member')->numeric()->minValue(0)->default(0)->prefix('Rp'),
            TextInput::make('validity_days')->label('Berlaku')->numeric()->required()->minValue(1)->default(365)->suffix('hari'),
            Toggle::make('active')->label('Dijual')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')->defaultSort('sort')
            ->columns([
                TextColumn::make('name')->label('Tingkat')->weight('bold'),
                TextColumn::make('cashback_rate')->label('Cashback')->suffix('%'),
                TextColumn::make('price')->label('Biaya')->formatStateUsing(fn ($state) => Erp::rp($state))->description(fn (MembershipTier $r) => $r->validity_days.' hari'),
                TextColumn::make('members')->label('Member aktif')->state(fn (MembershipTier $r) => CustomerMembership::where('tier_id', $r->id)->where('status', 'aktif')->whereDate('end_date', '>=', today())->count()),
                ToggleColumn::make('active')->label('Dijual'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading('Belum ada tingkat member')
            ->emptyStateDescription('Diskon member tidak dipakai: manfaat member = cashback ke saldo & promo khusus member.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageMembershipTiers::route('/')];
    }
}
