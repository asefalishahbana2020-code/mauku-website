<?php

namespace App\Filament\Resources\Materials;

use App\Filament\Resources\Materials\Pages\ManageMaterials;
use App\Models\Material;
use App\Models\StockMove;
use App\Services\Erp\Stock;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use RuntimeException;

/** Bahan habis pakai: stok, batas minimal, harga rata-rata, riwayat. */
class MaterialResource extends Resource
{
    use RoleGate;

    protected static ?string $model = Material::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static ?string $modelLabel = 'bahan';

    protected static ?string $pluralModelLabel = 'Stok bahan';

    protected static ?string $navigationLabel = 'Stok bahan';

    protected static string|\UnitEnum|null $navigationGroup = Erp::G_MONEY;

    protected static ?string $slug = 'erp/stok-bahan';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nama bahan')->required()->maxLength(80)->placeholder('mis. Minyak pijat lavender'),
            TextInput::make('unit')->label('Satuan')->required()->maxLength(12)->default('ml')->placeholder('ml / gram / pcs / lembar'),
            TextInput::make('min_stock')->label('Batas stok menipis')->numeric()->minValue(0)->default(0),
            TextInput::make('cost')->label('Harga beli per satuan (Rp)')->numeric()->minValue(0)->default(0)
                ->helperText('Berubah otomatis (rata-rata) saat stok masuk.'),
            TextInput::make('initial_qty')->label('Stok awal')->numeric()->minValue(0)->visibleOn('create'),
            Toggle::make('active')->label('Masih dipakai')->default(true)->inline(false),
            TextInput::make('notes')->label('Catatan')->maxLength(200)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        $stock = fn (Builder $query) => $query->addSelect(['on_hand' => StockMove::selectRaw('COALESCE(SUM(qty), 0)')->whereColumn('material_id', 'materials.id')]);

        return $table->modifyQueryUsing($stock)->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Bahan')->weight('bold')->searchable()->description(fn (Material $r) => $r->notes),
                TextColumn::make('on_hand')->label('Stok')->sortable()
                    ->formatStateUsing(fn ($state, Material $r) => Stock::fmt((float) $state).' '.$r->unit)
                    ->color(fn ($state, Material $r) => (float) $state <= $r->min_stock ? 'danger' : null)
                    ->description(fn ($state, Material $r) => (float) $state <= $r->min_stock && $r->active ? 'Menipis — segera beli' : null),
                TextColumn::make('min_stock')->label('Batas')->formatStateUsing(fn ($state, Material $r) => Stock::fmt((float) $state).' '.$r->unit),
                TextColumn::make('cost')->label('Harga / satuan')->formatStateUsing(fn ($state) => Erp::rp(round((float) $state))),
                TextColumn::make('value')->label('Nilai stok')->state(fn (Material $r) => Erp::rp(max(0, (float) $r->on_hand) * $r->cost)),
                TextColumn::make('used')->label('Dipakai 30 hari')->state(fn (Material $r) => Stock::fmt(-(float) $r->moves()->whereIn('type', ['treatment', 'batal'])->whereDate('date', '>=', today()->subDays(30))->sum('qty')).' '.$r->unit),
                ToggleColumn::make('active')->label('Aktif'),
            ])
            ->filters([Filter::make('low')->label('Hanya yang menipis')->query(fn (Builder $query) => $query->whereRaw('(SELECT COALESCE(SUM(qty),0) FROM stock_moves WHERE material_id = materials.id) <= materials.min_stock'))])
            ->recordActions([
                Action::make('use')->label('Pakai')->icon(Heroicon::OutlinedMinusCircle)->color('gray')
                    ->modalHeading(fn (Material $r) => 'Pemakaian lain · '.$r->name)->modalDescription('Untuk bahan rusak, tumpah, sampel. Pemakaian layanan sudah otomatis.')
                    ->modalWidth('md')->modalSubmitActionLabel('Simpan')
                    ->schema([
                        TextInput::make('qty')->label('Jumlah')->numeric()->minValue(0.01)->required(),
                        TextInput::make('notes')->label('Keterangan')->required()->maxLength(200),
                    ])
                    ->action(function (Material $record, array $data, Action $action) {
                        try {
                            Stock::useManual($record, (float) $data['qty'], $data['notes']);
                        } catch (RuntimeException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                            $action->halt();
                        }
                        Notification::make()->success()->title('Tercatat')->send();
                    }),
                Action::make('history')->label('Riwayat')->icon(Heroicon::OutlinedClock)->color('gray')
                    ->modalHeading(fn (Material $r) => 'Riwayat stok · '.$r->name)->modalSubmitAction(false)->modalCancelActionLabel('Tutup')
                    ->modalContent(fn (Material $record) => new HtmlString(self::historyHtml($record))),
                EditAction::make(),
                DeleteAction::make()->visible(fn (Material $r) => ! $r->moves()->exists()),
            ])
            ->emptyStateHeading('Belum ada bahan')->emptyStateDescription('Tambahkan bahan (minyak pijat, masker, krim…), lalu atur resepnya di Layanan & harga.');
    }

    public static function historyHtml(Material $m): string
    {
        $rows = $m->moves()->orderByDesc('date')->orderByDesc('id')->limit(60)->get();
        $trx = DB::table('transactions')->whereIn('id', $rows->pluck('transaction_id')->filter())->pluck('number', 'id');
        $h = '<table style="width:100%;font-size:.85rem;border-collapse:collapse">';
        foreach ($rows as $r) {
            $h .= '<tr style="border-top:1px solid rgba(127,127,127,.15)"><td style="padding:6px 4px">'.e($r->date->translatedFormat('d M Y')).'</td><td>'.e(StockMove::TYPES[$r->type] ?? $r->type)
                .'<br><small style="opacity:.6">'.e(trim(($trx[$r->transaction_id] ?? '').' '.($r->supplier ?? '').' '.($r->notes ?? ''))).'</small></td>'
                .'<td style="text-align:right;color:'.($r->qty < 0 ? '#991b1b' : '#3f4a24').'">'.($r->qty > 0 ? '+' : '').e(Stock::fmt($r->qty)).' '.e($m->unit).'</td></tr>';
        }

        return $rows->isEmpty() ? '<p style="opacity:.7">Belum ada mutasi.</p>' : $h.'</table>';
    }

    public static function getPages(): array
    {
        return ['index' => ManageMaterials::route('/')];
    }
}
