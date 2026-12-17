{{-- Sub-sub menu Pengaturan: tab di atas halaman (lihat App\Support\SettingsMenu) --}}
@php($tabs = \App\Support\SettingsMenu::tabs($group))
@if (count($tabs) > 1)
<nav class="fi-tabs mk-set-tabs" aria-label="{{ \App\Support\SettingsMenu::groups()[$group]['label'] }}">
    @foreach ($tabs as [$label, $url, $icon, $class])
        @php($on = $class === $active)
        <a href="{{ $url }}" class="fi-tabs-item {{ $on ? 'fi-active' : '' }}" @if ($on) aria-current="page" @endif>
            <x-filament::icon :icon="$icon" class="fi-tabs-item-icon" />
            <span class="fi-tabs-item-label">{{ $label }}</span>
        </a>
    @endforeach
</nav>
@endif
