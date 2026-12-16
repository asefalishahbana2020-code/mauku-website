<?php

namespace App\Filament\Resources\Customers;

use App\Filament\Resources\Customers\Pages\ManageCustomers;
use App\Models\Customer;
use App\Support\Erp;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $modelLabel = 'pelanggan';

    protected static ?string $pluralModelLabel = 'Pelanggan';

    protected static ?string $navigationLabel = 'Pelanggan';

    protected static string|\UnitEnum|null $navigationGroup = Erp::GROUP;

    protected static ?string $slug = 'erp/pelanggan';

    protected static ?int $navigationSort = 21;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nama')->required()->maxLength(120),
            TextInput::make('phone')->label('No. WhatsApp')->tel()->maxLength(20)->placeholder('08xx')
                ->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule) => $rule->whereNull('deleted_at'))
                ->dehydrateStateUsing(fn ($state) => Erp::phone($state))
                ->validationMessages(['unique' => 'Nomor ini sudah terdaftar sebagai pelanggan lain.']),
            Select::make('gender')->label('Jenis kelamin')->options(['P' => 'Perempuan', 'L' => 'Laki-laki (anak)'])->default('P')->native(false),
            DatePicker::make('birth_date')->label('Tanggal lahir')->native(false)->displayFormat('d/m/Y')->maxDate(now()),
            TextInput::make('area')->label('Kecamatan / area')->maxLength(80)->placeholder('mis. Bekasi Barat')->datalist(['Bekasi Barat', 'Bekasi Timur', 'Bekasi Selatan', 'Bekasi Utara', 'Rawalumbu', 'Medan Satria', 'Jatiasih', 'Pondok Gede', 'Bantar Gebang', 'Mustika Jaya', 'Jatisampurna', 'Pondok Melati']),
            Select::make('source')->label('Tahu Mauku dari mana?')->options(Erp::SOURCES)->native(false),
            TextInput::make('address')->label('Alamat (untuk home care)')->maxLength(255)->columnSpanFull(),
            Textarea::make('notes')->label('Catatan (alergi, preferensi)')->rows(2)->maxLength(1000)->columnSpanFull(),
            Toggle::make('wa_opt_out')->label('Tidak mau menerima WhatsApp promosi'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Cari nama atau nomor')
            ->columns([
                TextColumn::make('name')->label('Nama')->weight('bold')->searchable()->description(fn (Customer $r) => $r->notes ? str($r->notes)->limit(40) : null),
                TextColumn::make('phone')->label('WhatsApp')->searchable()->placeholder('–')->copyable(),
                TextColumn::make('area')->label('Area')->placeholder('–')->toggleable(),
                TextColumn::make('source')->label('Tahu dari')->formatStateUsing(fn ($state) => Erp::SOURCES[$state] ?? $state)->placeholder('–')->toggleable(),
                TextColumn::make('birth_date')->label('Ulang tahun')->date('d M')->placeholder('–')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Terdaftar')->date('d M Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('source')->label('Tahu dari')->options(Erp::SOURCES),
            ])
            ->recordActions([
                Action::make('wa')->label('WA')->icon(Heroicon::OutlinedChatBubbleLeftRight)->color('success')
                    ->visible(fn (Customer $r) => (bool) $r->phone)->url(fn (Customer $r) => Erp::wa($r->phone), true),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->emptyStateHeading('Belum ada pelanggan')
            ->emptyStateDescription('Pelanggan juga otomatis tercatat saat booking atau transaksi di kasir.');
    }

    public static function importRow(array $r): bool
    {
        if (($r['nama'] ?? '') === '') {
            return false;
        }
        $phone = Erp::phone($r['hp'] ?? null);
        if ($phone && Customer::where('phone', $phone)->exists()) {
            return false;
        }
        $g = strtoupper(substr($r['jenis_kelamin'] ?? '', 0, 1));
        Customer::create([
            'name' => $r['nama'], 'phone' => $phone, 'gender' => in_array($g, ['P', 'L'], true) ? $g : null,
            'birth_date' => \App\Filament\Erp\CsvImport::date($r['tanggal_lahir'] ?? null),
            'address' => ($r['alamat'] ?? '') ?: null, 'notes' => ($r['catatan'] ?? '') ?: null,
        ]);

        return true;
    }

    public static function getPages(): array
    {
        return ['index' => ManageCustomers::route('/')];
    }
}
