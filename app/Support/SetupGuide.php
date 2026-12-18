<?php

namespace App\Support;

use Filament\Schemas\Components\Text;
use Illuminate\Support\HtmlString;

/**
 * Panduan setup dengan tombol link langsung ke halaman yang dituju,
 * supaya orang baru tidak perlu mencari menu sendiri.
 *
 * Langkah: ['teks (boleh HTML)', 'Label tombol' => 'https://…'] atau 'teks saja'.
 */
class SetupGuide
{
    public static function button(string $label, string $url): string
    {
        return '<a class="mk-go" href="'.e($url).'" target="_blank" rel="noopener">'.e($label).' ↗</a>';
    }

    /** Teks bantuan pendek + tombol (untuk helperText / description). */
    public static function help(string $text, array $links = []): HtmlString
    {
        $btn = collect($links)->map(fn ($url, $label) => self::button($label, $url))->implode(' ');

        return new HtmlString('<span>'.$text.'</span>'.($btn ? '<span class="mk-go-row">'.$btn.'</span>' : ''));
    }

    /** Langkah bernomor, tiap langkah bisa punya tombol link. */
    public static function steps(array $steps, ?string $title = null): Text
    {
        $li = collect($steps)->map(function ($s) {
            $s = (array) $s;
            $text = array_shift($s);

            return '<li><span>'.$text.'</span>'.($s ? '<span class="mk-go-row">'.collect($s)->map(fn ($u, $l) => self::button($l, $u))->implode(' ').'</span>' : '').'</li>';
        })->implode('');

        return Text::make(new HtmlString('<div class="mk-guide">'.($title ? '<b>'.e($title).'</b>' : '').'<ol>'.$li.'</ol></div>'));
    }
}
