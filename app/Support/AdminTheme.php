<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Tema tampilan admin (bukan website utama). Tiap akun boleh memilih sendiri;
 * Owner/Admin menentukan tema bawaan untuk akun yang belum memilih dan halaman login.
 * File CSS biasa di public/css/admin/ (tanpa proses build), jadi ikut terkirim ke hosting apa adanya.
 */
class AdminTheme
{
    /** key => [nama, keterangan, font Google (css2), contoh warna: latar, kartu, aksen, teks] */
    public const THEMES = [
        'mauku' => ['Mauku', 'Zaitun gelap, emas & krem — sama dengan brand Mauku.', 'Cormorant+Garamond:wght@500;600;700', ['#F6F3EC', '#1c2116', '#C9A86A', '#535E33']],
        'salonspa' => ['Salon Spa', 'Krem, sage & emas seperti website Mauku; kartu lembut dan gerak tenang ala spa.', 'Cormorant+Garamond:wght@500;600;700&family=Inter:wght@400;500;600;700', ['#F7F3EC', '#DFE5CF', '#A8823F', '#535E33']],
        'minimal' => ['Minimalism', 'Putih bersih, teks hitam. Paling tenang untuk dipakai seharian.', 'Inter:wght@400;500;600;700', ['#ffffff', '#f4f4f4', '#18181b', '#5c5c5c']],
        'material' => ['Material You', 'Tombol bulat & warna lembut seperti aplikasi Android.', 'Roboto+Flex:opsz,wght@8..144,400;500;700', ['#fef7ff', '#eaddff', '#6750a4', '#1d1b20']],
        'bento' => ['Bento Grid', 'Ringkasan dalam kotak-kotak berwarna, angka penting cepat terlihat.', 'Manrope:wght@500;700;800', ['#eceae4', '#ffffff', '#c2361a', '#18181b']],
        'swiss' => ['Swiss Editorial', 'Huruf tegas, garis hitam & aksen merah. Hierarki sangat jelas.', 'Inter+Tight:wght@500;700;900', ['#ffffff', '#000000', '#d10512', '#000000']],
        'clay' => ['Claymorphism', 'Lembut & ramah, sudut bulat dengan bayangan empuk.', 'Nunito:wght@600;700;800;900', ['#f1eaff', '#ffd3e6', '#6d4fd6', '#34295a']],
        'neo' => ['Neo-Brutalism', 'Kuning cerah, garis hitam tebal & bayangan kotak. Berani dan jelas.', 'Space+Grotesk:wght@500;700', ['#ffe27a', '#ff90e8', '#000000', '#000000']],
    ];

    public static function valid(?string $key): bool
    {
        return $key !== null && array_key_exists($key, self::THEMES);
    }

    public static function default(): string
    {
        $d = (string) Setting::get('admin_theme_default', 'mauku');

        return self::valid($d) ? $d : 'mauku';
    }

    public static function current(): string
    {
        $mine = auth()->user()?->admin_theme;

        return self::valid($mine) ? $mine : self::default();
    }

    /** Tag <link> di <head> panel: font tema + CSS dasar (gerak & perbaikan HP) + CSS tema. */
    public static function head(): string
    {
        $t = self::current();
        $css = fn (string $f) => '<link rel="stylesheet" href="'.asset('css/admin/'.$f.'.css').'?v='.@filemtime(public_path('css/admin/'.$f.'.css')).'">';

        return '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
            .'<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family='.self::THEMES[$t][2].'&display=swap">'
            .$css('base').$css($t)
            .'<script src="'.asset('js/admin-motion.js').'?v='.@filemtime(public_path('js/admin-motion.js')).'" defer></script>';
    }
}
