<?php

namespace App\Filament\Resources\Perks;

use App\Filament\Resources\Perks\Pages\ManagePerks;
use App\Models\Perk;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class PerkResource extends Resource
{
    protected static ?string $model = Perk::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static ?string $modelLabel = 'keunggulan';

    protected static ?string $pluralModelLabel = 'Keunggulan';

    protected static ?string $navigationLabel = 'Keunggulan';

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('Judul')->required()->maxLength(40),
            TextInput::make('subtitle')->label('Keterangan')->maxLength(60),
            Select::make('icon')->label('Ikon')->options(config('site.icons'))->default('sparkle')->required(),

            Toggle::make('is_active')->label('Tampilkan di website')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->reorderRecordsTriggerAction(fn ($action, bool $isReordering) => $action->button()->label($isReordering ? 'Selesai mengurutkan' : 'Ubah urutan'))
            ->columns([
                TextColumn::make('title')->label('Judul')->weight('bold'),
                TextColumn::make('subtitle')->label('Keterangan'),

                ToggleColumn::make('is_active')->label('Tampil'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->emptyStateHeading('Belum ada keunggulan');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePerks::route('/'),
        ];
    }
}
