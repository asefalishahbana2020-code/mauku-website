<?php

namespace App\Filament\Resources\Materials\Pages;

use App\Filament\Resources\Materials\MaterialResource;
use App\Models\Material;
use App\Services\Erp\Export;
use App\Services\Erp\Stock;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use RuntimeException;

class ManageMaterials extends ManageRecords
{
    protected static string $resource = MaterialResource::class;

    public float $initialQty = 0;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label('Ekspor Excel')->icon(Heroicon::OutlinedDocumentArrowDown)->color('gray')
                ->modalHeading('Ekspor stok bahan')->modalWidth('md')->modalSubmitActionLabel('Unduh Excel')
                ->modalDescription('Berisi stok sekarang dan semua mutasi (masuk, dipakai, opname) pada tanggal yang dipilih.')
                ->fillForm(['from' => today()->startOfMonth()->toDateString(), 'to' => today()->toDateString()])
                ->schema([
                    DatePicker::make('from')->label('Dari')->required()->native(false)->displayFormat('d M Y'),
                    DatePicker::make('to')->label('Sampai')->required()->native(false)->displayFormat('d M Y'),
                ])
                ->action(fn (array $data) => Export::stock($data['from'], $data['to'])),
            Action::make('receive')->label('Stok masuk')->icon(Heroicon::OutlinedArrowDownTray)
                ->modalHeading('Stok masuk (beli bahan)')->modalWidth('3xl')->modalSubmitActionLabel('Simpan stok masuk')
                ->fillForm(['date' => today()->toDateString(), 'account' => 'kas', 'rows' => [['material_id' => null, 'qty' => null, 'total' => null]]])
                ->schema([
                    Repeater::make('rows')->label('Bahan')->columns(3)->addActionLabel('Tambah bahan')->minItems(1)->schema([
                        Select::make('material_id')->label('Bahan')->required()->native(false)->searchable()
                            ->options(fn () => Material::where('active', true)->orderBy('name')->get()->mapWithKeys(fn ($m) => [$m->id => $m->name.' ('.$m->unit.')'])),
                        TextInput::make('qty')->label('Jumlah')->numeric()->minValue(0.01)->required(),
                        TextInput::make('total')->label('Harga total (Rp)')->numeric()->minValue(0),
                    ]),
                    DatePicker::make('date')->label('Tanggal')->required()->native(false)->maxDate(today())->displayFormat('d M Y'),
                    TextInput::make('supplier')->label('Toko / pemasok')->maxLength(80),
                    Radio::make('account')->label('Dibayar dari')->options(['kas' => 'Kas (tunai)', 'bank' => 'Bank', '' => 'Tidak dicatat di Keuangan'])->inline(),
                    TextInput::make('notes')->label('Catatan')->maxLength(200),
                ])
                ->action(function (array $data, Action $action) {
                    try {
                        Stock::receive($data['rows'] ?? [], $data['date'], $data['supplier'] ?? null, $data['notes'] ?? null, ($data['account'] ?? '') ?: null);
                    } catch (RuntimeException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                        $action->halt();
                    }
                    Notification::make()->success()->title('Stok masuk tercatat')->send();
                }),
            Action::make('opname')->label('Stok opname')->icon(Heroicon::OutlinedClipboardDocumentList)->color('gray')
                ->modalHeading('Stok opname (hitung fisik)')->modalDescription('Isi jumlah sebenarnya di rak. Kosongkan bahan yang tidak dihitung. Selisih dicatat otomatis.')
                ->modalSubmitActionLabel('Simpan hasil hitung')
                ->schema(fn () => [
                    ...Stock::levels()->where('active', true)->map(fn ($m) => TextInput::make('c.'.$m->id)->label($m->name.' — tercatat '.Stock::fmt($m->on_hand).' '.$m->unit)->numeric()->minValue(0))->values()->all(),
                    TextInput::make('notes')->label('Catatan')->maxLength(200),
                ])
                ->action(function (array $data) {
                    $n = Stock::opname($data['c'] ?? [], $data['notes'] ?? null);
                    Notification::make()->success()->title($n ? $n.' bahan disesuaikan' : 'Tidak ada selisih')->send();
                }),
            CreateAction::make()->label('Tambah bahan')->color('gray')
                ->mutateDataUsing(function (array $data) {
                    $this->initialQty = (float) ($data['initial_qty'] ?? 0);
                    unset($data['initial_qty']);

                    return $data;
                })
                ->after(function (Material $record) {
                    if (($q = $this->initialQty) > 0) {
                        $record->moves()->create(['date' => today(), 'type' => 'masuk', 'qty' => $q, 'unit_cost' => $record->cost,
                            'total_cost' => (int) round($q * $record->cost), 'notes' => 'Stok awal', 'user_id' => auth()->id()]);
                    }
                }),
        ];
    }
}
