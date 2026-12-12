<?php

namespace App\Services;

use App\Models\RankCheck;
use App\Models\RankKeyword;

/** Pantau posisi di Google Maps secara manual (gratis): admin membuka pencarian lalu mencatat urutan Mauku. */
class RankTracker
{
    public const DEFAULT_TEMPLATES = ['pijat panggilan', 'spa', 'pijat wanita', 'bekam', 'home care spa'];

    /** Link pencarian Google Maps untuk dibuka admin. */
    public static function mapsUrl(RankKeyword $k): string
    {
        return 'https://www.google.com/maps/search/'.rawurlencode($k->searchText())
            .($k->coords ? '/@'.$k->coords.',14z' : '');
    }

    /** Sudah ada catatan posisi dalam 7 hari terakhir? */
    public static function checkedThisWeek(): bool
    {
        return ! RankKeyword::query()->where('active', true)->exists()
            || RankCheck::query()->where('checked_at', '>=', now()->subDays(7))->exists();
    }
}
