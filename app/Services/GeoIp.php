<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Perkiraan lokasi (provinsi/kota) dari alamat IP, khusus Indonesia.
 * Data: IP Geolocation by DB-IP (https://db-ip.com), lisensi CC BY 4.0.
 * Catatan: IP internet seluler sering tercatat di kota pusat operator (mis. Jakarta).
 */
class GeoIp
{
    /** @return array{country: ?string, region: ?string, city: ?string} */
    public static function lookup(?string $ip): array
    {
        $none = ['country' => null, 'region' => null, 'city' => null];
        $bin = $ip ? @inet_pton($ip) : false;
        if ($bin === false || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return $none;
        }
        if (strlen($bin) === 4) {
            $bin = str_repeat("\0", 10)."\xff\xff".$bin;
        }
        $hex = bin2hex($bin);

        try {
            $row = DB::table('ip_ranges')->where('ip_start', '<=', $hex)->orderByDesc('ip_start')->first();
        } catch (Throwable) {
            return $none;
        }
        if (! $row || strcmp($row->ip_end, $hex) < 0) {
            return $none;
        }

        return ['country' => 'ID', 'region' => $row->region ?: null, 'city' => $row->city ?: null];
    }
}
