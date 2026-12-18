<?php

namespace App\Filament\Pages;

use App\Models\CashEntry;
use App\Models\FinanceCategory;
use App\Models\RecurringExpense;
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

    public static function getNavigationBadge(): ?string
    {
        try {
            $n = RecurringExpense::dueCount();
        } catch (\Throwable) {
            return null; // tabel belum ada (sebelum migrasi)
        }

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pengeluaran rutin bulan ini belum dicatat';
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    private static function recurringSchema(): array
    {
        return [
            TextInput::make('name')->label('Nama')->required()->maxLength(80)->placeholder('mis. Sewa ruko, Listrik, Internet'),
            Select::make('category_id')->label('Kategori')->native(false)->searchable()->required()
                ->options(fn () => FinanceCategory::where('kind', 'pengeluaran')->orderBy('sort')->orderBy('name')->pluck('name', 'id'))
                ->createOptionForm([TextInput::make('name')->label('Nama kategori baru')->required()->maxLength(60)])
                ->createOptionUsing(fn (array $data) => FinanceCategory::create(['name' => $data['name'], 'kind' => 'pengeluaran', 'sort' => 40])->id),
            TextInput::make('amount')->label('Jumlah biasanya (Rp)')->numeric()->required()->minValue(1)->helperText('Bisa diubah saat dicatat (mis. listrik berubah tiap bulan).'),
            Radio::make('account')->label('Dibayar dari')->options(Finance::ACCOUNTS)->inline()->required()->default('kas'),
            TextInput::make('day')->label('Jatuh tempo tiap tanggal')->numeric()->required()->minValue(1)->maxValue(28)->default(1),
        ];
    }

    public function recurringAction(): Action
    {
        return Action::make('recurring')->label('Tambah rutin')->icon(Heroicon::OutlinedPlus)->size('sm')->color('gray')
            ->modalHeading(fn (array $arguments) => isset($arguments['id']) ? 'Ubah pengeluaran rutin' : 'Pengeluaran rutin baru')->modalWidth('lg')->modalSubmitActionLabel('Simpan')
            ->fillForm(fn (array $arguments) => isset($arguments['id']) ? RecurringExpense::findOrFail($arguments['id'])->only(['name', 'category_id', 'amount', 'account', 'day']) : ['account' => 'kas', 'day' => 1])
            ->schema(self::recurringSchema())
            ->action(function (array $data, array $arguments) {
                $data['amount'] = (int) $data['amount'];
                $data['day'] = min(28, max(1, (int) $data['day']));
                isset($arguments['id']) ? RecurringExpense::findOrFail($arguments['id'])->update($data) : RecurringExpense::create($data + ['active' => true]);
                Notification::make()->success()->title('Pengeluaran rutin disimpan')->send();
            });
    }

    public function editRecurringAction(): Action
    {
        return $this->recurringAction()->name('editRecurring')->label('Ubah')->link()->icon(null)->size('xs')->color('gray');
    }

    public function postRecurringAction(): Action
    {
        return Action::make('postRecurring')->label('Catat')->button()->size('xs')
            ->modalHeading(fn (array $arguments) => 'Catat '.(RecurringExpense::find($arguments['id'] ?? 0)?->name ?? 'rutin').' bulan ini')->modalWidth('md')->modalSubmitActionLabel('Catat ke Keuangan')
            ->fillForm(fn (array $arguments) => ($r = RecurringExpense::findOrFail($arguments['id'])) ? ['amount' => $r->amount, 'account' => $r->account, 'entry_date' => today()->toDateString()] : [])
            ->schema([
                TextInput::make('amount')->label('Jumlah (Rp)')->numeric()->required()->minValue(1),
                Radio::make('account')->label('Dibayar dari')->options(Finance::ACCOUNTS)->inline()->required(),
                DatePicker::make('entry_date')->label('Tanggal bayar')->required()->native(false)->maxDate(today())->minDate(today()->startOfMonth())->displayFormat('d M Y'),
            ])
            ->action(function (array $data, array $arguments) {
                $r = RecurringExpense::findOrFail($arguments['id']);
                $done = CashEntry::where('recurring_id', $r->id)->whereBetween('entry_date', [today()->startOfMonth()->toDateString(), today()->endOfMonth()->toDateString()])->exists();
                if ($done) {
                    Notification::make()->warning()->title($r->name.' bulan ini sudah dicatat.')->send();

                    return;
                }
                CashEntry::create(['entry_date' => $data['entry_date'], 'type' => 'pengeluaran', 'category_id' => $r->category_id, 'account' => $data['account'],
                    'amount' => (int) $data['amount'], 'description' => $r->name.' '.today()->translatedFormat('F Y'), 'recurring_id' => $r->id, 'created_by' => auth()->id()]);
                Notification::make()->success()->title($r->name.' tercatat')->send();
            });
    }

    public function stopRecurringAction(): Action
    {
        return Action::make('stopRecurring')->label('Hapus')->link()->color('danger')->size('xs')->requiresConfirmation()
            ->modalHeading('Hapus dari daftar rutin?')->modalDescription('Catatan yang sudah masuk Keuangan tetap ada.')->modalSubmitActionLabel('Hapus')
            ->action(function (array $arguments) {
                RecurringExpense::whereKey($arguments['id'])->update(['active' => false]);
                Notification::make()->success()->title('Dihapus dari daftar rutin')->send();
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
