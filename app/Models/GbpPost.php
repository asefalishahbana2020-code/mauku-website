<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Postingan Google Business Profile (Google Maps) yang disalin admin secara manual. */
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
    ];

    public const STATUSES = ['draft' => 'Belum diposting', 'posted' => 'Sudah diposting'];

    /** Nama kampanye UTM untuk melacak kunjungan dari postingan ini. */
    public function campaign(): string
    {
        return 'gbp-'.$this->id;
    }

    /** Link untuk tombol "Pelajari lebih lanjut" di postingan Google. */
    public function link(): string
    {
        return rtrim(url('/'), '/').'/?utm_source=google-maps&utm_medium=post&utm_campaign='.$this->campaign();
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
