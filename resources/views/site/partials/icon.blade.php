@php
$paths = [
    'truck' => '<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7z"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
    'heart' => '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>',
    'home' => '<path d="M3 11l9-7 9 7M5 10v10h14V10"/>',
    'sparkle' => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/>',
    'leaf' => '<path d="M5 19c0-8 6-14 15-14 0 9-6 15-14 15M5 19l7-7"/>',
    'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
    'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'star' => '<path d="M12 3l2.7 5.6 6.1.8-4.5 4.2 1.1 6L12 16.8 6.6 19.6l1.1-6L3.2 9.4l6.1-.8z"/>',
    'stone' => '<ellipse cx="12" cy="17" rx="8" ry="3"/><ellipse cx="12" cy="11.5" rx="6" ry="2.5"/><ellipse cx="12" cy="7" rx="4" ry="2"/>',
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/>',
    'pin' => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
    'phone' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
    'flag' => '<path d="M5 21V4M5 4h11l-2 4 2 4H5"/>',
    'car' => '<path d="M5 16V11l2-5h10l2 5v5M3 16h18v3H3zM7 19v1M17 19v1"/><circle cx="7.5" cy="13.5" r="1"/><circle cx="16.5" cy="13.5" r="1"/>',
    'wallet' => '<rect x="3" y="6" width="18" height="13" rx="2.5"/><path d="M3 10h18"/><path d="M16 14.5h2"/><path d="M6 6l9-3 1.5 3"/>',
    'calendar' => '<rect x="3.5" y="5" width="17" height="15" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4"/><path d="M9.5 14.5l2 2 3.5-3.5"/>',
    'motor' => '<circle cx="5.5" cy="17" r="2.5"/><circle cx="18.5" cy="17" r="2.5"/><path d="M8 17h7.5l1.5-5.5"/><path d="M14 5.5h2.2l2.3 9"/><path d="M3 14.5c.8-2 2.6-3 5-3h5l1 5.5"/>',
    'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
    'arrow-up' => '<path d="M12 19V5M5.5 11.5L12 5l6.5 6.5"/>',
    'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
    'chevron' => '<path d="M9 6l6 6-6 6"/>',
    'nav' => '<path d="M3 11l18-8-8 18-2-8z"/>',
    'menu' => '<path d="M4 8h16M4 16h16"/>',
    'close' => '<path d="M6 6l12 12M18 6L6 18"/>',
    'plus' => '<path d="M12 5v14M5 12h14"/>',
    'play' => '<path d="M8 5v14l11-7z"/>',
    'pause' => '<path d="M8 5v14M16 5v14"/>',
    'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="0.6" fill="currentColor"/>',
];
$size = $size ?? 20;
@endphp
<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $stroke ?? 1.8 }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="ic">{!! $paths[$name] ?? $paths['sparkle'] !!}</svg>
