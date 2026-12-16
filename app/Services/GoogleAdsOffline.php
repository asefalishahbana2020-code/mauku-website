<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Visit;
use Illuminate\Support\Str;

/**
 * Konversi offline Google Ads: booking dari klik iklan Google (GCLID) dalam format CSV impor Google Ads.
 * Google Ads bisa mengambil link feed ini otomatis setiap hari (Sasaran › Upload › Jadwal › HTTPS).
 */
class GoogleAdsOffline
{
    public const DEFAULT_NAME = 'Booking Mauku';

    public const DEFAULT_QUALIFIED_NAME = 'Chat Qualified Mauku';

    public static function token(): string
    {
        $t = (string) Setting::get('gads_feed_token');
        if (strlen($t) < 32) {
            $t = Str::random(40);
            Setting::putMany(['gads_feed_token' => $t]);
        }

        return $t;
    }

    public static function feedUrl(): string
    {
        return route('gads.feed', ['token' => self::token()]);
    }

    public static function conversionName(): string
    {
        return trim((string) Setting::get('gads_offline_name')) ?: self::DEFAULT_NAME;
    }

    public static function qualifiedName(): string
    {
        return trim((string) Setting::get('gads_qualified_name')) ?: self::DEFAULT_QUALIFIED_NAME;
    }

    /** Lead Qualified dengan GCLID dalam 80 hari terakhir. */
    public static function qualifiedRows(): \Illuminate\Support\Collection
    {
        return Visit::query()->whereNotNull('qualified_at')->whereNotNull('gclid')
            ->where('created_at', '>=', now()->subDays(80))
            ->orderBy('qualified_at')->get(['gclid', 'qualified_at', 'created_at']);
    }

    /** Booking dengan GCLID dalam 80 hari terakhir (GCLID berlaku 90 hari). */
    public static function rows(): \Illuminate\Support\Collection
    {
        return Visit::query()->whereNotNull('booked_at')->whereNotNull('gclid')
            ->where('created_at', '>=', now()->subDays(80))
            ->orderBy('booked_at')->get(['gclid', 'booked_at', 'booked_value', 'created_at']);
    }

    public static function csv(): string
    {
        $name = self::conversionName();
        $out = fopen('php://temp', 'r+');
        fputcsv($out, ['Parameters:TimeZone=Asia/Jakarta'], ',', '"', '');
        fputcsv($out, ['Google Click ID', 'Conversion Name', 'Conversion Time', 'Conversion Value', 'Conversion Currency'], ',', '"', '');
        foreach (self::rows() as $v) {
            // Waktu konversi harus setelah klik
            $at = $v->booked_at->greaterThan($v->created_at) ? $v->booked_at : $v->created_at->copy()->addMinutes(5);
            fputcsv($out, [$v->gclid, $name, $at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                $v->booked_value ?: '', $v->booked_value ? 'IDR' : ''], ',', '"', '');
        }
        $qname = self::qualifiedName();
        foreach (self::qualifiedRows() as $v) {
            $at = $v->qualified_at->greaterThan($v->created_at) ? $v->qualified_at : $v->created_at->copy()->addMinutes(3);
            fputcsv($out, [$v->gclid, $qname, $at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'), '', ''], ',', '"', '');
        }
        rewind($out);

        return stream_get_contents($out);
    }
}
