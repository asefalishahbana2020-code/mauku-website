<?php

namespace App\Filament\Resources\Employees;

use App\Filament\Resources\Employees\Pages\ManageEmployees;
use App\Models\Employee;
use App\Support\Erp;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class EmployeeResource extends Resource
{
    protected static ?string $model = Employee::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?string $modelLabel = 'karyawan';

    protected static ?string $pluralModelLabel = 'Karyawan & terapis';

    protected static ?string $navigationLabel = 'Karyawan & terapis';

    protected static string|\UnitEnum|null $navigationGroup = Erp::GROUP;

    protected static ?string $slug = 'erp/karyawan';

    protected static ?int $navigationSort = 22;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nama panggilan')->required()->maxLength(80),
            TextInput::make('phone')->label('No. HP')->tel()->maxLength(20),
            Select::make('division')->label('Divisi')->options(Erp::DIVISIONS)->default('spa')->required()->native(false)
                ->helperText('Backoffice tidak dapat komisi standar.'),
            TextInput::make('position')->label('Jabatan')->maxLength(40)->placeholder('mis. Terapis spa, Hair stylist, Kasir'),
            Toggle::make('is_therapist')->label('Melayani pelanggan (muncul di booking)')->default(true),
            Toggle::make('active')->label('Masih bekerja')->default(true),
            ColorPicker::make('color')->label('Warna di kalender'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')->defaultSort('sort')
            ->reorderRecordsTriggerAction(fn ($action, bool $isReordering) => $action->button()->label($isReordering ? 'Selesai mengurutkan' : 'Ubah urutan'))
            ->columns([
                ColorColumn::make('color')->label(''),
                TextColumn::make('name')->label('Nama')->weight('bold')->searchable()->description(fn (Employee $r) => $r->position),
                TextColumn::make('division')->label('Divisi')->badge()->formatStateUsing(fn ($state) => Erp::DIVISIONS[$state] ?? $state)
                    ->color(fn ($state) => match ($state) { 'spa' => 'success', 'salon' => 'warning', default => 'gray' }),
                TextColumn::make('phone')->label('HP')->placeholder('–'),
                TextColumn::make('is_therapist')->label('Melayani')->formatStateUsing(fn ($state) => $state ? 'Ya' : '–'),
                ToggleColumn::make('active')->label('Aktif'),
            ])
            ->filters([SelectFilter::make('division')->label('Divisi')->options(Erp::DIVISIONS)])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading('Belum ada karyawan');
    }

    public static function importRow(array $r): bool
    {
        if (($r['nama'] ?? '') === '' || Employee::where('name', $r['nama'])->exists()) {
            return false;
        }
        $div = strtolower($r['divisi'] ?? '');
        Employee::create([
            'name' => $r['nama'], 'phone' => ($r['hp'] ?? '') ?: null, 'position' => ($r['jabatan'] ?? '') ?: null,
            'division' => array_key_exists($div, Erp::DIVISIONS) ? $div : 'spa',
            'is_therapist' => ! in_array(strtolower($r['terapis'] ?? 'ya'), ['tidak', 'no', '0', 'n'], true),
        ]);

        return true;
    }

    public static function getPages(): array
    {
        return ['index' => ManageEmployees::route('/')];
    }
}
