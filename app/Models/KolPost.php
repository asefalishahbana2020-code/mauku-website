<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KolPost extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['posted_at' => 'datetime', 'snapshots' => 'array', 'apify_at' => 'datetime'];

    public const FORMATS = ['promote' => 'Paid promote (repost konten)', 'reel' => 'Reels', 'tiktok' => 'Video TikTok', 'story' => 'Story', 'feed' => 'Foto feed', 'carousel' => 'Karosel', 'live' => 'Live', 'artikel' => 'Artikel berita', 'grup' => 'Posting grup'];

    public function kol(): BelongsTo
    {
        return $this->belongsTo(Kol::class);
    }

    /** Konten KOL yang di-repost (paid promote media lokal). */
    public function sourceKol(): BelongsTo
    {
        return $this->belongsTo(Kol::class, 'source_kol_id');
    }

    /** Simpan catatan angka Insights pada hari ke-n (untuk grafik progres). */
    public function addSnapshot(array $values): void
    {
        $day = $this->posted_at ? max(0, (int) $this->posted_at->diffInDays(now())) : 0;
        $snaps = collect($this->snapshots ?? [])->reject(fn ($s) => ($s['day'] ?? null) === $day)->values()->all();
        $snaps[] = ['day' => $day, 'at' => now()->toDateTimeString()] + array_intersect_key($values, array_flip(['views', 'reach', 'likes', 'comments', 'shares', 'saves', 'link_clicks']));
        usort($snaps, fn ($a, $b) => $a['day'] <=> $b['day']);
        $this->snapshots = array_slice($snaps, -20);
        $this->save();
    }

    /** Platform tempat posting tayang: TikTok, Instagram, atau media/lainnya. */
    public function platform(): string
    {
        $kp = $this->kol?->platform ?? 'lainnya';
        if ($this->format === 'tiktok') {
            return 'tiktok';
        }
        if (in_array($this->format, ['reel', 'story', 'feed', 'carousel'], true)) {
            return in_array($kp, ['facebook', 'youtube'], true) ? $kp : 'instagram';
        }

        return $kp;
    }

    public function views(): ?int
    {
        return $this->views_d7 ?? $this->views_d3;
    }

    public function totalCost(): int
    {
        return (int) $this->cost + (int) $this->barter_value;
    }

    /** Metrik wajib setelah posting yang belum diisi (sesuai umur posting). */
    /** Perkiraan views dari orang kota cabang (views × % penonton lokal). */
    public function localViews(): ?int
    {
        $v = $this->views();

        return $v === null || $this->local_viewer_pct === null ? null : (int) round($v * $this->local_viewer_pct / 100);
    }

    /** Tahap funnel konten KOL (akuisisi pelanggan lokal). */
    public const GOALS = ['tofu' => 'TOFU · Kenalan (fokus views)', 'mofu' => 'MOFU · Review jujur (bangun yakin)', 'bofu' => 'BOFU · Ajakan booking (pakai kode voucher)'];

    public function missingMetrics(): array
    {
        if (! $this->posted_at || $this->posted_at->isFuture()) {
            return [];
        }
        $age = $this->posted_at->diffInDays(now());
        $miss = [];
        if ($age >= 3 && $this->views_d3 === null && $this->views_d7 === null) {
            $miss[] = 'views H+3';
        }
        if ($age >= 7 && $this->views_d7 === null) {
            $miss[] = 'views H+7';
        }
        if ($age >= 3 && $this->format !== 'artikel' && $this->format !== 'grup') {
            foreach (['reach' => 'reach', 'likes' => 'likes', 'comments' => 'komentar', 'shares' => 'share', 'saves' => 'simpan'] as $k => $l) {
                if ($this->{$k} === null) {
                    $miss[] = $l;
                }
            }
        }
        if ($age >= 3 && in_array($this->format, ['reel', 'tiktok'], true) && $this->local_viewer_pct === null) {
            $miss[] = '% penonton lokal';
        }

        return $miss;
    }
}
