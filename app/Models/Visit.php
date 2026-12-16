<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Visit extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'is_returning' => 'boolean', 'is_mobile' => 'boolean', 'greeting_shown' => 'boolean',
        'greeting_closed' => 'boolean', 'wa_click' => 'boolean', 'meta_qv_sent' => 'boolean',
        'wa_at' => 'datetime', 'qualified_at' => 'datetime', 'booked_at' => 'datetime', 'meta_booking_sent_at' => 'datetime', 'tiktok_booking_sent_at' => 'datetime', 'booked_value' => 'integer',
    ];

    /** Kode lead di pesan WhatsApp, mis. MK-7F3K2 (tanpa huruf/angka yang mirip: 0 O 1 I L). */
    public const LEAD_RE = '/^MK-[2-9A-HJKMNP-Z]{5}$/';

    /** IP & data browser disimpan maksimal sekian hari (UU PDP: seperlunya). */
    public const IP_DAYS = 90;

    /** Statistik kunjungan (tanpa IP) disimpan ±2 tahun agar bisa dibandingkan tahun ke tahun. */
    public const KEEP_DAYS = 800;

    /** Hapus IP/browser lama (90 hari) dan kunjungan lebih dari ±2 tahun. */
    public static function purgeOld(): void
    {
        static::query()->where('created_at', '<', now()->subDays(self::IP_DAYS))
            ->where(fn ($q) => $q->whereNotNull('ip')->orWhereNotNull('ua'))
            ->update(['ip' => null, 'ua' => null]);
        static::query()->where('created_at', '<', now()->subDays(self::KEEP_DAYS))->delete();
    }

    /** Nomor HP → format internasional 62xxxx lalu SHA-256 (nomor asli tidak disimpan). */
    public static function hashPhone(?string $phone): ?string
    {
        $d = preg_replace('/\D/', '', (string) $phone);
        if ($d === '') {
            return null;
        }
        if (str_starts_with($d, '0')) {
            $d = '62'.substr($d, 1);
        } elseif (str_starts_with($d, '8')) {
            $d = '62'.$d;
        }

        return strlen($d) >= 9 ? hash('sha256', $d) : null;
    }

    /** Alasan lead disebut "Qualified" (calon pelanggan serius). */
    public const QUALIFY_REASONS = [
        'chat_3' => 'Sudah balas lebih dari 3 chat',
        'jadwal' => 'Tanya jadwal / jam kosong',
        'layanan' => 'Tanya detail layanan atau harga',
        'homecare' => 'Kirim alamat untuk home care',
        'lokasi' => 'Tanya lokasi / rute ke store',
    ];

    /** Tandai lead "Qualified"; kirim event Lead ke Meta & TikTok (bila aktif). Mengembalikan status kirim Meta. */
    public function markQualified(?string $reason = null, ?string $phone = null): ?bool
    {
        $this->qualified_at = $this->qualified_at ?? now();
        if ($reason) {
            $this->qualified_reason = mb_substr(self::QUALIFY_REASONS[$reason] ?? strip_tags($reason), 0, 120);
        }
        if ($hash = self::hashPhone($phone)) {
            $this->phone_hash = $hash;
        }
        $this->save();

        if (\App\Services\TikTokEvents::enabled() && ! $this->tiktok_qualified_sent_at) {
            $tt = \App\Services\TikTokEvents::send('Lead', 'ql-'.$this->pv, $this, null,
                ['description' => $this->qualified_reason ?: 'Qualified lead'], url($this->landing ?: '/'));
            if ($tt) {
                $this->forceFill(['tiktok_qualified_sent_at' => now()])->save();
            }
        }

        if (! \App\Services\MetaConversions::enabled()) {
            return null;
        }
        if ($this->meta_qualified_sent_at) {
            return true;
        }
        $ok = \App\Services\MetaConversions::send('Lead', 'ql-'.$this->pv, \App\Services\MetaConversions::userData($this),
            ['content_name' => 'Qualified lead WhatsApp', 'content_category' => $this->qualified_reason ?: 'qualified',
                'lead_event_source' => 'Mauku admin'], null, url($this->landing ?: '/'));
        if ($ok) {
            $this->forceFill(['meta_qualified_sent_at' => now()])->save();
        }

        return $ok;
    }

    /** Tandai lead jadi booking; kirim Purchase ke Meta (bila Conversions API aktif). Mengembalikan status kirim Meta. */
    public function markBooked(?int $value, ?string $note = null, ?string $phone = null): ?bool
    {
        if (! $this->qualified_at) {
            $this->markQualified('Langsung booking', $phone);
        }
        $this->booked_at = $this->booked_at ?? now();
        $this->booked_value = $value ?: null;
        $this->booking_note = $note ? mb_substr(strip_tags($note), 0, 190) : null;
        if ($hash = self::hashPhone($phone)) {
            $this->phone_hash = $hash;
        }
        $this->save();

        if (\App\Services\TikTokEvents::enabled() && ! $this->tiktok_booking_sent_at) {
            $tt = \App\Services\TikTokEvents::send('Purchase', 'bk-'.$this->pv, $this, null,
                ['currency' => 'IDR', 'value' => (int) $this->booked_value, 'content_type' => 'product', 'description' => $this->booking_note ?: 'Booking'],
                url($this->landing ?: '/'));
            if ($tt) {
                $this->forceFill(['tiktok_booking_sent_at' => now()])->save();
            }
        }

        if (! \App\Services\MetaConversions::enabled()) {
            return null;
        }
        $ok = \App\Services\MetaConversions::send('Purchase', 'bk-'.$this->pv, \App\Services\MetaConversions::userData($this),
            ['currency' => 'IDR', 'value' => (int) $this->booked_value, 'content_name' => $this->booking_note ?: 'Booking',
                'order_id' => $this->lead_code ?: $this->pv], null, url($this->landing ?: '/'));
        if ($ok) {
            $this->forceFill(['meta_booking_sent_at' => now()])->save();
        }

        return $ok;
    }

    public function channelLabel(): string
    {
        return self::CHANNELS[$this->channel] ?? (string) $this->channel;
    }

    public function locationLabel(): string
    {
        if (! $this->city && ! $this->region) {
            return $this->country === 'ID' ? 'Indonesia' : ($this->ip ? 'Luar Indonesia / tak diketahui' : '–');
        }

        return trim(($this->city ?: '').($this->city && $this->region ? ', ' : '').($this->region ?: ''));
    }

    public const CHANNELS = [
        'google-ads' => 'Google Ads',
        'kol' => 'KOL / media lokal',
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
        if ($src === 'kol') return 'kol';
        // Link bio / postingan organik (mis. /ig, /tiktok) memakai UTM non-berbayar
        if (preg_match('/^(instagram|ig)$/', $src)) return 'instagram';
        if ($src === 'tiktok') return 'tiktok';
        if (preg_match('/^(facebook|fb)$/', $src)) return 'facebook';
        if ($src === 'whatsapp' || $src === 'wa') return 'whatsapp';
        if ($med === 'maps' || $src === 'google-maps' || $src === 'gbp') return 'maps';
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
