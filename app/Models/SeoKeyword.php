<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** Target kata kunci SEO lokal: hasil riset AI atau ditambah manual; tiap kata kunci = 1 halaman. */
class SeoKeyword extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['volume_ai' => 'boolean', 'ai_found' => 'boolean', 'checked_at' => 'datetime', 'gsc_at' => 'datetime', 'index_checked_at' => 'datetime'];

    /** Niat pencari = tahap funnel (lihat App\Support\Funnel::ofIntent). */
    public const INTENTS = ['info' => 'Edukasi · TOFU (kenal)', 'banding' => 'Membandingkan · MOFU (yakin)', 'booking' => 'Mau booking · BOFU'];

    public const PRIORITIES = ['tinggi' => 'Tinggi', 'sedang' => 'Sedang', 'rendah' => 'Rendah'];

    public const DIFFICULTIES = ['mudah' => 'Mudah', 'sedang' => 'Sedang', 'sulit' => 'Sulit'];

    protected static function booted(): void
    {
        static::saving(function (SeoKeyword $k) {
            $k->keyword = mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $k->keyword)));
            // Angka volume diketik manusia (mis. dari Keyword Planner) = bukan perkiraan AI.
            if ($k->volume && $k->isDirty('volume') && ! $k->isDirty('volume_ai')) {
                $k->volume_ai = false;
            }
        });
    }

    /** Catat posisi Google terbaru (0 = tidak ada di 100 besar). */
    public function record(int $pos): void
    {
        $this->prev_position = $this->position;
        $this->position = $pos;
        if ($pos > 0 && ($this->best_position === null || $this->best_position === 0 || $pos < $this->best_position)) {
            $this->best_position = $pos;
        }
        $this->checked_at = now();
        $this->save();
    }

    /** Selisih posisi: positif = naik. */
    public function change(): ?int
    {
        if (! $this->position || ! $this->prev_position) {
            return null;
        }

        return $this->prev_position - $this->position;
    }

    public function googleSearchUrl(): string
    {
        return 'https://www.google.com/search?hl=id&gl=id&num=100&q='.rawurlencode($this->keyword);
    }

    /** Statistik halaman dari data kunjungan website: kunjungan dari Google, kapan pertama, chat WA. */
    public function pageStats(int $days = 30): ?array
    {
        $page = $this->page();
        if (! $page) {
            return null;
        }
        $path = $page->path();
        // '/slug' = alamat lama sebelum menu Artikel
        $q = fn () => Visit::query()->whereIn('landing', [$path, '/'.$page->slug])->where('channel', 'google');
        $first = $q()->min('created_at');

        return ['page' => $page, 'first_google' => $first ? Carbon::parse($first) : null,
            'google' => $q()->where('created_at', '>=', now()->subDays($days))->count(),
            'wa' => $q()->where('created_at', '>=', now()->subDays($days))->where('wa_click', true)->count()];
    }

    /** Halaman SEO yang sudah memakai kata kunci ini. */
    public function page(): ?SeoPage
    {
        return SeoPage::query()->where('keyword', $this->keyword)->first();
    }

    /** Tayangan nyata per bulan dari Search Console (28 hari → 30 hari). */
    public function volumeReal(): ?int
    {
        return $this->gsc_impressions ? (int) round($this->gsc_impressions * 30 / 28) : null;
    }
}
