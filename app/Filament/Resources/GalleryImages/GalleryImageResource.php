<?php

namespace App\Filament\Resources\GalleryImages;

use App\Filament\Resources\GalleryImages\Pages\ManageGalleryImages;
use App\Models\GalleryImage;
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

class GalleryImageResource extends Resource
{
    protected static ?string $model = GalleryImage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?string $modelLabel = 'foto';

    protected static ?string $pluralModelLabel = 'Galeri';

    protected static ?string $navigationLabel = 'Galeri';

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            FileUpload::make('image')->label('Foto')->image()->disk('public')->directory('galeri')->required()
                ->imageEditor()->maxSize(40960)->automaticallyResizeImagesMode('contain')->automaticallyResizeImagesToWidth('1920')->automaticallyResizeImagesToHeight('1920')->helperText('JPG/PNG/WebP, maks 40 MB. Foto otomatis diperkecil.')->columnSpanFull(),
            TextInput::make('caption')->label('Keterangan foto (untuk Google)')->maxLength(120),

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
                ImageColumn::make('image')->label('Foto')->disk('public')->square()->imageSize(64),
                TextColumn::make('caption')->label('Keterangan'),

                ToggleColumn::make('is_active')->label('Tampil'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->emptyStateHeading('Belum ada foto');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGalleryImages::route('/'),
        ];
    }
}
