<?php

namespace App\Filament\Pages;

use App\Models\BookingItem;
use App\Models\Employee;
use App\Services\Erp\Attendance;
use App\Services\Erp\Commission;
use App\Services\Erp\Payroll;
use App\Services\Erp\Schedule;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use RuntimeException;

/** Absen dari HP sendiri + jadwal, booking hari ini, komisi & kasbon milik sendiri. */
class MyAttendance extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFingerPrint;

    protected static ?string $navigationLabel = 'Absen saya';

    protected static ?string $title = 'Absen saya';

    protected static string|\UnitEnum|null $navigationGroup = Erp::GROUP;

    protected static ?int $navigationSort = 0;

    protected static ?string $slug = 'erp/absen-saya';

    protected string $view = 'filament.pages.my-attendance';

    public function employee(): ?Employee
    {
        $id = auth()->user()?->employee_id;

        return $id ? Employee::where('active', true)->find($id) : null;
    }

    public function today(): array
    {
        return Attendance::day($this->employee()->id, today()->toDateString());
    }

    public function history(): array
    {
        $e = $this->employee();

        return collect(range(1, 14))->map(fn ($i) => Attendance::day($e->id, today()->subDays($i)->toDateString()))->all();
    }

    public function next(): array
    {
        $e = $this->employee();

        return collect(range(1, 7))->map(fn ($i) => ['date' => today()->addDays($i), 'sc' => Schedule::for($e->id, today()->addDays($i)->toDateString())])->all();
    }

    public function bookings()
    {
        return BookingItem::with('booking')->where('therapist_id', $this->employee()->id)->whereDate('start_at', today())
            ->whereHas('booking', fn ($q) => $q->whereIn('status', ['dipesan', 'datang', 'selesai']))->orderBy('start_at')->get();
    }

    public function commission(): array
    {
        [$from, $to] = Commission::naturalPeriod(today());
        $d = Commission::detail($this->employee()->id, $from, $to);

        return ['from' => $from, 'to' => $to, 'count' => $d->sum('qty'), 'amount' => (int) $d->sum('commission_amount')];
    }

    public function loanLeft(): int
    {
        return (int) Payroll::activeLoans($this->employee()->id)->sum('left');
    }

    private function clock(string $action): void
    {
        $e = $this->employee();
        if (! $e) {
            Notification::make()->danger()->title('Akun Anda belum dihubungkan ke data karyawan. Hubungi admin.')->send();

            return;
        }
        try {
            $a = Attendance::clock($e, $action);
        } catch (RuntimeException $x) {
            Notification::make()->danger()->title($x->getMessage())->send();

            return;
        }
        $t = $action === 'in' ? $a->check_in : $a->check_out;
        Notification::make()->success()->title(($action === 'in' ? 'Absen masuk' : 'Absen pulang').' tercatat jam '.$t->format('H:i'))->send();
    }

    public function clockInAction(): Action
    {
        return Action::make('clockIn')->label('Absen masuk')->icon(Heroicon::OutlinedArrowRightEndOnRectangle)->size('xl')
            ->requiresConfirmation()->modalHeading('Absen masuk sekarang?')->modalDescription(fn () => 'Jam sekarang '.now()->format('H:i').'.')
            ->modalSubmitActionLabel('Ya, absen masuk')->action(fn () => $this->clock('in'));
    }

    public function clockOutAction(): Action
    {
        return Action::make('clockOut')->label('Absen pulang')->icon(Heroicon::OutlinedArrowLeftStartOnRectangle)->size('xl')->color('gray')
            ->requiresConfirmation()->modalHeading('Absen pulang sekarang?')->modalDescription(fn () => 'Jam sekarang '.now()->format('H:i').'.')
            ->modalSubmitActionLabel('Ya, absen pulang')->action(fn () => $this->clock('out'));
    }

    public static function badge(string $status): string
    {
        return match ($status) {
            'hadir', 'hadir_libur' => 'ok',
            'terlambat', 'belum_terlambat' => 'warn',
            'alpha' => 'bad',
            default => '',
        };
    }

    public static function dateLabel(Carbon|string $d): string
    {
        return Carbon::parse($d)->translatedFormat('D, d M');
    }
}
