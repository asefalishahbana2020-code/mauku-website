<?php

namespace App\Support;

/** Konstanta & helper ERP Salon & Spa. */
class Erp
{
    public const GROUP = 'Operasional Harian';

    /** Kelompok menu ERP di sidebar, urut dari yang paling sering dipakai. */
    public const G_DAY = 'Operasional Harian';

    public const G_CUSTOMER = 'Pelanggan';

    public const G_SALES = 'Layanan & Promo';

    public const G_STAFF = 'Karyawan';

    public const G_MONEY = 'Keuangan & Stok';

    public const DIVISIONS = ['salon' => 'Salon', 'spa' => 'Spa', 'backoffice' => 'Backoffice'];

    public const SOURCES = [
        'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'google_maps' => 'Google Maps', 'website' => 'Website',
        'teman' => 'Teman / keluarga', 'lewat' => 'Lewat depan salon', 'kol' => 'KOL / media lokal', 'lainnya' => 'Lainnya',
    ];

    /** Rupiah tanpa desimal: 250000 → "Rp 250.000". */
    public static function rp(int|float|null $v): string
    {
        return 'Rp '.number_format((int) $v, 0, ',', '.');
    }

    /** Nomor HP disimpan seragam 08xx (dari +62 / 62 / 8xx). */
    public static function phone(?string $v): ?string
    {
        $d = preg_replace('/\D/', '', (string) $v);
        if ($d === '') {
            return null;
        }
        if (str_starts_with($d, '62')) {
            $d = '0'.substr($d, 2);
        } elseif (str_starts_with($d, '8')) {
            $d = '0'.$d;
        }

        return substr($d, 0, 16);
    }

    /** Link wa.me dari nomor 08xx. */
    public static function wa(?string $phone, string $text = ''): ?string
    {
        $p = self::phone($phone);
        if (! $p) {
            return null;
        }

        return 'https://wa.me/62'.substr($p, 1).($text !== '' ? '?text='.rawurlencode($text) : '');
    }
}
