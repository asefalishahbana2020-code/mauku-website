<?php

namespace App\Filament\Resources\Promos;

use App\Filament\Resources\Promos\Pages\ManagePromos;
use App\Models\MembershipTier;
use App\Models\Promo;
use App\Models\Transaction;
use App\Models\Treatment;
use App\Models\TreatmentCategory;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

/** Promo & voucher: satu promo per nota, kasir otomatis memilih potongan terbesar. */
class PromoResource extends Resource
{
    use RoleGate;

    protected static ?string $model = Promo::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?string $modelLabel = 'promo';

    protected static ?string $pluralModelLabel = 'Promo & voucher';

    protected static ?string $navigationLabel = 'Promo & voucher';

    protected static string|\UnitEnum|null $navigationGroup = Erp::G_SALES;

    protected static ?string $slug = 'erp/promo';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Grid::make(2)->schema([
                TextInput::make('name')->label('Nama promo')->required()->maxLength(100)->placeholder('mis. Hari Ibu 15%'),
                Radio::make('kind')->label('Cara pakai')->options(['otomatis' => 'Otomatis di kasir', 'kode' => 'Pakai kode voucher'])->default('otomatis')->inline()->live(),
                TextInput::make('code')->label('Kode voucher')->maxLength(30)->regex('/^[A-Za-z0-9_-]+$/')->placeholder('mis. HARIIBU15 / KOL-RINA')
                    ->visible(fn (Get $get) => $get('kind') === 'kode')->required(fn (Get $get) => $get('kind') === 'kode')
                    ->unique(ignoreRecord: true)->dehydrateStateUsing(fn ($state) => strtoupper((string) $state))
                    ->helperText('Huruf, angka, strip. Cocok untuk kode khusus KOL.'),
            ]),
            Section::make('Potongan')->compact()->schema([
                Grid::make(4)->schema([
                    Select::make('discount_type')->label('Jenis')->options(['persen' => 'Persen', 'nominal' => 'Rupiah'])->default('persen')->required()->native(false)->live(),
                    TextInput::make('value')->label('Besar potongan')->numeric()->required()->minValue(1)
                        ->maxValue(fn (Get $get) => $get('discount_type') === 'persen' ? 100 : null)
                        ->suffix(fn (Get $get) => $get('discount_type') === 'persen' ? '%' : null)->prefix(fn (Get $get) => $get('discount_type') === 'persen' ? null : 'Rp'),
                    TextInput::make('max_discount')->label('Maksimal potongan')->numeric()->prefix('Rp')->visible(fn (Get $get) => $get('discount_type') === 'persen'),
                    TextInput::make('min_spend')->label('Minimal belanja')->numeric()->prefix('Rp')->default(0),
                ]),
                Grid::make(2)->schema([
                    Select::make('scope')->label('Berlaku untuk')->options(['semua' => 'Semua layanan & paket', 'kategori' => 'Kategori tertentu', 'layanan' => 'Layanan tertentu'])
                        ->default('semua')->native(false)->live(),
                    Select::make('scope_ids')->label(fn (Get $get) => $get('scope') === 'kategori' ? 'Pilih kategori' : 'Pilih layanan')->multiple()->searchable()
                        ->options(fn (Get $get) => $get('scope') === 'kategori' ? TreatmentCategory::pluck('name', 'id') : Treatment::where('active', true)->orderBy('name')->pluck('name', 'id'))
                        ->visible(fn (Get $get) => $get('scope') !== 'semua')->required(fn (Get $get) => $get('scope') !== 'semua'),
                ]),
            ]),
            Section::make('Waktu berlaku')->compact()->collapsible()->schema([
                Grid::make(4)->schema([
                    DatePicker::make('start_date')->label('Mulai')->native(false),
                    DatePicker::make('end_date')->label('Sampai')->native(false)->afterOrEqual('start_date'),
                    TextInput::make('time_from')->label('Jam mulai')->type('time'),
                    TextInput::make('time_to')->label('Jam selesai')->type('time'),
                ]),
                CheckboxList::make('days')->label('Hanya hari (kosong = setiap hari)')->columns(7)
                    ->options([1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 0 => 'Min']),
            ]),
            Section::make('Batasan')->compact()->collapsible()->schema([
                Grid::make(3)->schema([
                    Toggle::make('member_only')->label('Khusus member')->live()->inline(false),
                    TextInput::make('quota')->label('Kuota total')->numeric()->minValue(1)->placeholder('tanpa batas'),
                    TextInput::make('per_customer')->label('Maks. per pelanggan')->numeric()->minValue(1)->placeholder('tanpa batas'),
                ]),
                Select::make('member_tier_ids')->label('Tingkat member (kosong = semua member)')->multiple()
                    ->options(fn () => MembershipTier::pluck('name', 'id'))->visible(fn (Get $get) => $get('member_only')),
            ]),
            Grid::make(2)->schema([
                Toggle::make('active')->label('Aktif')->default(true),
                Textarea::make('notes')->label('Catatan')->rows(1)->maxLength(300),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('name')->label('Promo')->weight('bold')->searchable(['name', 'code'])
                    ->description(fn (Promo $r) => $r->kind === 'kode' ? 'Kode: '.$r->code : 'Otomatis di kasir'),
                TextColumn::make('value')->label('Potongan')->state(fn (Promo $r) => $r->discount_type === 'persen'
                    ? rtrim(rtrim(number_format($r->value, 2, ',', ''), '0'), ',').'%'.($r->max_discount ? ' (maks '.Erp::rp($r->max_discount).')' : '')
                    : Erp::rp($r->value))
                    ->description(fn (Promo $r) => $r->min_spend ? 'Min. belanja '.Erp::rp($r->min_spend) : null),
                TextColumn::make('period')->label('Berlaku')->state(fn (Promo $r) => ($r->start_date || $r->end_date)
                    ? ($r->start_date?->translatedFormat('d M') ?? '…').' – '.($r->end_date?->translatedFormat('d M Y') ?? '…') : 'Selalu')
                    ->description(fn (Promo $r) => $r->member_only ? 'Khusus member' : null),
                TextColumn::make('uses')->label('Dipakai')->state(function (Promo $r) {
                    $q = Transaction::where('promo_id', $r->id)->where('status', 'lunas');

                    return (clone $q)->count().'x · '.Erp::rp((clone $q)->sum('promo_discount'));
                })->description(fn (Promo $r) => $r->quota ? 'Kuota '.$r->quota : null),
                ToggleColumn::make('active')->label('Aktif'),
            ])
            ->recordActions([EditAction::make()->modalWidth('3xl'), DeleteAction::make()])
            ->emptyStateHeading('Belum ada promo')
            ->emptyStateDescription('Satu nota hanya memakai satu promo: kasir otomatis memilih potongan terbesar.');
    }

    public static function getPages(): array
    {
        return ['index' => ManagePromos::route('/')];
    }
}
