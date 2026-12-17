<?php

namespace App\Filament\Resources\Services;

use App\Filament\Resources\Services\Pages\ManageServices;
use App\Models\Service;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class ServiceResource extends Resource
{
    use RoleGate;

    protected static ?string $model = Service::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $modelLabel = 'layanan';

    protected static ?string $pluralModelLabel = 'Layanan utama';

    protected static ?string $navigationLabel = 'Layanan utama';

    protected static string|\UnitEnum|null $navigationGroup = 'Isi Website';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama layanan')->required()->maxLength(80),
            TextInput::make('duration')->label('Durasi')->placeholder('mis. 90–120 menit')->maxLength(40),
            Textarea::make('description')->label('Deskripsi singkat')->rows(3)->maxLength(220)->columnSpanFull(),
            FileUpload::make('image')->label('Foto')->image()->disk('public')->directory('layanan')
                ->imageEditor()->maxSize(40960)->automaticallyResizeImagesMode('contain')->automaticallyResizeImagesToWidth('1200')->automaticallyResizeImagesToHeight('1200')->helperText('JPG/PNG/WebP, maks 40 MB. Foto otomatis diperkecil.')->columnSpanFull(),
            Toggle::make('home_care')->label('Bisa home care')->helperText('Mati = hanya di store')->default(true),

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
                ImageColumn::make('image')->label('Foto')->disk('public')->square(),
                TextColumn::make('name')->label('Nama')->searchable()->weight('bold'),
                TextColumn::make('duration')->label('Durasi'),
                ToggleColumn::make('home_care')->label('Home care'),

                ToggleColumn::make('is_active')->label('Tampil'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->emptyStateHeading('Belum ada layanan');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageServices::route('/'),
        ];
    }
}
