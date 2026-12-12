<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Kata kunci yang dipantau posisinya di Google Maps. */
class RankKeyword extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['active' => 'boolean'];

    public function checks(): HasMany
    {
        return $this->hasMany(RankCheck::class)->latest('checked_at');
    }

    public function latestCheck(): HasOne
    {
        return $this->hasOne(RankCheck::class)->latestOfMany('checked_at');
    }

    /** Hasil cek sebelum yang terakhir (untuk naik/turun). */
    public function previousCheck(): ?RankCheck
    {
        return $this->checks()->skip(1)->first();
    }

    /** Kalimat yang dicari di Google Maps. */
    public function searchText(): string
    {
        $kw = trim($this->keyword);

        return $this->area && ! str_contains(mb_strtolower($kw), mb_strtolower($this->area)) ? $kw.' '.$this->area : $kw;
    }

    protected static function booted(): void
    {
        static::saving(function (RankKeyword $k) {
            $k->keyword = mb_strtolower(trim(preg_replace('/\s+/', ' ', $k->keyword)));
            if (filled($k->coords) && preg_match('/(-?\d{1,2}\.\d+)\s*,\s*(-?\d{1,3}\.\d+)/', $k->coords, $m)) {
                $k->coords = round((float) $m[1], 6).','.round((float) $m[2], 6);
            } else {
                $k->coords = null;
            }
        });
    }
}
