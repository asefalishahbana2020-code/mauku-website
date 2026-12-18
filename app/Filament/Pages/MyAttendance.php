<?php

namespace App\Filament\Pages;

use App\Models\BookingItem;
use App\Models\Employee;
use App\Models\PayrollSlip;
use App\Models\Setting;
use App\Services\Erp\Attendance;
use App\Services\Erp\Commission;
use App\Services\Erp\Kpi;
use App\Services\Erp\Payroll;
use App\Services\Erp\Schedule;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Carbon\Carbon;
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

    protected static string|\UnitEnum|null $navigationGroup = Erp::G_DAY;

    protected static ?int $navigationSort = 1;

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

    /** Slip gaji milik sendiri yang sudah dibayar (6 terakhir). */
    public function slips()
    {
        return PayrollSlip::with('run')->where('employee_id', $this->employee()->id)
            ->whereHas('run', fn ($q) => $q->where('status', 'dibayar'))->latest('id')->limit(6)->get();
    }

    /** KPI sendiri bulan ini + rata-rata divisi (tanpa nama rekan) + 6 bulan terakhir. */
    public function myKpi(): ?array
    {
        $e = $this->employee();
        if (! $e->is_therapist) {
            return null;
        }
        $month = function (Carbon $m) use ($e) {
            $rows = collect(Kpi::report($m->copy()->startOfMonth()->toDateString(), min($m->copy()->endOfMonth(), today())->toDateString()));

            return [$rows->first(fn ($r) => $r['e']->id === $e->id), $rows->filter(fn ($r) => $r['e']->division === $e->division && $r['avg'] !== null)];
        };
        [$me, $div] = $month(today());
        $trend = collect(range(5, 0))->map(function ($i) use ($month) {
            $m = today()->startOfMonth()->subMonthsNoOverflow($i);

            return ['label' => $m->translatedFormat('M'), 'avg' => $month($m)[0]['avg'] ?? null];
        })->all();

        return ['me' => $me, 'div_avg' => $div->isNotEmpty() ? round($div->avg('avg'), 2) : null, 'trend' => $trend];
    }

    public function loanLeft(): int
    {
        return (int) Payroll::activeLoans($this->employee()->id)->sum('left');
    }

    /** Lokasi perlu dikirim HP saat absen (absen hanya di salon). */
    public function needsPlace(): bool
    {
        return (bool) Setting::get('erp_att_geo') && ! $this->employee()?->att_anywhere;
    }

    /** Dipanggil tombol absen (lokasi dari HP bila diminta). */
    public function clockAt(string $action, $lat = null, $lng = null, $accuracy = null): void
    {
        $action = $action === 'out' ? 'out' : 'in';
        $e = $this->employee();
        if (! $e) {
            Notification::make()->danger()->title('Akun Anda belum dihubungkan ke data karyawan. Hubungi admin.')->send();

            return;
        }
        $num = fn ($v) => is_numeric($v) ? (float) $v : null;
        try {
            $dist = Attendance::place($e, $num($lat), $num($lng), $num($accuracy));
            $a = Attendance::clock($e, $action, $dist);
        } catch (RuntimeException $x) {
            Notification::make()->danger()->title($x->getMessage())->persistent()->send();

            return;
        }
        $t = $action === 'in' ? $a->check_in : $a->check_out;
        Notification::make()->success()->title(($action === 'in' ? 'Absen masuk' : 'Absen pulang').' tercatat jam '.$t->format('H:i'))->send();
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
