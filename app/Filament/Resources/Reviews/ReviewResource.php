<?php

namespace App\Filament\Resources\Reviews;

use App\Filament\Resources\Reviews\Pages\ManageReviews;
use App\Models\Review;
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

class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftEllipsis;

    protected static ?string $modelLabel = 'ulasan';

    protected static ?string $pluralModelLabel = 'Ulasan';

    protected static ?string $navigationLabel = 'Ulasan';

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama pelanggan')->required()->maxLength(60),
            TextInput::make('time_label')->label('Waktu')->placeholder('mis. 2 minggu lalu')->maxLength(40),
            Textarea::make('body')->label('Isi ulasan')->required()->rows(4)->maxLength(600)->columnSpanFull(),
            Select::make('rating')->label('Bintang')->options([5 => '5 bintang', 4 => '4 bintang', 3 => '3 bintang'])->default(5)->required(),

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
                TextColumn::make('name')->label('Nama')->weight('bold'),
                TextColumn::make('body')->label('Ulasan')->limit(70),
                TextColumn::make('rating')->label('Bintang'),

                ToggleColumn::make('is_active')->label('Tampil'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->emptyStateHeading('Belum ada ulasan');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageReviews::route('/'),
        ];
    }
}
