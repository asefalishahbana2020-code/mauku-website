<?php

namespace App\Filament\Pages;

use App\Models\Employee;
use App\Models\Setting;
use App\Services\Erp\Commission;
use App\Services\Erp\Export;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Url;
use RuntimeException;

/** Komisi terapis per periode: ringkasan, rincian, bayar, tutup periode, atur persen. */
class Commissions extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $navigationLabel = 'Komisi';

    protected static ?string $title = 'Komisi terapis';

    protected static string|\UnitEnum|null $navigationGroup = Erp::G_STAFF;

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'erp/komisi';

    protected string $view = 'filament.pages.commissions';

    /** Periode terpilih "Y-m-d_Y-m-d". */
    #[Url]
    public ?string $p = null;

    public function periods(): array
    {
        return Commission::periods();
    }

    public function current(): array
    {
        $list = $this->periods();
        foreach ($list as $x) {
            if ($this->p === $x['from']->toDateString().'_'.$x['to']->toDateString()) {
                return $x;
            }
        }

        return $list[0];
    }

    public function rows(): array
    {
        $c = $this->current();

        return Commission::report($c['from'], $c['to']);
    }

    private function fail(RuntimeException $e, ?Action $action = null): void
    {
        Notification::make()->danger()->title($e->getMessage())->send();
        $action?->halt();
    }

    public function rateSummary(): string
    {
        $d = today()->toDateString();
        $div = collect(['salon', 'spa', 'backoffice'])->map(fn ($v) => Erp::DIVISIONS[$v].' '.rtrim(rtrim(number_format(Commission::divisionRate($v, $d), 2, ',', ''), '0'), ',').'%')->join(' · ');
        $special = Employee::where('active', true)->get()->filter(fn ($e) => Commission::employeeRate($e->id, $d) !== null)
            ->map(fn ($e) => $e->name.' '.Commission::employeeRate($e->id, $d).'%')->join(', ');

        return 'Persen sekarang: '.$div.($special ? ' · Khusus: '.$special : '');
    }

    protected function getHeaderActions(): array
    {
        $cut = Commission::cutoffDay();

        return [
            Action::make('export')->label('Ekspor Excel')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->action(fn () => Export::commission($this->current()['from'], $this->current()['to'])),
            Action::make('rates')->label('Atur persen')->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                ->modalHeading('Atur persen komisi')->modalWidth('2xl')->modalSubmitActionLabel('Simpan')
                ->modalDescription('Dasar komisi = harga setelah diskon, sebelum pajak. Persen khusus terapis menggantikan persen divisinya.')
                ->fillForm(function () {
                    $d = today()->toDateString();

                    return [
                        'effective_from' => max(today(), Commission::firstOpenDate())->toDateString(),
                        'div' => collect(Erp::DIVISIONS)->map(fn ($l, $k) => Commission::divisionRate($k, $d))->all(),
                        'emp' => Employee::where('active', true)->get()->mapWithKeys(fn ($e) => [$e->id => Commission::employeeRate($e->id, $d)])->all(),
                    ];
                })
                ->schema(fn () => [
                    DatePicker::make('effective_from')->label('Berlaku mulai')->required()->native(false)->minDate(Commission::firstOpenDate())
                        ->helperText('Bila tanggalnya sudah lewat, nota sejak tanggal itu dihitung ulang (kecuali yang sudah dibayar).'),
                    Section::make('Persen per divisi')->compact()->schema([
                        Grid::make(3)->schema(collect(Erp::DIVISIONS)->map(fn ($l, $k) => TextInput::make("div.$k")->label($l)->numeric()->minValue(0)->maxValue(100)->suffix('%'))->values()->all()),
                    ]),
                    Section::make('Persen khusus per karyawan')->description('Kosongkan = ikut persen divisinya.')->compact()->collapsible()->schema([
                        Grid::make(3)->schema(Employee::where('active', true)->orderBy('division')->orderBy('name')->get()
                            ->map(fn ($e) => TextInput::make('emp.'.$e->id)->label($e->name.' ('.(Erp::DIVISIONS[$e->division] ?? $e->division).')')->numeric()->minValue(0)->maxValue(100)->suffix('%'))->all()),
                    ]),
                ])
                ->action(function (array $data, Action $action) {
                    try {
                        $r = Commission::saveRates(Carbon::parse($data['effective_from']), $data['div'] ?? [], $data['emp'] ?? []);
                        Notification::make()->success()->title($r['saved'].' perubahan persen disimpan')
                            ->body($r['changed'] ? $r['changed'].' layanan di nota lama dihitung ulang.' : null)->send();
                    } catch (RuntimeException $e) {
                        $this->fail($e, $action);
                    }
                }),
            Action::make('cutoff')->label('Periode: '.($cut ? 'cutoff tgl '.$cut : 'akhir bulan'))->icon(Heroicon::OutlinedCalendar)->color('gray')
                ->modalHeading('Tanggal cutoff komisi')->modalWidth('sm')
                ->fillForm(['day' => $cut])
                ->schema([Select::make('day')->label('Periode berakhir')->native(false)->required()
                    ->options([0 => 'Akhir bulan'] + collect(range(1, 28))->mapWithKeys(fn ($d) => [$d => 'Tanggal '.$d])->all())
                    ->helperText('Periode yang sudah ditutup tidak berubah.')])
                ->action(fn (array $data) => Setting::putMany(['erp_commission_cutoff' => (int) $data['day']])),
        ];
    }

    public function closeAction(): Action
    {
        return Action::make('close')->label('Tutup periode')->icon(Heroicon::OutlinedLockClosed)->color('warning')
            ->requiresConfirmation()->modalHeading('Tutup periode komisi?')
            ->modalDescription('Setelah ditutup, nota di periode ini tidak bisa dibatalkan dan persennya tidak bisa diubah. Owner bisa membuka kembali.')
            ->action(function () {
                $c = $this->current();
                try {
                    Commission::close($c['from'], $c['to']);
                    Notification::make()->success()->title('Periode ditutup')->send();
                } catch (RuntimeException $e) {
                    $this->fail($e);
                }
            });
    }

    public function reopenAction(): Action
    {
        return Action::make('reopen')->label('Buka kembali')->icon(Heroicon::OutlinedLockOpen)->color('gray')->requiresConfirmation()
            ->action(function () {
                $c = $this->current();
                Commission::reopen($c['id']);
                Notification::make()->success()->title('Periode dibuka kembali')->send();
            });
    }

    public function detailAction(): Action
    {
        return Action::make('detail')->label('Rincian')->link()->modalWidth('3xl')->modalSubmitAction(false)->modalCancelActionLabel('Tutup')
            ->modalHeading(fn (array $arguments) => 'Rincian komisi '.Employee::find($arguments['employee'])?->name)
            ->schema(function (array $arguments) {
                $c = $this->current();
                $rows = Commission::detail($arguments['employee'], $c['from'], $c['to']);
                $html = '<table style="width:100%;font-size:.85rem;border-collapse:collapse"><tr style="text-align:left;opacity:.7"><th>Tanggal</th><th>Nota</th><th>Layanan</th><th style="text-align:right">Dasar</th><th style="text-align:right">%</th><th style="text-align:right">Komisi</th></tr>';
                foreach ($rows as $r) {
                    $html .= '<tr style="border-top:1px solid rgba(127,127,127,.2)"><td>'.Carbon::parse($r->trx_date)->format('d/m').'</td><td>'.e($r->number).'<br><small>'.e($r->customer_name).'</small></td><td>'.e($r->name).($r->qty > 1 ? ' ×'.$r->qty : '').'</td>'
                        .'<td style="text-align:right">'.Erp::rp($r->commission_base).'</td><td style="text-align:right">'.(float) $r->commission_rate.'</td><td style="text-align:right">'.Erp::rp($r->commission_amount).($r->payout_id ? ' ✓' : '').'</td></tr>';
                }

                return [Text::make(new HtmlString($html.'</table><p style="font-size:.8rem;opacity:.7;margin-top:8px">✓ = sudah dibayar</p>'))];
            });
    }

    public function payAction(): Action
    {
        return Action::make('pay')->label('Bayar')->button()->size('sm')->color('success')->modalSubmitActionLabel('Bayar komisi')
            ->modalHeading(fn (array $arguments) => 'Bayar komisi '.Employee::find($arguments['employee'])?->name)
            ->modalDescription(function (array $arguments) {
                $row = collect($this->rows())->first(fn ($r) => $r['employee']->id === $arguments['employee']);

                return 'Komisi belum dibayar: '.Erp::rp($row['unpaid'] ?? 0).'.';
            })
            ->schema([
                Radio::make('account')->label('Dibayar dari')->options(['kas' => 'Kas (tunai)', 'bank' => 'Bank / transfer'])->default('kas')->inline(),
                Textarea::make('notes')->label('Catatan')->rows(2)->maxLength(300),
            ])
            ->action(function (array $arguments, array $data, Action $action) {
                $c = $this->current();
                try {
                    $r = Commission::pay($arguments['employee'], $c['from'], $c['to'], $data['account'] ?? 'kas', $data['notes'] ?? null);
                    Notification::make()->success()->title('Komisi dibayar '.Erp::rp($r['amount']))->send();
                } catch (RuntimeException $e) {
                    $this->fail($e, $action);
                }
            });
    }

    public function payouts()
    {
        $c = $this->current();

        return DB::table('commission_payouts as p')->join('employees as e', 'e.id', '=', 'p.employee_id')
            ->whereDate('p.period_from', '<=', $c['to']->toDateString())->whereDate('p.period_to', '>=', $c['from']->toDateString())
            ->orderByDesc('p.id')->get(['p.*', 'e.name']);
    }

    public function cancelPayoutAction(): Action
    {
        return Action::make('cancelPayout')->label('Batalkan')->link()->color('danger')->requiresConfirmation()
            ->modalHeading('Batalkan pembayaran komisi?')->modalDescription('Komisinya kembali berstatus belum dibayar.')
            ->action(function (array $arguments) {
                try {
                    Commission::cancelPayout($arguments['payout']);
                } catch (RuntimeException $e) {
                    return $this->fail($e);
                }
                Notification::make()->success()->title('Pembayaran dibatalkan')->send();
            });
    }
}
