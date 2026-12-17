@php
    $tabs = collect([
        ['Dasbor', \Filament\Pages\Dashboard::getUrl(), 'heroicon-o-home', true, null],
        ['Booking', \App\Filament\Resources\Bookings\BookingResource::getUrl(), 'heroicon-o-calendar-days', \App\Support\Access::allows(\App\Filament\Resources\Bookings\BookingResource::class), null],
        ['Kasir', \App\Filament\Pages\Cashier::getUrl(), 'heroicon-o-banknotes', \App\Support\Access::allows(\App\Filament\Pages\Cashier::class), null],
        ['Inbox', \App\Filament\Pages\WaInbox::getUrl(), 'heroicon-o-chat-bubble-left-right', \App\Support\Access::allows(\App\Filament\Pages\WaInbox::class), 'inbox'],
    ])->filter(fn ($t) => $t[3]);
    $path = '/'.trim(request()->path(), '/');
    $badge = $tabs->contains(fn ($t) => $t[4] === 'inbox') ? \App\Models\WaConversation::query()->where('needs_human', true)->count() : 0;
@endphp
@if ($tabs->count() > 1)
<nav class="mk-tabs" aria-label="Menu cepat">
    @foreach ($tabs as [$label, $url, $icon, $ok, $key])
        @php($p = parse_url($url, PHP_URL_PATH))
        @php($on = $label === 'Dasbor' ? rtrim($path, '/') === rtrim($p, '/') : str_starts_with($path, $p))
        <a href="{{ $url }}" class="mk-tab {{ $on ? 'on' : '' }}" @if ($on) aria-current="page" @endif>
            <span class="mk-tab-ic">
                <x-filament::icon :icon="$icon" class="h-5 w-5" />
                @if ($key === 'inbox' && $badge)<b class="mk-tab-badge" aria-label="{{ $badge }} chat perlu CS">{{ $badge > 9 ? '9+' : $badge }}</b>@endif
            </span>
            <span>{{ $label }}</span>
        </a>
    @endforeach
</nav>
@endif
