{{-- Tab penghubung: CS WhatsApp AI | Pesan otomatis (satu menu "WhatsApp otomatis") --}}
@php($tabs = array_filter([
    'cs' => ['CS WhatsApp AI', \App\Filament\Pages\CsSettings::getUrl(), 'heroicon-o-chat-bubble-left-ellipsis', \App\Filament\Pages\CsSettings::canAccess()],
    'pesan' => ['Pesan otomatis', \App\Filament\Pages\Settings\MessageSettings::getUrl(), 'heroicon-o-chat-bubble-bottom-center-text', \App\Filament\Pages\Settings\MessageSettings::canAccess()],
], fn ($t) => $t[3]))
@if (count($tabs) > 1)
<nav class="fi-tabs" aria-label="Bagian WhatsApp" style="margin-bottom:16px">
    @foreach ($tabs as $k => [$label, $url, $icon])
        <a href="{{ $url }}" class="fi-tabs-item {{ ($active ?? 'cs') === $k ? 'fi-active' : '' }}" @if (($active ?? 'cs') === $k) aria-current="page" @endif>
            <x-filament::icon :icon="$icon" class="fi-tabs-item-icon" />
            <span class="fi-tabs-item-label">{{ $label }}</span>
        </a>
    @endforeach
</nav>
@endif
