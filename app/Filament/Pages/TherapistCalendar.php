<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Bookings\BookingResource;
use App\Models\BookingItem;
use App\Models\Employee;
use App\Models\ScheduleOverride;
use App\Services\Erp\Schedule;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/** Kalender harian: kolom per terapis, blok per booking. */
class TherapistCalendar extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedViewColumns;

    protected static ?string $navigationLabel = 'Jadwal terapis';

    protected static ?string $title = 'Jadwal terapis';

    protected static string|\UnitEnum|null $navigationGroup = Erp::G_DAY;

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'erp/jadwal';

    protected string $view = 'filament.pages.therapist-calendar';

    #[Url]
    public ?string $tgl = null;

    public function day(): Carbon
    {
        try {
            return $this->tgl ? Carbon::parse($this->tgl)->startOfDay() : today();
        } catch (\Throwable) {
            return today();
        }
    }

    public function go(int $days): void
    {
        $this->tgl = $this->day()->addDays($days)->toDateString();
    }

    public function today(): void
    {
        $this->tgl = null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('add')->label('Tambah booking')->icon(Heroicon::OutlinedPlus)
                ->modalHeading('Booking baru')->modalWidth('4xl')->modalSubmitActionLabel('Simpan booking')
                ->schema(BookingResource::formSchema())
                ->fillForm(fn () => ['date' => $this->day()->toDateString(), 'location' => 'store', 'items' => [['time' => null]]])
                ->action(fn (array $data, Action $action) => BookingResource::persist(null, $data, $action)),
        ];
    }

    protected function getViewData(): array
    {
        $day = $this->day();
        $open = Schedule::open();
        $close = Schedule::close();
        $toMin = fn (string $t) => (int) substr($t, 0, 2) * 60 + (int) substr($t, 3, 2);
        $from = $toMin($open);
        $to = max($from + 60, $toMin($close));

        $items = BookingItem::with('booking')->whereDate('start_at', $day)
            ->whereHas('booking', fn ($q) => $q->whereNotIn('status', ['batal', 'tidak_datang']))->get();

        $cols = Employee::therapists()->get()->map(function (Employee $e) use ($items, $day, $toMin, $from) {
            $sc = Schedule::for($e->id, $day->toDateString());

            return [
                'name' => $e->name, 'color' => $e->color ?: '#8A9A5B', 'division' => Erp::DIVISIONS[$e->division] ?? '',
                'off' => $sc['off'] ? (ScheduleOverride::TYPES[$sc['reason']] ?? 'Libur') : null,
                'work' => $sc['off'] ? null : [$toMin($sc['start']) - $from, $toMin($sc['end']) - $from],
                'blocks' => $items->where('therapist_id', $e->id)->map(fn ($i) => [
                    'top' => $toMin($i->start_at->format('H:i')) - $from, 'h' => max(20, $i->start_at->diffInMinutes($i->end_at)),
                    'time' => $i->start_at->format('H:i').'–'.$i->end_at->format('H:i'), 'name' => $i->booking->customer_name,
                    'svc' => $i->service_name, 'status' => $i->booking->status, 'home' => $i->booking->location === 'home',
                ])->values(),
                // jeda perjalanan home care (berangkat & pulang) — terapis tidak bisa dibooking
                'trips' => $items->where('therapist_id', $e->id)->filter(fn ($i) => $i->booking->location === 'home')->groupBy('booking_id')
                    ->flatMap(function ($g) use ($toMin, $from) {
                        $t = $g->first()->booking->travelMin();
                        $s = $toMin($g->min('start_at')->format('H:i')) - $from;
                        $e = $toMin($g->max('end_at')->format('H:i')) - $from;

                        return $t > 0 ? [['top' => $s - $t, 'h' => $t, 'label' => 'Berangkat'], ['top' => $e, 'h' => $t, 'label' => 'Pulang']] : [];
                    })->values(),
            ];
        });
        $unassigned = $items->whereNull('therapist_id')->map(fn ($i) => $i->start_at->format('H:i').' '.$i->booking->customer_name.' · '.$i->service_name)->values();

        return ['day' => $day, 'cols' => $cols, 'from' => $from, 'span' => $to - $from, 'unassigned' => $unassigned, 'isToday' => $day->isToday()];
    }
}
