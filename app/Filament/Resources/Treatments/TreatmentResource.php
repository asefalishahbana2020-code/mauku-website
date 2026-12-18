<?php

namespace App\Filament\Resources\Treatments;

use App\Filament\Erp\CsvImport;
use App\Filament\Resources\Treatments\Pages\ManageTreatments;
use App\Models\Material;
use App\Models\Treatment;
use App\Models\TreatmentCategory;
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
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TreatmentResource extends Resource
{
    use RoleGate;

    protected static ?string $model = Treatment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $modelLabel = 'layanan';

    protected static ?string $pluralModelLabel = 'Daftar layanan & harga';

    protected static ?string $navigationLabel = 'Layanan & harga';

    protected static string|\UnitEnum|null $navigationGroup = Erp::G_SALES;

    protected static ?string $slug = 'erp/layanan';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nama layanan')->required()->maxLength(120),
            Select::make('category_id')->label('Kategori')->relationship('category', 'name')->searchable()->preload()
                ->createOptionForm([TextInput::make('name')->label('Nama kategori')->required()->maxLength(80)]),
            Select::make('division')->label('Divisi')->options(['salon' => 'Salon', 'spa' => 'Spa'])->default('spa')->required()->native(false)
                ->helperText('Dasar persen komisi terapis.'),
            TextInput::make('code')->label('Kode (opsional)')->maxLength(20),
            TextInput::make('price')->label('Harga di Outlet')->numeric()->prefix('Rp')->minValue(0)->maxValue(100000000)->required(),
            TextInput::make('duration_min')->label('Durasi')->numeric()->suffix('menit')->minValue(5)->maxValue(600)->default(60)->required(),
            TextInput::make('return_days')->label('Siklus kembali')->numeric()->suffix('hari')->minValue(3)->maxValue(365)->placeholder('30')
                ->helperText('Biasanya pelanggan perlu layanan ini lagi setelah berapa hari (mis. Creambath 14, Massage 30). Dipakai papan Siklus pelanggan.'),
            Toggle::make('home_care')->label('Bisa home care')->helperText('Hanya layanan spa untuk wanita & anak.')->live(),
            TextInput::make('home_price')->label('Harga Home Care')->numeric()->prefix('Rp')->minValue(0)->maxValue(100000000)
                ->visible(fn (Get $get) => (bool) $get('home_care'))
                ->helperText('Kosongkan bila sama dengan harga di Outlet.'),
            Toggle::make('active')->label('Aktif')->default(true),
            Textarea::make('description')->label('Keterangan (opsional)')->rows(2)->maxLength(500)->columnSpanFull(),
            Repeater::make('materials')->relationship()->label('Bahan terpakai per 1x layanan (stok otomatis berkurang)')
                ->columnSpanFull()->columns(2)->defaultItems(0)->addActionLabel('Tambah bahan')->collapsible(false)
                ->schema([
                    Select::make('material_id')->label('Bahan')->required()->native(false)->searchable()
                        ->options(fn () => Material::where('active', true)->orderBy('name')->get()->mapWithKeys(fn ($m) => [$m->id => $m->name.' ('.$m->unit.')'])),
                    TextInput::make('qty')->label('Jumlah per layanan')->numeric()->minValue(0.01)->required(),
                ])->helperText('Kosongkan bila belum diatur. Daftar bahan di menu Stok bahan.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Layanan')->weight('bold')->searchable()->description(fn (Treatment $r) => $r->code),
                TextColumn::make('category.name')->label('Kategori')->placeholder('–')->sortable(),
                TextColumn::make('division')->label('Divisi')->badge()->formatStateUsing(fn ($state) => Erp::DIVISIONS[$state] ?? $state)
                    ->color(fn ($state) => $state === 'spa' ? 'success' : 'warning'),
                TextColumn::make('duration_min')->label('Durasi')->suffix(' mnt')->sortable(),
                TextColumn::make('price')->label('Harga di Outlet')->formatStateUsing(fn ($state) => Erp::rp($state))->sortable(),
                TextColumn::make('home_care')->label('Harga Home Care')->formatStateUsing(fn ($state, Treatment $r) => $state ? Erp::rp($r->priceFor('home')) : '–'),
                ToggleColumn::make('active')->label('Aktif'),
            ])
            ->filters([
                SelectFilter::make('category_id')->label('Kategori')->relationship('category', 'name'),
                SelectFilter::make('division')->label('Divisi')->options(['salon' => 'Salon', 'spa' => 'Spa']),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading('Belum ada layanan')
            ->emptyStateDescription('Tambah layanan satu per satu, atau klik "Impor CSV". Harga hanya terlihat di admin, tidak tampil di website.');
    }

    public static function importRow(array $r): bool
    {
        if (($r['nama'] ?? '') === '') {
            return false;
        }
        $cat = ($r['kategori'] ?? '') !== '' ? TreatmentCategory::firstOrCreate(['name' => $r['kategori']]) : null;
        $div = strtolower($r['divisi'] ?? '') ?: (preg_match('/hair|rambut|salon|nail|kuku|make ?up|creambath|smoothing|potong|cat/i', ($r['kategori'] ?? '').' '.$r['nama']) ? 'salon' : 'spa');
        Treatment::updateOrCreate(['name' => $r['nama']], [
            'category_id' => $cat?->id,
            'division' => in_array($div, ['salon', 'spa'], true) ? $div : 'spa',
            'duration_min' => max(5, CsvImport::int($r['durasi'] ?? '') ?: 60),
            'price' => CsvImport::int($r['harga'] ?? ''),
            'home_price' => ($r['harga_home'] ?? '') !== '' ? CsvImport::int($r['harga_home']) : null,
            'code' => ($r['kode'] ?? '') ?: null,
            'description' => ($r['deskripsi'] ?? '') ?: null,
        ]);

        return true;
    }

    public static function getPages(): array
    {
        return ['index' => ManageTreatments::route('/')];
    }
}
