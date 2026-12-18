<?php

namespace App\Filament\Pages;

use App\Models\Employee;
use App\Models\EmployeeLoan;
use App\Models\PayrollRun;
use App\Models\PayrollSlip;
use App\Services\Erp\Commission;
use App\Services\Erp\Export;
use App\Services\Erp\Payroll;
use App\Support\Access;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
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
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Url;
use RuntimeException;

/** Penggajian per periode + kasbon karyawan. */
class PayrollPage extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWallet;

    protected static ?string $navigationLabel = 'Penggajian';

    protected static ?string $title = 'Penggajian & kasbon';

    protected static string|\UnitEnum|null $navigationGroup = Erp::G_STAFF;

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'erp/penggajian';

    protected string $view = 'filament.pages.payroll';

    #[Url]
    public ?int $run = null;

    public function runs()
    {
        return PayrollRun::withSum('slips', 'net')->orderByDesc('period_from')->limit(36)->get();
    }

    public function current(): ?PayrollRun
    {
        return ($this->run ? PayrollRun::find($this->run) : null) ?? PayrollRun::orderByDesc('period_from')->first();
    }

    public function slips()
    {
        return $this->current()?->slips()->orderBy('division')->orderBy('employee_name')->get() ?? collect();
    }

    public function loans()
    {
        return EmployeeLoan::with('employee')->orderByDesc('date')->limit(100)->get()
            ->each(fn ($l) => $l->left = $l->remaining())->filter(fn ($l) => $l->left > 0 || $l->date->gte(today()->subMonths(3)));
    }

    private function fail(RuntimeException $e, ?Action $action = null): void
    {
        Notification::make()->danger()->title($e->getMessage())->send();
        $action?->halt();
    }

    public function openAction(): Action
    {
        [$f, $t] = Commission::naturalPeriod(today()->subMonthNoOverflow());

        return Action::make('open')->label('Buat draf gaji')->icon(Heroicon::OutlinedPlus)
            ->modalHeading('Buat / buka draf gaji')->modalDescription('Gaji, uang makan, potongan tidak hadir, komisi belum dibayar, dan cicilan kasbon dihitung otomatis dari data periode ini.')
            ->modalSubmitActionLabel('Hitung gaji')
            ->fillForm(['from' => $f->toDateString(), 'to' => $t->toDateString()])
            ->schema([
                DatePicker::make('from')->label('Dari tanggal')->required()->native(false)->displayFormat('d M Y'),
                DatePicker::make('to')->label('Sampai tanggal')->required()->native(false)->displayFormat('d M Y'),
            ])
            ->action(function (array $data, Action $action) {
                try {
                    $run = Payroll::open($data['from'], $data['to']);
                } catch (RuntimeException $e) {
                    return $this->fail($e, $action);
                }
                $this->run = $run->id;
                Notification::make()->success()->title('Draf gaji '.$run->label().' siap')->send();
            });
    }

    public function refreshAction(): Action
    {
        return Action::make('refresh')->label('Hitung ulang')->icon(Heroicon::OutlinedArrowPath)->color('gray')
            ->action(function () {
                try {
                    Payroll::refresh($this->current());
                } catch (RuntimeException $e) {
                    return $this->fail($e);
                }
                Notification::make()->success()->title('Angka diperbarui')->send();
            });
    }

    public function payAction(): Action
    {
        return Action::make('pay')->label('Bayar gaji')->icon(Heroicon::OutlinedBanknotes)
            ->modalHeading(fn () => 'Bayar gaji '.$this->current()?->label())
            ->modalDescription(fn () => 'Total dibayar '.Erp::rp($this->slips()->sum('net')).'. Komisi di slip ikut tercatat lunas, cicilan kasbon dipotong.')
            ->modalSubmitActionLabel('Bayar gaji')
            ->schema([
                Radio::make('account')->label('Dibayar dari')->options(['kas' => 'Kas (tunai)', 'bank' => 'Bank / transfer'])->default('kas')->inline()->required(),
                TextInput::make('notes')->label('Catatan')->maxLength(300),
            ])
            ->action(function (array $data, Action $action) {
                try {
                    Payroll::pay($this->current(), $data['account'], $data['notes'] ?: null);
                } catch (RuntimeException $e) {
                    return $this->fail($e, $action);
                }
                Notification::make()->success()->title('Gaji dibayar')->send();
            });
    }

    public function unpayAction(): Action
    {
        return Action::make('unpay')->label('Batalkan pembayaran')->color('danger')->link()->visible(fn () => Access::owner())
            ->requiresConfirmation()->modalHeading('Batalkan pembayaran gaji?')
            ->modalDescription('Komisi kembali berstatus belum dibayar dan cicilan kasbon dibatalkan. Gaji kembali menjadi draf.')
            ->modalSubmitActionLabel('Batalkan pembayaran')
            ->action(function () {
                try {
                    Payroll::unpay($this->current());
                } catch (RuntimeException $e) {
                    return $this->fail($e);
                }
                Notification::make()->success()->title('Pembayaran gaji dibatalkan')->send();
            });
    }

    public function deleteRunAction(): Action
    {
        return Action::make('deleteRun')->label('Hapus draf')->color('danger')->link()->requiresConfirmation()
            ->modalHeading('Hapus draf gaji ini?')->modalSubmitActionLabel('Hapus')
            ->action(function () {
                try {
                    Payroll::delete($this->current());
                } catch (RuntimeException $e) {
                    return $this->fail($e);
                }
                $this->run = null;
                Notification::make()->success()->title('Draf dihapus')->send();
            });
    }

    public function editSlipAction(): Action
    {
        return Action::make('editSlip')->label('Ubah')->link()
            ->modalHeading(fn (array $arguments) => 'Ubah slip · '.PayrollSlip::find($arguments['slip'])?->employee_name)
            ->modalSubmitActionLabel('Simpan')
            ->fillForm(fn (array $arguments) => PayrollSlip::find($arguments['slip'])?->only(['bonus', 'bonus_note', 'other_deduction', 'other_note', 'loan_auto', 'loan_deduction']) ?? [])
            ->schema([
                TextInput::make('bonus')->label('Bonus (Rp)')->numeric()->minValue(0),
                TextInput::make('bonus_note')->label('Keterangan bonus')->maxLength(120),
                TextInput::make('other_deduction')->label('Potongan lain (Rp)')->numeric()->minValue(0),
                TextInput::make('other_note')->label('Keterangan potongan')->maxLength(120),
                Toggle::make('loan_auto')->label('Cicilan kasbon otomatis (sesuai cicilan per gajian)')->live(),
                TextInput::make('loan_deduction')->label('Cicilan kasbon kali ini (Rp)')->numeric()->minValue(0)->hidden(fn (Get $get) => $get('loan_auto')),
            ])
            ->action(function (array $data, array $arguments, Action $action) {
                try {
                    Payroll::editSlip(PayrollSlip::findOrFail($arguments['slip']), $data);
                } catch (RuntimeException $e) {
                    return $this->fail($e, $action);
                }
                Notification::make()->success()->title('Slip disimpan')->send();
            });
    }

    public static function slipText(PayrollSlip $s): string
    {
        $l = fn ($k, $v) => $k.': '.Erp::rp($v);
        $lines = ['Slip gaji Mauku Salon & Spa', $s->employee_name.' · '.$s->run->label(), '',
            'Hadir '.$s->days_present.' dari '.$s->work_days.' hari kerja',
            $s->salary_type === 'persen' ? 'Gaji '.rtrim(rtrim(number_format((float) $s->salary_pct, 2, ',', ''), '0'), ',').'% × omzet '.Erp::rp($s->pct_omzet).': '.Erp::rp($s->base_pay) : $l('Gaji pokok', $s->base_pay)];
        foreach ([['Tunjangan', $s->allowance], ['Uang makan', $s->meal_total], ['Komisi', $s->commission], ['Bonus'.($s->bonus_note ? ' ('.$s->bonus_note.')' : ''), $s->bonus],
            ['Potongan tidak hadir', -$s->absence_deduction], ['Cicilan kasbon', -$s->loan_deduction], ['Potongan lain'.($s->other_note ? ' ('.$s->other_note.')' : ''), -$s->other_deduction]] as [$k, $v]) {
            if ($v) {
                $lines[] = $v < 0 ? $k.': -'.Erp::rp(-$v) : $l($k, $v);
            }
        }
        $lines[] = '';
        $lines[] = $l('Diterima', $s->net);

        return implode("\n", $lines);
    }

    public function slipAction(): Action
    {
        return Action::make('slip')->label('Slip')->link()->color('gray')
            ->modalHeading('Slip gaji')->modalSubmitAction(false)->modalCancelActionLabel('Tutup')
            ->modalContent(function (array $arguments) {
                $s = PayrollSlip::with('run', 'employee')->find($arguments['slip']);
                $txt = self::slipText($s);
                $wa = Erp::wa($s->employee?->phone, $txt);

                return new HtmlString('<pre style="white-space:pre-wrap;font-family:inherit;font-size:.9rem">'.e($txt).'</pre>'
                    .($wa ? '<p style="margin-top:12px"><a href="'.e($wa).'" target="_blank" rel="noopener" style="color:#535E33;font-weight:600">Kirim lewat WhatsApp →</a></p>' : '<p class="km-muted">No. HP karyawan belum diisi.</p>'));
            });
    }

    public function loanAction(): Action
    {
        return Action::make('loan')->label('Kasbon baru')->icon(Heroicon::OutlinedHandRaised)->color('gray')
            ->modalHeading('Catat kasbon karyawan')->modalDescription('Kasbon dicicil otomatis lewat potong gaji.')->modalSubmitActionLabel('Simpan kasbon')
            ->schema([
                Select::make('employee_id')->label('Karyawan')->required()->native(false)->searchable()
                    ->options(fn () => Employee::where('active', true)->orderBy('name')->pluck('name', 'id')),
                DatePicker::make('date')->label('Tanggal')->required()->native(false)->default(today())->maxDate(today())->displayFormat('d M Y'),
                TextInput::make('amount')->label('Jumlah kasbon (Rp)')->numeric()->required()->minValue(1000),
                TextInput::make('installment')->label('Cicilan per gajian (Rp)')->numeric()->required()->minValue(1),
                Radio::make('account')->label('Diambil dari')->options(['kas' => 'Kas (tunai)', 'bank' => 'Bank / transfer'])->default('kas')->inline()->required(),
                TextInput::make('notes')->label('Catatan')->maxLength(200),
            ])
            ->action(function (array $data, Action $action) {
                try {
                    Payroll::addLoan((int) $data['employee_id'], (int) $data['amount'], (int) $data['installment'], $data['date'], $data['account'], $data['notes'] ?: null);
                } catch (RuntimeException $e) {
                    return $this->fail($e, $action);
                }
                Notification::make()->success()->title('Kasbon dicatat')->send();
            });
    }

    public function deleteLoanAction(): Action
    {
        return Action::make('deleteLoan')->label('Hapus')->link()->color('danger')->requiresConfirmation()
            ->modalHeading('Hapus kasbon ini?')->modalSubmitActionLabel('Hapus')
            ->action(function (array $arguments) {
                try {
                    Payroll::deleteLoan(EmployeeLoan::findOrFail($arguments['loan']));
                } catch (RuntimeException $e) {
                    return $this->fail($e);
                }
                Notification::make()->success()->title('Kasbon dihapus')->send();
            });
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label('Ekspor Excel')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->visible(fn () => $this->current() !== null)
                ->action(fn () => Export::payroll($this->current())),
            $this->openAction(), $this->loanAction(),
        ];
    }
}
