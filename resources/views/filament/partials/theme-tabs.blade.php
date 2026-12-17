{{-- Tab penghubung: Tema admin | Tema website (satu menu "Tema tampilan") --}}
@php($tabs = array_filter([
    'admin' => ['Tema admin', \App\Filament\Pages\ThemeSettings::getUrl(), 'heroicon-o-computer-desktop', true],
    'web' => ['Tema website', \App\Filament\Pages\WebThemeSettings::getUrl(), 'heroicon-o-globe-alt', \App\Filament\Pages\WebThemeSettings::canAccess()],
], fn ($t) => $t[3]))
@if (count($tabs) > 1)
<nav class="fi-tabs" aria-label="Pilih tema" style="margin-bottom:16px">
    @foreach ($tabs as $k => [$label, $url, $icon])
        <a href="{{ $url }}" class="fi-tabs-item {{ ($active ?? 'admin') === $k ? 'fi-active' : '' }}" @if (($active ?? 'admin') === $k) aria-current="page" @endif>
            <x-filament::icon :icon="$icon" class="fi-tabs-item-icon" />
            <span class="fi-tabs-item-label">{{ $label }}</span>
        </a>
    @endforeach
</nav>
@endif
