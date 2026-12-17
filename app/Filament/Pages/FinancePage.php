<?php

namespace App\Filament\Pages;

use App\Models\CashEntry;
use App\Models\FinanceCategory;
use App\Models\Shift;
use App\Services\Erp\Export;
use App\Services\Erp\Finance;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/** Keuangan: saldo kas & bank, laba rugi, arus uang, catatan pengeluaran/pemasukan. */
class FinancePage extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static ?string $navigationLabel = 'Keuangan';

    protected static ?string $title = 'Keuangan';

    protected static string|\UnitEnum|null $navigationGroup = Erp::G_MONEY;

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'erp/keuangan';

    protected string $view = 'filament.pages.finance';

    /** Bulan terpilih "Y-m". */
    #[Url]
    public ?string $m = null;

    public function months(): array
    {
        return collect(range(0, 23))->mapWithKeys(fn ($i) => [($d = today()->startOfMonth()->subMonthsNoOverflow($i))->format('Y-m') => $d->translatedFormat('F Y')])->all();
    }

    public function range(): array
    {
        $d = $this->m && preg_match('/^\d{4}-\d{2}$/', $this->m) ? Carbon::parse($this->m.'-01') : today()->startOfMonth();

        return [$d->copy()->startOfMonth()->toDateString(), min($d->copy()->endOfMonth()->toDateString(), today()->toDateString())];
    }

    public function entries()
    {
        [$f, $t] = $this->range();

        return CashEntry::with('category')->whereDate('entry_date', '>=', $f)->whereDate('entry_date', '<=', $t)->orderByDesc('entry_date')->orderByDesc('id')->get();
    }

    public function addAction(): Action
    {
        return Action::make('add')->label('Catat uang keluar / masuk')->icon(Heroicon::OutlinedPlus)
            ->modalHeading('Catat keuangan')->modalDescription('Penjualan kasir, komisi, gaji, kasbon, dan beli bahan (stok) sudah tercatat otomatis — jangan dicatat lagi di sini.')
            ->modalSubmitActionLabel('Simpan')
            ->fillForm(['type' => 'pengeluaran', 'account' => 'kas', 'entry_date' => today()->toDateString()])
            ->schema([
                Select::make('type')->label('Jenis')->options(CashEntry::TYPES)->required()->native(false)->live(),
                Select::make('category_id')->label('Kategori')->native(false)->searchable()
                    ->options(fn (Get $get) => FinanceCategory::where('kind', $get('type') === 'pemasukan' ? 'pemasukan' : 'pengeluaran')->orderBy('sort')->orderBy('name')->pluck('name', 'id'))
                    ->visible(fn (Get $get) => in_array($get('type'), ['pengeluaran', 'pemasukan'], true))->required(fn (Get $get) => in_array($get('type'), ['pengeluaran', 'pemasukan'], true))
                    ->createOptionForm([TextInput::make('name')->label('Nama kategori baru')->required()->maxLength(60)])
                    ->createOptionUsing(fn (array $data, Get $get) => FinanceCategory::create(['name' => $data['name'], 'kind' => $get('type') === 'pemasukan' ? 'pemasukan' : 'pengeluaran', 'sort' => 40])->id),
                TextInput::make('amount')->label('Jumlah (Rp)')->numeric()->required()->minValue(1),
                Radio::make('account')->label(fn (Get $get) => $get('type') === 'setor' ? 'Dari' : 'Dompet')->options(Finance::ACCOUNTS)->inline()->required()->live(),
                Toggle::make('from_drawer')->label('Diambil dari / masuk ke laci kasir yang sedang buka')
                    ->visible(fn (Get $get) => $get('account') === 'kas' && Shift::current()),
                DatePicker::make('entry_date')->label('Tanggal')->required()->native(false)->maxDate(today())->displayFormat('d M Y'),
                TextInput::make('description')->label('Keterangan')->maxLength(200)->placeholder('mis. Token listrik Desember'),
            ])
            ->action(function (array $data) {
                $shift = ($data['from_drawer'] ?? false) && $data['account'] === 'kas' ? Shift::current() : null;
                CashEntry::create([
                    'entry_date' => $data['entry_date'], 'type' => $data['type'], 'category_id' => in_array($data['type'], ['pengeluaran', 'pemasukan'], true) ? $data['category_id'] : null,
                    'account' => $data['account'], 'to_account' => $data['type'] === 'setor' ? ($data['account'] === 'kas' ? 'bank' : 'kas') : null,
                    'amount' => (int) $data['amount'], 'description' => $data['description'] ?: null, 'shift_id' => $shift?->id, 'created_by' => auth()->id(),
                ]);
                Notification::make()->success()->title('Tercatat')->send();
            });
    }

    public function deleteEntryAction(): Action
    {
        return Action::make('deleteEntry')->label('Hapus')->link()->color('danger')->requiresConfirmation()
            ->modalHeading('Hapus catatan ini?')->modalSubmitActionLabel('Hapus')
            ->action(function (array $arguments) {
                $e = CashEntry::find($arguments['id']);
                if ($e?->stock_ref) {
                    Notification::make()->danger()->title('Catatan ini dari stok masuk bahan. Koreksi lewat menu Stok bahan (opname).')->send();

                    return;
                }
                $e?->delete();
                Notification::make()->success()->title('Dihapus')->send();
            });
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label('Ekspor Excel')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->action(fn () => Export::sales(...$this->range())),
            $this->addAction(),
        ];
    }
}
