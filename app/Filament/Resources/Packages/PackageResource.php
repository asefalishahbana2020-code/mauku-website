<?php

namespace App\Filament\Resources\Packages;

use App\Filament\Resources\Packages\Pages\ManagePackages;
use App\Models\Package;
use App\Models\Treatment;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

/** Paket prepaid: dijual di kasir (penjualan saat dibeli), sesi dipakai di kunjungan berikutnya. */
class PackageResource extends Resource
{
    use RoleGate;

    protected static ?string $model = Package::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static ?string $modelLabel = 'paket';

    protected static ?string $pluralModelLabel = 'Paket';

    protected static ?string $navigationLabel = 'Paket';

    protected static string|\UnitEnum|null $navigationGroup = Erp::GROUP;

    protected static ?string $slug = 'erp/paket';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Grid::make(3)->schema([
                TextInput::make('name')->label('Nama paket')->required()->maxLength(100)->placeholder('mis. 5x Body Massage'),
                TextInput::make('price')->label('Harga paket')->numeric()->required()->minValue(0)->prefix('Rp'),
                TextInput::make('validity_days')->label('Berlaku')->numeric()->required()->minValue(1)->default(180)->suffix('hari'),
            ]),
            Repeater::make('items')->relationship()->label('Isi paket')->minItems(1)->defaultItems(1)->addActionLabel('Tambah layanan')->columns(3)->schema([
                Select::make('treatment_id')->label('Layanan')->options(fn () => Treatment::where('active', true)->orderBy('name')->get()->mapWithKeys(fn ($t) => [$t->id => $t->name.' · '.Erp::rp($t->price)]))
                    ->required()->searchable()->columnSpan(2),
                TextInput::make('qty')->label('Jumlah sesi')->numeric()->required()->minValue(1)->default(1),
            ]),
            Textarea::make('description')->label('Keterangan')->rows(2)->maxLength(500),
            Toggle::make('active')->label('Dijual')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('items.treatment'))
            ->columns([
                TextColumn::make('name')->label('Paket')->weight('bold')->searchable()
                    ->description(fn (Package $r) => $r->items->map(fn ($i) => $i->qty.'x '.$i->treatment?->name)->join(', ')),
                TextColumn::make('price')->label('Harga')->formatStateUsing(fn ($state) => Erp::rp($state))
                    ->description(function (Package $r) {
                        $normal = $r->items->sum(fn ($i) => ($i->treatment?->price ?? 0) * $i->qty);

                        return $normal > $r->price ? 'Normal '.Erp::rp($normal).' (hemat '.Erp::rp($normal - $r->price).')' : null;
                    }),
                TextColumn::make('validity_days')->label('Berlaku')->suffix(' hari'),
                ToggleColumn::make('active')->label('Dijual'),
            ])
            ->recordActions([EditAction::make()->modalWidth('2xl'), DeleteAction::make()])
            ->emptyStateHeading('Belum ada paket');
    }

    public static function getPages(): array
    {
        return ['index' => ManagePackages::route('/')];
    }
}
