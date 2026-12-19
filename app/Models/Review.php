<?php

namespace App\Models;

use App\Models\Concerns\Sortable;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    use Sortable;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'rating' => 'integer', 'published_at' => 'datetime'];

    /** Nama publik disingkat: "Rina Sari Dewi" → "Rina S." (UU PDP: cukup nama depan + inisial). */
    public static function shortName(string $name): string
    {
        $p = preg_split('/\s+/', trim($name)) ?: [];
        $first = mb_convert_case(mb_substr($p[0] ?? 'Pelanggan', 0, 20), MB_CASE_TITLE);

        return isset($p[1]) && $p[1] !== '' ? $first.' '.mb_strtoupper(mb_substr($p[1], 0, 1)).'.' : $first;
    }
}
