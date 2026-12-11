<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Visit extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'is_returning' => 'boolean', 'is_mobile' => 'boolean', 'greeting_shown' => 'boolean',
        'greeting_closed' => 'boolean', 'wa_click' => 'boolean',
    ];

    public const CHANNELS = [
        'google-ads' => 'Google Ads',
        'meta-ads' => 'Meta Ads (FB/IG)',
        'tiktok-ads' => 'TikTok Ads',
        'google' => 'Google (organik)',
        'instagram' => 'Instagram (organik)',
        'facebook' => 'Facebook (organik)',
        'tiktok' => 'TikTok (organik)',
        'whatsapp' => 'WhatsApp',
        'maps' => 'Google Maps',
        'campaign' => 'Kampanye lain (UTM)',
        'referral' => 'Situs lain',
        'direct' => 'Langsung / tidak diketahui',
    ];

    public const SECTIONS = ['care', 'services', 'gallery', 'stats', 'booking', 'faq', 'reviews', 'location'];

    /** Tentukan sumber kunjungan dari klik iklan, UTM, dan situs perujuk. */
    public static function channelFor(array $p, ?string $refHost): string
    {
        $src = strtolower((string) ($p['utm_source'] ?? ''));
        $med = strtolower((string) ($p['utm_medium'] ?? ''));
        $paid = in_array($med, ['cpc', 'ppc', 'paid', 'paid_social', 'paidsocial', 'ads', 'cpm'], true);
        $ref = strtolower((string) $refHost);

        if (! empty($p['gclid']) || ($paid && str_contains($src, 'google'))) return 'google-ads';
        if (! empty($p['ttclid']) || ($paid && str_contains($src, 'tiktok'))) return 'tiktok-ads';
        if (! empty($p['fbclid']) && $paid || ($paid && preg_match('/facebook|fb|instagram|ig|meta/', $src))) return 'meta-ads';
        if ($src !== '') return 'campaign';
        if (str_contains($ref, 'maps.google') || str_contains($ref, 'maps.app')) return 'maps';
        if (preg_match('/(^|\.)google\./', $ref)) return 'google';
        if (str_contains($ref, 'instagram')) return 'instagram';
        if (str_contains($ref, 'facebook') || $ref === 'fb.me' || ! empty($p['fbclid'])) return 'facebook';
        if (str_contains($ref, 'tiktok')) return 'tiktok';
        if (str_contains($ref, 'whatsapp') || str_contains($ref, 'wa.me')) return 'whatsapp';
        if ($ref !== '') return 'referral';

        return 'direct';
    }
}
