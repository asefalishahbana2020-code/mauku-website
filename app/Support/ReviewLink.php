<?php

namespace App\Support;

use App\Models\Setting;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/** Link & QR "Beri ulasan Google" + pesan WA permintaan ulasan. */
class ReviewLink
{
    public const SOURCES = [
        'kasir' => 'QR meja kasir',
        'homecare' => 'QR kartu home care',
        'wa' => 'Pesan WhatsApp',
        'survei' => 'Survei WhatsApp',
        'web' => 'Link lain',
    ];

    public const DEFAULT_MESSAGE = "Halo Kak, terima kasih sudah me time bersama {brand} hari ini 🌿\n\nKalau berkenan, boleh bantu kami dengan ulasan singkat di Google? Cukup 1 menit, sangat berarti untuk kami dan membantu ibu-ibu lain menemukan {brand}:\n{link}\n\nTerima kasih banyak, Kak 🙏";

    /** Link tulis ulasan dari Google Business ("Minta ulasan"). */
    public static function target(): ?string
    {
        return Setting::get('google_review_write_url') ?: null;
    }

    public static function url(string $source = 'web'): string
    {
        return rtrim(url('/'), '/').'/ulasan'.($source !== 'web' ? '?s='.$source : '');
    }

    public static function message(): string
    {
        $tpl = trim((string) Setting::get('review_message')) ?: self::DEFAULT_MESSAGE;

        return strtr($tpl, ['{brand}' => (string) Setting::get('brand_name', 'Mauku'), '{link}' => self::url('wa')]);
    }

    /** Link WhatsApp tanpa nomor: admin memilih sendiri chat pelanggan (nomor tidak disimpan). */
    public static function waShare(): string
    {
        return 'https://wa.me/?text='.rawurlencode(self::message());
    }

    public static function qrSvg(string $source): string
    {
        $opt = new QROptions([
            'outputType' => QRCode::OUTPUT_MARKUP_SVG,
            'outputBase64' => false,
            'eccLevel' => QRCode::ECC_M,
            'addQuietzone' => true,
            'svgViewBoxSize' => null,
            'drawLightModules' => false,
            'moduleValues' => [],
        ]);

        return (new QRCode($opt))->render(self::url($source));
    }
}
