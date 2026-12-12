<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
    }

    public function scopePublished($q)
    {
        return $q->where('status', 'published');
    }

    public function path(): string
    {
        return '/'.$this->slug;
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
            $route = app('router')->getRoutes()->match(\Illuminate\Http\Request::create('/'.$slug));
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

    public function wordCount(): int
    {
        $t = $this->intro.' '.collect($this->sections ?? [])->map(fn ($s) => ($s['h2'] ?? '').' '.($s['body'] ?? ''))->implode(' ')
            .' '.collect($this->faqs ?? [])->map(fn ($f) => ($f['q'] ?? '').' '.($f['a'] ?? ''))->implode(' ');

        return str_word_count(preg_replace('/[^\p{L}\s]/u', ' ', $t));
    }
}
