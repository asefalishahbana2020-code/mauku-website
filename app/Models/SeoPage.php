<?php

namespace App\Models;

use App\Services\GbpWriter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SeoPage extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['keywords_alt' => 'array', 'sections' => 'array', 'faqs' => 'array', 'published_at' => 'datetime', 'ai_generated' => 'boolean'];

    public const STATUSES = ['draft' => 'Draft (belum tampil)', 'published' => 'Terbit'];

    protected static function booted(): void
    {
        static::saving(function (SeoPage $p) {
            $p->slug = strtolower(trim($p->slug));
            if ($p->status === 'published' && ! $p->published_at) {
                $p->published_at = now();
            }
        });
        // Artikel baru terbit → otomatis jadi postingan Google Maps (tanpa token AI)
        static::saved(function (SeoPage $p) {
            if ($p->status === 'published' && ($p->wasRecentlyCreated || $p->wasChanged('status'))) {
                rescue(fn () => GbpWriter::fromArticle($p), null, true);
            }
        });
    }

    /** Postingan Google Maps dari artikel ini (wajib untuk setiap artikel terbit). */
    public function mapsPost(): HasOne
    {
        return $this->hasOne(GbpPost::class, 'seo_page_id');
    }

    /** Status Google Maps artikel: tayang | belum | hilang | null (artikel belum terbit). */
    public function mapsState(): ?string
    {
        if ($this->status !== 'published') {
            return null;
        }
        $p = $this->mapsPost;

        return ! $p ? 'hilang' : ($p->status === 'posted' ? 'tayang' : 'belum');
    }

    /** Jumlah artikel terbit yang postingan Google Maps-nya belum tayang. */
    public static function mapsPending(): int
    {
        return static::query()->published()->where(fn ($q) => $q->whereDoesntHave('mapsPost')->orWhereHas('mapsPost', fn ($m) => $m->where('status', '!=', 'posted')))->count();
    }

    public function scopePublished($q)
    {
        return $q->where('status', 'published');
    }

    public function path(): string
    {
        return '/artikel/'.$this->slug;
    }

    public function url(): string
    {
        return url($this->path());
    }

    /** Alamat halaman SEO: sama aturannya dengan link KOL, dan tidak boleh bentrok dengan link KOL. */
    public static function slugAvailable(string $slug, ?int $ignoreId = null): bool
    {
        $slug = strtolower($slug);
        if (! preg_match('/^[a-z0-9]([a-z0-9-]{0,78}[a-z0-9])?$/', $slug) || strlen($slug) < 3 || in_array($slug, Kol::RESERVED, true)) {
            return false;
        }
        if (is_dir(public_path($slug)) || is_file(public_path($slug))) {
            return false;
        }
        try {
            $route = app('router')->getRoutes()->match(Request::create('/'.$slug));
            if (! $route->isFallback) {
                return false;
            }
        } catch (\Throwable) {
        }
        if (Kol::query()->where('slug', $slug)->exists()) {
            return false;
        }

        return ! static::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists();
    }

    /** Foto galeri yang paling cocok dengan kata kunci (dipakai bila belum ada foto utama). */
    public static function pickGalleryImage(string $keyword): ?string
    {
        $words = array_filter(self::words($keyword), fn ($w) => mb_strlen($w) > 3);
        $imgs = GalleryImage::query()->where('is_active', true)->orderBy('sort')->get(['image', 'caption']);

        return $imgs->sortByDesc(fn ($g) => collect($words)->filter(fn ($w) => str_contains(mb_strtolower((string) $g->caption), $w))->count())->first()?->image;
    }

    /** Nama file foto ramah SEO: kata-kunci-xxxx.jpg */
    public static function imageFileName(?string $keyword, string $ext): string
    {
        return (Str::slug((string) $keyword) ?: 'mauku').'-'.Str::lower(Str::random(4)).'.'.strtolower($ext ?: 'jpg');
    }

    /** Semua teks isi halaman (H1, pembuka, H2/H3 + isi, FAQ). */
    public function plainText(): string
    {
        return $this->h1.' '.$this->intro.' '.collect($this->sections ?? [])->map(fn ($s) => ($s['h2'] ?? '').' '.($s['body'] ?? '').' '
            .collect($s['subs'] ?? [])->map(fn ($h) => ($h['h3'] ?? '').' '.($h['body'] ?? ''))->implode(' '))->implode(' ')
            .' '.collect($this->faqs ?? [])->map(fn ($f) => ($f['q'] ?? '').' '.($f['a'] ?? ''))->implode(' ');
    }

    public function wordCount(): int
    {
        return count(self::words($this->plainText()));
    }

    /** @return list<string> */
    public static function words(string $t): array
    {
        $t = trim(preg_replace('/[^\p{L}\p{N}\s]/u', ' ', mb_strtolower($t)));

        return $t === '' ? [] : preg_split('/\s+/u', $t);
    }

    /** Statistik SEO isi: jumlah kata, kata kunci muncul berapa kali, densitas (%), jumlah H2 & H3. */
    public function keywordStats(): array
    {
        $words = self::words($this->plainText());
        $kw = self::words((string) $this->keyword);
        $n = 0;
        if ($kw) {
            $k = count($kw);
            for ($i = 0; $i + $k <= count($words); $i++) {
                if (array_slice($words, $i, $k) === $kw) {
                    $n++;
                }
            }
        }
        $wc = count($words);

        return ['words' => $wc, 'count' => $n, 'density' => $wc ? round($n * max(1, count($kw)) / $wc * 100, 1) : 0.0,
            'h2' => count($this->sections ?? []), 'h3' => collect($this->sections ?? [])->sum(fn ($s) => count($s['subs'] ?? []))];
    }
}
