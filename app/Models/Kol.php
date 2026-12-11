<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Kol extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['ai_found' => 'boolean', 'engagement_rate' => 'float', 'followers' => 'integer', 'avg_views' => 'integer'];

    public const PLATFORMS = ['instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'facebook' => 'Facebook', 'media' => 'Media berita', 'komunitas' => 'Grup komunitas'];

    public const KINDS = ['ibu' => 'Ibu muda / keluarga', 'karyawan' => 'Wanita karyawan', 'beauty' => 'Beauty / self-care', 'lifestyle' => 'Lifestyle / kuliner', 'info' => 'Akun info kota', 'media' => 'Media berita lokal', 'komunitas' => 'Komunitas perumahan'];

    public const STATUSES = ['kandidat' => 'Kandidat', 'dihubungi' => 'Sudah dihubungi', 'deal' => 'Deal', 'posting' => 'Sudah posting', 'selesai' => 'Selesai', 'ditolak' => 'Tidak lanjut'];

    /** Batas lolos seleksi (metrik wajib). */
    public const MIN_ER = 3.0;

    public const MIN_LOCAL = 40;

    public const MIN_FEMALE = 70;

    protected static function booted(): void
    {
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

    public function link(): string
    {
        return url('/k/'.$this->slug);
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
