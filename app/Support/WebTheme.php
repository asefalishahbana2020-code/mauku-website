<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Tema tampilan website (bukan admin). "premium" = desain Level 1 Premium bawaan (warna & huruf diatur
 * di menu Tampilan). Tema lain hanya menambah 1 file CSS di public/css/themes/ (tanpa build) dan
 * pasangan hurufnya sendiri; isi, urutan bagian dan tombol WhatsApp tidak berubah.
 */
class WebTheme
{
    /** key => [nama, keterangan, font Google (css2, tanpa "family=" pertama), contoh warna] */
    public const THEMES = [
        'premium' => ['Level 1 Premium (bawaan)', 'Krem & sage, huruf Cormorant Garamond. Warna dan huruf bisa diatur di bawah.', '', ['#F6F1E7', '#535E33', '#A8823F', '#262B1C']],
        'blush' => ['Blush Arch', 'Mawar lembut & sage, foto berbingkai lengkung. Paling feminin.', 'Playfair+Display:ital,wght@0,500;0,600;1,500&family=DM+Sans:wght@400;500;600;700', ['#FBF5F1', '#E8C4C4', '#8E4A57', '#5B6A48']],
        'japandi' => ['Japandi Zen', 'Pasir, kayu oak & arang, garis tipis dan ruang lega. Tenang ala spa Jepang.', 'Shippori+Mincho:wght@500;600&family=Zen+Kaku+Gothic+New:wght@400;500;700', ['#F2EDE4', '#D8C3A5', '#7D5B3F', '#2B2A27']],
        'malam' => ['Malam Spa', 'Hijau hutan gelap & emas, cahaya lilin. Paling mewah.', 'Italiana&family=Manrope:wght@400;500;600;700', ['#0F1A14', '#16241C', '#C9A86A', '#F1EADB']],
        'bento' => ['Bento Segar', 'Sage muda & peach, info penting dalam kotak-kotak. Modern seperti aplikasi.', 'Fraunces:ital,opsz,wght@0,9..144,600;1,9..144,600&family=Plus+Jakarta+Sans:wght@400;500;600;700', ['#F4F6F0', '#E3ECDC', '#3E5B3A', '#F8DCCD']],
    ];

    public static function valid(?string $key): bool
    {
        return $key !== null && array_key_exists($key, self::THEMES);
    }

    /** Tema aktif. Admin yang sedang login boleh mengintip tema lain lewat ?tema=nama tanpa mengubah website. */
    public static function current(): string
    {
        $peek = request()->query('tema');
        if (is_string($peek) && self::valid($peek) && auth()->check()) {
            return $peek;
        }
        $t = (string) Setting::get('site_theme', 'premium');

        return self::valid($t) ? $t : 'premium';
    }

    /** Tag di <head> setelah gaya bawaan: huruf tema + CSS tema + gerak muncul saat digulir. Kosong untuk Premium. */
    public static function head(): string
    {
        $t = self::current();
        if ($t === 'premium') {
            return '';
        }
        $v = fn (string $f) => '?v='.@filemtime(public_path($f));

        return '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family='.self::THEMES[$t][2].'&display=swap">'
            .'<link rel="stylesheet" href="'.asset('css/themes/base.css').$v('css/themes/base.css').'">'
            .'<link rel="stylesheet" href="'.asset('css/themes/'.$t.'.css').$v('css/themes/'.$t.'.css').'">'
            .'<script src="'.asset('js/theme-reveal.js').$v('js/theme-reveal.js').'" defer></script>';
    }

    public static function htmlClass(): string
    {
        return 't-'.self::current();
    }

    /** Huruf semua tema, untuk contoh mini di Pengaturan Website. */
    public static function previewFonts(): string
    {
        $fam = collect(self::THEMES)->pluck(2)->filter()->implode('&family=');

        return '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600&family=Inter:wght@400;600&family='.$fam.'&display=swap">';
    }

