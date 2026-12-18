<?php

namespace App\Filament\Pages;

use App\Models\Employee;
use App\Models\ScheduleOverride;
use App\Models\Setting;
use App\Models\WorkSchedule;
use App\Services\Erp\Schedule;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

/**
 * Jadwal bulanan: karyawan × tanggal dalam satu layar. Isi awal = jadwal mingguan;
 * tanggal yang diubah disimpan sebagai jadwal khusus (schedule_overrides).
 */
class ScheduleMonth extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static ?string $navigationLabel = 'Buat jadwal kerja';

    protected static ?string $title = 'Buat jadwal kerja';

    protected static string|\UnitEnum|null $navigationGroup = Erp::G_STAFF;

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'erp/jadwal-bulanan';

    protected string $view = 'filament.pages.schedule-month';

    public const OFF = ['libur' => 'Off', 'cuti' => 'Cuti', 'izin' => 'Izin', 'sakit' => 'Sakit'];

    public const DAYS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    #[Url]
    public ?string $bulan = null;

    /** Naik tiap simpan agar isian di layar dimuat ulang dari database. */
    public int $version = 0;

    public function month(): Carbon
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $this->bulan)
            ? Carbon::createFromFormat('!Y-m', $this->bulan) : today()->startOfMonth();
    }

    public function go(int $step): void
    {
        $this->bulan = $this->month()->addMonthsNoOverflow($step)->format('Y-m');
        $this->version++;
    }

    public function pick(int $ahead): void
    {
        $this->bulan = today()->startOfMonth()->addMonthsNoOverflow($ahead)->format('Y-m');
        $this->version++;
    }

    public function monthLabel(): string
    {
        return $this->month()->translatedFormat('F Y');
    }

    /** @return Carbon[] */
    public function dates(): array
    {
        $m = $this->month();

        return array_map(fn ($d) => $m->copy()->day($d), range(1, $m->daysInMonth));
    }

    public function employees()
    {
        return Employee::where('active', true)->orderByRaw("CASE division WHEN 'salon' THEN 0 WHEN 'spa' THEN 1 ELSE 2 END")->orderBy('sort')->orderBy('name')->get();
    }

    /** Nilai sel: 'libur' | 'cuti' | 'izin' | 'sakit' | 'HH:MM-HH:MM'. */
    public static function label(string $v): string
    {
        if (isset(self::OFF[$v])) {
            return self::OFF[$v];
        }
        foreach (Schedule::shifts() as $s) {
            if ($v === $s['start'].'-'.$s['end']) {
                return $s['name'];
            }
        }

        return str_replace(':00', '', str_replace('-', '–', $v)); // jam lain, mis. "10–18"
    }

    /** Pilihan shift standar: ['09:00-17:00' => 'Pagi 09:00–17:00', …]. */
    public function shiftOptions(): array
    {
        return collect(Schedule::shifts())->mapWithKeys(fn ($s) => [$s['start'].'-'.$s['end'] => $s['name']])->all();
    }

    /** Baris kalender per karyawan: isi saat ini, pola mingguan, ringkasan. */
    public function rows(): array
    {
        $dates = $this->dates();
        $from = $dates[0]->toDateString();
        $to = end($dates)->toDateString();
        $emps = $this->employees();
        $weekly = WorkSchedule::whereIn('employee_id', $emps->pluck('id'))->get()->groupBy('employee_id');
        $over = ScheduleOverride::whereIn('employee_id', $emps->pluck('id'))->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)
            ->orderBy('id')->get()->groupBy('employee_id');
        $std = implode('-', Schedule::standard());
        $shifts = $this->shiftOptions();

        return $emps->map(function (Employee $e) use ($dates, $weekly, $over, $std, $shifts) {
            $w = ($weekly[$e->id] ?? collect())->keyBy('weekday');
            $o = ($over[$e->id] ?? collect())->keyBy(fn ($x) => $x->date->toDateString()); // yang terakhir dicatat menang
            $cells = $base = [];
            $sum = ['kerja' => 0, 'libur' => 0, 'lain' => 0];
            foreach ($dates as $d) {
                $k = $d->toDateString();
                $day = $w[$d->dayOfWeek] ?? null;
                $base[$k] = $w->isEmpty() ? $std : (! $day || $day->is_off ? 'libur' : $day->start_time.'-'.$day->end_time);
                $x = $o[$k] ?? null;
                $cells[$k] = $x ? ($x->type === 'masuk' ? $x->start_time.'-'.$x->end_time : $x->type) : $base[$k];
                $sum[match ($cells[$k]) {
                    'libur' => 'libur', 'cuti', 'izin', 'sakit' => 'lain', default => 'kerja'
                }]++;
            }
            $extra = collect($cells)->merge($base)->unique()->reject(fn ($v) => isset(self::OFF[$v]) || array_key_exists($v, $shifts))
                ->mapWithKeys(fn ($v) => [$v => self::label($v)])->all();

            return ['e' => $e, 'cells' => $cells, 'base' => $base, 'sum' => $sum, 'options' => array_slice($shifts, 0, 1, true) + ['libur' => 'Off', 'cuti' => 'Cuti'] + $shifts + $extra + self::OFF];
        })->all();
    }

    /**
     * Simpan tanggal yang diubah. $changes = [employee_id => ['Y-m-d' => nilai sel]].
     * Sama dengan pola mingguan = jadwal khusus dihapus; beda = dicatat sebagai jadwal khusus.
     */
    public function save(array $changes): void
    {
        $month = $this->month()->format('Y-m');
        $ids = $this->employees()->pluck('id')->all();
        $rows = collect($this->rows())->keyBy(fn ($r) => $r['e']->id);
        $n = 0;
        DB::transaction(function () use ($changes, $month, $ids, $rows, &$n) {
            foreach ($changes as $empId => $cells) {
                if (! in_array((int) $empId, $ids, true) || ! is_array($cells)) {
                    continue;
                }
                foreach ($cells as $date => $v) {
                    $v = (string) $v;
                    $ok = isset(self::OFF[$v]) || (preg_match('/^(\d\d:\d\d)-(\d\d:\d\d)$/', $v, $t) && $t[1] < $t[2]);
                    if (! $ok || ! preg_match('/^\d{4}-\d\d-\d\d$/', (string) $date) || substr($date, 0, 7) !== $month) {
                        continue;
                    }
                    ScheduleOverride::where('employee_id', $empId)->whereDate('date', $date)->get()->each->delete();
                    if ($v !== ($rows[(int) $empId]['base'][$date] ?? null)) {
                        ScheduleOverride::create(isset(self::OFF[$v])
                            ? ['employee_id' => $empId, 'date' => $date, 'type' => $v, 'notes' => 'Jadwal bulanan']
                            : ['employee_id' => $empId, 'date' => $date, 'type' => 'masuk', 'start_time' => substr($v, 0, 5), 'end_time' => substr($v, 6, 5), 'notes' => 'Jadwal bulanan']);
                    }
                    $n++;
                }
            }
        });
        $this->version++;
        Notification::make()->success()->title('Jadwal '.$this->monthLabel().' disimpan'.($n ? " ($n tanggal diubah)" : ''))
            ->body('Absensi, terlambat, dan booking terapis langsung mengikuti jadwal ini.')->send();
    }

    /** Kembalikan bulan ini ke pola mingguan. Cuti / izin / sakit tetap. */
    public function resetAction(): Action
    {
        return Action::make('reset')->label('Kembalikan ke pola mingguan')->icon(Heroicon::OutlinedArrowUturnLeft)->color('danger')->link()
            ->requiresConfirmation()
            ->modalHeading(fn () => 'Kembalikan '.$this->monthLabel().' ke pola mingguan?')
            ->modalDescription('Tukar shift & libur tambahan bulan ini dihapus. Cuti, izin, dan sakit tetap tersimpan.')
            ->modalSubmitActionLabel('Ya, kembalikan')
            ->action(function () {
                $m = $this->month();
                $n = 0;
                ScheduleOverride::whereIn('employee_id', $this->employees()->pluck('id'))->whereIn('type', ['masuk', 'libur'])
                    ->whereDate('date', '>=', $m->toDateString())->whereDate('date', '<=', $m->copy()->endOfMonth()->toDateString())
                    ->get()->each(function ($o) use (&$n) {
                        $o->delete();
                        $n++;
                    });
                $this->version++;
                Notification::make()->success()->title($this->monthLabel().' kembali ke pola mingguan ('.$n.' tanggal)')->send();
            });
    }

    /** Daftar shift (nama + jam) yang muncul di pilihan kalender. */
    public function shiftsAction(): Action
    {
        return Action::make('shifts')->label('Atur shift')->icon(Heroicon::OutlinedClock)->color('gray')
            ->modalHeading('Daftar shift')->modalDescription('Shift ini muncul sebagai pilihan di setiap tanggal. Shift paling atas = jam kerja standar karyawan yang belum punya jadwal mingguan. Tambah shift lain (mis. Pagi / Siang) bila ada pergantian.')
            ->modalSubmitActionLabel('Simpan shift')
            ->fillForm(fn () => ['shifts' => Schedule::shifts()])
            ->schema([
                Repeater::make('shifts')->label('Shift')->addActionLabel('Tambah shift')->minItems(1)->maxItems(8)->reorderable(false)
                    ->schema([Grid::make(3)->schema([
                        TextInput::make('name')->label('Nama')->required()->maxLength(12)->placeholder('Pagi'),
                        TextInput::make('start')->label('Masuk')->type('time')->required(),
                        TextInput::make('end')->label('Pulang')->type('time')->required(),
                    ])]),
            ])
            ->action(function (array $data, Action $action) {
                $list = [];
                foreach ($data['shifts'] ?? [] as $s) {
                    $s = ['name' => trim((string) $s['name']), 'start' => substr((string) $s['start'], 0, 5), 'end' => substr((string) $s['end'], 0, 5)];
                    if ($s['end'] <= $s['start']) {
                        Notification::make()->danger()->title('Jam pulang shift '.$s['name'].' harus setelah jam masuk.')->send();
                        $action->halt();
                    }
                    $list[] = $s;
                }
                Setting::putMany(['erp_shifts' => $list]);
                $this->version++;
                Notification::make()->success()->title('Daftar shift disimpan')->send();
            });
    }
}
