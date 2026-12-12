<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Kol extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['ai_found' => 'boolean', 'content_rights' => 'boolean', 'engagement_rate' => 'float', 'followers' => 'integer', 'avg_views' => 'integer', 'rate' => 'integer', 'transport' => 'integer', 'rate_checked_at' => 'datetime'];

    public const PLATFORMS = ['instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'facebook' => 'Facebook', 'media' => 'Media berita', 'komunitas' => 'Grup komunitas'];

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
            if ($k->isDirty('rate') || $k->isDirty('transport')) {
                $k->rate_checked_at = $k->rate === null ? null : now();
            }
        });
        static::creating(function (Kol $k) {
            if (blank($k->slug)) {
                $k->slug = self::uniqueSlug($k->handle ?: $k->name);
            }
        });
    }

    public static function uniqueSlug(string $from): string
    {
        $base = Str::limit(Str::slug(ltrim($from, '@')), 30, '') ?: 'kol';
        $slug = $base;
        for ($i = 2; static::query()->where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    public function posts(): HasMany
    {
        return $this->hasMany(KolPost::class);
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

    public function link(?string $platform = null): string
    {
        $via = ['instagram' => 'ig', 'tiktok' => 'tt', 'facebook' => 'fb', 'youtube' => 'yt'][$platform ?? ''] ?? null;

        return url('/k/'.$this->slug.($via && $platform !== $this->platform ? '/'.$via : ''));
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