    /** Contoh mini bagian pembuka website dalam gaya tema (warna, huruf, bentuk foto). */
    public static function preview(string $k): string
    {
        $photo = 'linear-gradient(160deg,#d9b9a0,#9c7a62 55%,#6b5443)';
        [$bg, $ink, $hf, $bf, $btn, $btnT, $shape, $layout] = match ($k) {
            'blush' => ['#FBF5F1', '#3d2a2e', "'Playfair Display'", "'DM Sans'", '#8E4A57', '#fff', '999px 999px 10px 10px', 'side'],
            'japandi' => ['#F2EDE4', '#2B2A27', "'Shippori Mincho'", "'Zen Kaku Gothic New'", '#2B2A27', '#F2EDE4', '2px', 'band'],
            'malam' => ['radial-gradient(120px 70px at 50% 30%,rgba(201,168,106,.35),transparent),#0F1A14', '#F1EADB', 'Italiana', 'Manrope', '#C9A86A', '#0F1A14', '0', 'center'],
            'bento' => ['#F4F6F0', '#1f2d1d', 'Fraunces', "'Plus Jakarta Sans'", '#3E5B3A', '#fff', '14px', 'tiles'],
            default => [$photo, '#fff', "'Cormorant Garamond'", 'Inter', '#535E33', '#fff', '0', 'full'],
        };
        $h = '<b style="display:block;font:600 17px/1.05 '.$hf.',serif;color:'.$ink.'">Me time, <i>cara Mauku</i>.</b>';
        $t = '<span style="display:block;font:400 8px/1.4 '.$bf.',sans-serif;color:'.$ink.';opacity:.85;margin:4px 0 6px">Pijat & spa untuk wanita, di rumah Anda.</span>';
        $b = '<span style="display:inline-block;font:600 8px/1 '.$bf.',sans-serif;background:'.$btn.';color:'.$btnT.';padding:5px 9px;border-radius:'.($k === 'blush' || $k === 'bento' ? '99px' : '2px').'">Booking</span>';
        $copy = $h.$t.$b;
        $img = fn ($css) => '<span style="display:block;background:'.$photo.';border-radius:'.$shape.';'.$css.'"></span>';
        $inner = match ($layout) {
            'side' => '<span style="display:grid;grid-template-columns:1fr 38%;gap:10px;align-items:center;height:100%"><span>'.$copy.'</span>'.$img('height:96px').'</span>',
            'band' => '<span style="display:flex;flex-direction:column;gap:7px;height:100%"><span style="border-left:1px solid #7D5B3F;padding-left:8px">'.$copy.'</span>'.$img('flex:1;min-height:20px').'</span>',
            'center' => '<span style="display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;height:100%">'.str_replace('<i>', '<i style="color:#C9A86A">', $copy).'</span>',
            'tiles' => '<span style="display:grid;grid-template-columns:1.2fr 1fr;grid-template-rows:1fr 34px;gap:6px;height:100%"><span style="grid-row:1/3;background:#fff;border-radius:14px;padding:8px">'.$copy.'</span>'.$img('').'<span style="background:#F8DCCD;border-radius:14px"></span></span>',
            default => '<span style="display:flex;flex-direction:column;justify-content:flex-end;align-items:flex-start;height:100%;background:linear-gradient(0deg,rgba(28,33,22,.75),transparent)">'.$copy.'</span>',
        };

        return '<span aria-hidden="true" style="display:block;width:min(100%,300px);height:130px;margin:8px 0 4px;border-radius:10px;overflow:hidden;border:1px solid rgba(0,0,0,.1);background:'.$bg.'"><span style="display:block;height:100%;padding:'.($layout === 'full' ? '0' : '12px').'">'.($layout === 'full' ? '<span style="display:block;height:100%;padding:0">'.str_replace('justify-content:flex-end;height:100%;', 'justify-content:flex-end;height:100%;padding:12px;', $inner).'</span>' : $inner).'</span></span>';
    }
}
