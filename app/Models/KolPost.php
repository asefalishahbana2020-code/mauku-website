<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KolPost extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['posted_at' => 'datetime'];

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

    public function views(): ?int
    {
        return $this->views_d7 ?? $this->views_d3;
    }

    public function totalCost(): int
    {
        return (int) $this->cost + (int) $this->barter_value;
    }

    /** Metrik wajib setelah posting yang belum diisi (sesuai umur posting). */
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

        return $miss;
    }
}
