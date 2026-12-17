<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\WaInbox;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Materials\MaterialResource;
use App\Models\Booking;
use App\Models\Material;
use App\Models\Transaction;
use App\Models\WaConversation;
use App\Support\Access;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;

/** Ringkasan hari ini (gaya bento): booking, omzet, chat perlu CS, bahan menipis, dan booking berikutnya. */
class TodayOverview extends Widget
{
    protected static ?int $sort = -1;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.today-overview';

    public static function canView(): bool
    {
        return Access::allows(BookingResource::class);
    }

    protected function getViewData(): array
    {
        $now = now();
        $today = $now->toDateString();
        $full = Access::full();

        $bookings = Booking::query()->whereDate('date', $today)->whereIn('status', Booking::ACTIVE)->with('items')->get();

        $week = collect(range(6, 0))->map(function ($d) use ($now) {
            $day = $now->copy()->subDays($d);

            return [
                'label' => $day->locale('id')->isoFormat('dd'),
                'n' => Booking::query()->whereDate('date', $day->toDateString())->where('status', '!=', 'batal')->count(),
                'today' => $d === 0,
            ];
        });
        $max = max(1, $week->max('n'));

        $next = $bookings
            ->map(fn ($b) => ['b' => $b, 'start' => $b->items->min('start_at')])
            ->filter(fn ($r) => ! $r['start'] || Carbon::parse($r['start'])->gte($now->copy()->subMinutes(30)))
            ->sortBy(fn ($r) => $r['start'] ? Carbon::parse($r['start'])->format('H:i') : '99')
            ->take(3)->pluck('b');

        $h = (int) $now->format('G');
        $greet = $h < 11 ? 'Selamat pagi' : ($h < 15 ? 'Selamat siang' : ($h < 18 ? 'Selamat sore' : 'Selamat malam'));

        return [
            'greet' => $greet,
            'name' => str(auth()->user()?->name)->before(' ')->value(),
            'dateLabel' => $now->locale('id')->isoFormat('dddd, D MMMM Y'),
            'count' => $bookings->count(),
            'home' => $bookings->where('location', 'home')->count(),
            'week' => $week,
            'max' => $max,
            'next' => $next,
            'bookingUrl' => BookingResource::getUrl(),
            'full' => $full,
            'omzet' => $full ? (int) Transaction::query()->whereDate('trx_date', $today)->where('status', 'lunas')->sum('total') : null,
            'chat' => Access::allows(WaInbox::class) ? WaConversation::query()->where('needs_human', true)->count() : null,
            'inboxUrl' => Access::allows(WaInbox::class) ? WaInbox::getUrl() : null,
            'lowUrl' => $full ? MaterialResource::getUrl() : null,
            'low' => $full ? Material::query()->where('active', true)->get()->filter(fn ($m) => $m->min_stock > 0 && $m->stock() <= $m->min_stock)->count() : null,
        ];
    }
}
