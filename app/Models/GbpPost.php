<?php

namespace App\Models;

use App\Services\GbpWriter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Postingan Google Business Profile (Google Maps): ditulis AI + foto AI, dikirim otomatis lewat API (atau disalin manual bila belum tersambung). */
class GbpPost extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['posted_at' => 'datetime', 'ai_generated' => 'boolean'];

    public const TYPES = [
        'layanan' => 'Layanan unggulan',
        'tips' => 'Tips perawatan',
        'homecare' => 'Home care ke rumah',
        'musim' => 'Momen / musiman',
        'suasana' => 'Suasana store',
        'update' => 'Kabar terbaru',
        'artikel' => 'Dari artikel',
    ];

    public const STATUSES = ['draft' => 'Siap direview', 'posted' => 'Sudah tayang'];

    /** Nama kampanye UTM untuk melacak kunjungan dari postingan ini. */
    public function campaign(): string
    {
        return 'gbp-'.$this->id;
    }

    /** Link untuk tombol "Pelajari lebih lanjut" di postingan Google. */
    public function link(): string
    {
        $base = $this->url ?: rtrim(url('/'), '/').'/';

        return $base.(str_contains($base, '?') ? '&' : '?').'utm_source=google-maps&utm_medium=post&utm_campaign='.$this->campaign();
    }

    /** Aturan wajib: setiap artikel terbit punya postingan Google Maps. Buat yang belum ada (tanpa token AI). */
    public static function ensureArticles(): int
    {
        $n = 0;
        SeoPage::query()->published()->whereDoesntHave('mapsPost')->limit(30)->get()
            ->each(function (SeoPage $a) use (&$n) {
                $n += rescue(fn () => GbpWriter::fromArticle($a), null, false) ? 1 : 0;
            });

        return $n;
    }

    /** Halaman Google tempat pemilik mengelola profil (panel "Tambahkan pembaruan" muncul bila login dengan akun pemilik). */
    public static function manageUrl(): string
    {
        $brand = trim((string) Setting::get('brand_name', 'Mauku'));
        $q = $brand.(str_contains(mb_strtolower($brand), 'salon') ? '' : ' Salon & Spa').' '.Setting::get('city', 'Bekasi');

        return 'https://www.google.com/search?q='.rawurlencode(trim($q));
    }

    public function imageUrl(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }

    /** Sudah ada postingan dalam 7 hari terakhir? (Google menyarankan minimal 1 per minggu) */
    public static function postedThisWeek(): bool
    {
        return static::query()->where('status', 'posted')->where('posted_at', '>=', now()->subDays(7))->exists();
    }

    protected static function booted(): void
    {
        static::saving(function (GbpPost $p) {
            if ($p->status === 'posted' && ! $p->posted_at) {
                $p->posted_at = now();
            }
            if ($p->status === 'draft') {
                $p->posted_at = null;
            }
        });
    }
}
