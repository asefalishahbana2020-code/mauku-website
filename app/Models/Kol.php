<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Kol extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['ai_found' => 'boolean', 'content_rights' => 'boolean', 'engagement_rate' => 'float', 'followers' => 'integer', 'avg_views' => 'integer', 'rate' => 'integer', 'transport' => 'integer', 'rate_checked_at' => 'datetime', 'voucher_start' => 'date', 'voucher_end' => 'date', 'voucher_quota' => 'integer', 'ai_metrics_at' => 'datetime', 'apify_at' => 'datetime', 'apify_stats' => 'array'];

    public const PLATFORMS = ['instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'facebook' => 'Facebook', 'media' => 'Media berita', 'komunitas' => 'Grup komunitas'];

    /** Tipe yang termasuk Media Lokal (bukan KOL perorangan). */
    public function scopeMediaLokal($query, bool $media = true)
    {
        $m = fn ($q) => $q->whereIn('kind', self::MEDIA_KINDS)->orWhereIn('platform', ['media', 'komunitas']);

        return $media ? $query->where($m) : $query->whereNot($m);
    }

    public const MEDIA_KINDS = ['info', 'media', 'komunitas'];

    /** Link profil asli (Instagram / TikTok / …): url tersimpan, atau dibentuk dari @handle. */
    /** Nomor WA dari teks bebas → "628…" (null bila bukan nomor HP Indonesia yang wajar). */
    public static function normalizeWa($v): ?string
    {
        if (! is_string($v) && ! is_numeric($v)) {
            return null;
        }
        $d = preg_replace('/\D+/', '', (string) $v);
        if (str_starts_with($d, '0')) {
            $d = '62'.substr($d, 1);
        } elseif (str_starts_with($d, '8')) {
            $d = '62'.$d;
        }

        // Awalan operator seluler Indonesia (Telkomsel, Indosat, XL, Axis, Tri, Smartfren, by.U) & panjang 10–13 digit (format 08…).
        if (! preg_match('/^62(81[1-9]|82[1-38]|83[1-8]|85[1-9]|87[78]|88[1-9]|89[5-9])\d{5,9}$/', $d)) {
            return null;
        }

        return $d;
    }

    /** Link chat WA; bila ada draft ajakan, pesannya langsung terisi. */
    public function waUrl(): ?string
    {
        $n = self::normalizeWa($this->contact);
        if (! $n) {
            return null;
        }

        return 'https://wa.me/'.$n.(filled($this->outreach_draft) ? '?text='.rawurlencode(Str::limit($this->outreach_draft, 1500, '')) : '');
    }

    /** true saat AI sendiri yang menulis angka perkiraan (jangan dibersihkan). */
    public static bool $aiWriting = false;

    public const ESTIMABLE = ['followers', 'engagement_rate', 'audience_local_pct', 'audience_female_pct', 'avg_views', 'rate'];

    /** Kolom yang masih perkiraan AI. */
    public function estimated(): array
    {
        return array_values(array_filter(explode(',', (string) $this->ai_estimated)));
    }

    public function isEstimated(string $field): bool
    {
        return in_array($field, $this->estimated(), true);
    }

    public function profileUrl(): ?string
    {
        if (filled($this->url)) {
            return $this->url;
        }
        $h = ltrim(trim((string) $this->handle), '@');
        if ($h === '' || ! preg_match('/^[A-Za-z0-9._]+$/', $h)) {
            return null;
        }

        return match ($this->platform) {
            'instagram' => 'https://www.instagram.com/'.$h.'/',
            'tiktok' => 'https://www.tiktok.com/@'.$h,
            'youtube' => 'https://www.youtube.com/@'.$h,
            'facebook' => 'https://www.facebook.com/'.$h,
            default => null,
        };
    }

    public const KINDS = ['review' => 'Reviewer / vlogger lokal', 'ibu' => 'Ibu muda / keluarga', 'karyawan' => 'Wanita karyawan', 'beauty' => 'Beauty / self-care', 'lifestyle' => 'Lifestyle / kuliner', 'info' => 'Akun info kota', 'media' => 'Media berita lokal', 'komunitas' => 'Komunitas perumahan'];

    public const STATUSES = ['kandidat' => 'Kandidat', 'dihubungi' => 'DM / cek rate', 'deal' => 'Deal', 'visit' => 'Visit & shooting', 'posting' => 'Sudah posting', 'selesai' => 'Selesai', 'ditolak' => 'Tidak lanjut'];

    /** Tingkatan ukuran akun (berdasarkan followers). */
    public const TIERS = [[10000, 'Nano'], [50000, 'Mini'], [100000, 'Menengah'], [PHP_INT_MAX, 'Besar']];

    /** Batas lolos seleksi (metrik wajib). */
    public const MIN_ER = 3.0;

    public const MIN_LOCAL = 40;

    public const MIN_FEMALE = 70;

    protected static function booted(): void
    {
        static::saving(function (Kol $k) {
            if (blank($k->slug) && $k->hasLink()) { // link khusus baru dibuat setelah Deal
                $k->slug = self::uniqueSlug($k->handle ?: $k->name);
            }
            $k->keyword = filled($k->keyword) ? self::cleanKeyword($k->keyword) : null;
            if (blank($k->keyword) && $k->hasLink()) { // kode voucher baru dibuat setelah Deal
                $k->keyword = self::uniqueKeyword($k->name ?: $k->slug, $k->id);
            }
            if (! self::$aiWriting && filled($k->getOriginal('ai_estimated')) && filled($k->ai_estimated)) {
                $left = array_filter($k->estimated(), fn ($f) => ! $k->isDirty($f));
                $k->ai_estimated = $left ? implode(',', $left) : null; // angka diisi manusia / screenshot = bukan perkiraan lagi
            }
            if ($k->isDirty('rate') || $k->isDirty('transport')) {
                $k->rate_checked_at = $k->rate === null ? null : now();
            }
        });
    }

    /** Alamat yang sudah dipakai halaman lain (tidak boleh jadi nama link KOL). */
    public const RESERVED = ['admin', 'k', 't', 'ig', 'instagram', 'tiktok', 'tt', 'fb', 'maps', 'gads', 'kebijakan-privasi', 'livewire', 'storage', 'css', 'js',
        'img', 'images', 'fonts', 'build', 'vendor', 'up', 'login', 'logout', 'filament', 'api', 'wa', 'whatsapp', 'mauku', 'home', 'index', 'ulasan', 'review'];

    public static function slugAvailable(string $slug, ?int $ignoreId = null): bool
    {
        $slug = strtolower($slug);
        if (in_array($slug, self::RESERVED, true) || ! preg_match('/^[a-z0-9]([a-z0-9-]{0,38}[a-z0-9])?$/', $slug) || strlen($slug) < 2) {
            return false;
        }
        if (is_dir(public_path($slug)) || is_file(public_path($slug))) {
            return false;
        }
        try {
            $route = app('router')->getRoutes()->match(Request::create('/'.$slug));
            if (! $route->isFallback && ! str_starts_with((string) $route->getName(), 'go.kol')) {
                return false;
            }
        } catch (\Throwable) {
            // tidak ada rute: aman
        }

        if (Schema::hasTable('seo_pages') && SeoPage::query()->where('slug', $slug)->exists()) {
            return false;
        }

        return ! static::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists();
    }

    /** Kata kunci yang disebut pelanggan saat chat WA, mis. "sebut RINA". */
    public static function cleanKeyword(?string $s): string
    {
        return mb_substr(strtoupper(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii((string) $s))), 0, 20);
    }

    public static function uniqueKeyword(?string $from, ?int $ignoreId = null): string
    {
        $words = preg_split('/[\s\-_.]+/', ltrim(trim((string) $from), '@')) ?: [];
        $skip = ['KAK', 'KA', 'MBAK', 'MBA', 'BUNDA', 'BUN', 'MAMA', 'MAMAH', 'IBU', 'BU', 'MOM', 'MOMMY', 'INFO', 'THE', 'SI'];
        $base = '';
        foreach ($words as $w) {
            $c = self::cleanKeyword($w);
            if (strlen($c) >= 3 && ! in_array($c, $skip, true)) {
                $base = $c;
                break;
            }
        }
        $base = mb_substr($base ?: (self::cleanKeyword($from) ?: 'KOL'), 0, 12);
        $kw = $base;
        for ($i = 2; static::query()->where('keyword', $kw)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists(); $i++) {
            $kw = $base.$i;
        }

        return $kw;
    }

    public static function uniqueSlug(string $from): string
    {
        $base = trim(Str::limit(Str::slug(ltrim($from, '@')), 30, ''), '-') ?: 'kol';
        $base = strlen($base) < 2 ? $base.'-kol' : $base;
        $slug = $base;
        for ($i = 2; ! static::slugAvailable($slug); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    public function posts(): HasMany
    {
        return $this->hasMany(KolPost::class);
    }

    public function hasVoucher(): bool
    {
        return filled($this->voucher_offer);
    }

    /** Jumlah kode terpakai = booking dari posting "Ajakan booking" milik KOL ini. */
    public function voucherUses(): int
    {
        return (int) ($this->relationLoaded('posts') ? $this->posts->where('goal', 'bofu')->sum('mention_bookings') : $this->posts()->where('goal', 'bofu')->sum('mention_bookings'));
    }

    /** [label, warna] status kode voucher. */
    public function voucherStatus(): ?array
    {
        if (! $this->hasVoucher()) {
            return null;
        }
        $today = now()->startOfDay();
        if ($this->voucher_start && $this->voucher_start->gt($today)) {
            return ['Belum mulai', 'gray'];
        }
        if ($this->voucher_end && $this->voucher_end->lt($today)) {
            return ['Kadaluarsa', 'danger'];
        }
        if ($this->voucher_quota && $this->voucherUses() >= $this->voucher_quota) {
            return ['Kuota habis', 'warning'];
        }

        return ['Aktif', 'success'];
    }

    public function voucherSummary(): ?string
    {
        if (! $this->hasVoucher()) {
            return null;
        }
        $st = $this->voucherStatus()[0];

        return 'Kode '.$this->keyword.' · '.$st.' · '.$this->voucherUses().($this->voucher_quota ? '/'.$this->voucher_quota : '').' terpakai'
            .($this->voucher_end ? ' · s.d. '.$this->voucher_end->translatedFormat('d M') : '');
    }

    public function tier(): ?string
    {
        if ($this->followers === null || in_array($this->platform, ['media', 'komunitas'], true)) {
            return null;
        }
        foreach (self::TIERS as [$max, $label]) {
            if ($this->followers < $max) {
                return $label;
            }
        }

        return null;
    }

    /** Total rate = fee + transport (seperti kolom "Total Rate" di daftar KOL). */
    public function totalRate(): ?int
    {
        return $this->rate === null ? null : (int) $this->rate + (int) $this->transport;
    }

    /** Perkiraan biaya per 1.000 views dari rate dan rata-rata views reels. */
    public function estCpm(): ?int
    {
        return $this->totalRate() !== null && $this->avg_views ? (int) round($this->totalRate() / $this->avg_views * 1000) : null;
    }

    /** Status yang sudah Deal: baru boleh punya link khusus & kode voucher. */
    public const LINK_STATUSES = ['deal', 'visit', 'posting', 'selesai'];

    public function hasLink(): bool
    {
        return in_array($this->status, self::LINK_STATUSES, true);
    }

    public function link(?string $platform = null): string
    {
        $via = ['instagram' => 'ig', 'tiktok' => 'tt', 'facebook' => 'fb', 'youtube' => 'yt'][$platform ?? ''] ?? null;

        return url('/'.$this->slug.($via ? '/'.$via : ''));
    }

    /** Link per platform, untuk KOL yang posting di IG dan TikTok. */
    public function links(): array
    {
        if (in_array($this->platform, ['media', 'komunitas'], true)) {
            return [Kol::PLATFORMS[$this->platform] => $this->link()];
        }
        $out = [];
        foreach (['instagram', 'tiktok'] as $p) {
            $out[Kol::PLATFORMS[$p]] = $this->link($p);
        }

        return $out;
    }

    /** Metrik seleksi yang belum diisi. */
    public function missingScreening(): array
    {
        $need = ['followers' => 'followers', 'engagement_rate' => 'engagement', 'audience_local_pct' => '% Bekasi', 'audience_female_pct' => '% wanita'];
        if ($this->platform === 'media' || $this->platform === 'komunitas') {
            return [];
        }

        return array_values(array_filter($need, fn ($k) => $this->{$k} === null, ARRAY_FILTER_USE_KEY));
    }

    /** true = lolos, false = tidak, null = data belum lengkap. */
    public function passesScreening(): ?bool
    {
        if ($this->missingScreening()) {
            return null;
        }
        if ($this->platform === 'media' || $this->platform === 'komunitas') {
            return true;
        }

        return $this->engagement_rate >= self::MIN_ER && $this->audience_local_pct >= self::MIN_LOCAL && $this->audience_female_pct >= self::MIN_FEMALE;
    }
}
