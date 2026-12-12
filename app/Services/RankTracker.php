<?php

namespace App\Services;

use App\Models\RankCheck;
use App\Models\RankKeyword;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/** Cek posisi bisnis di Google Maps per kata kunci, lewat layanan resmi berbayar Serper.dev. */
class RankTracker
{
    public const DEFAULT_TEMPLATES = ['pijat panggilan', 'spa', 'pijat wanita', 'bekam', 'home care spa'];

    public static function enabled(): bool
    {
        return filled(Setting::get('serper_api_key'));
    }

    /** Nama di Google Maps yang dicocokkan (default: nama usaha). */
    public static function names(): array
    {
        $raw = (string) (Setting::get('rank_match_name') ?: Setting::get('brand_name', 'Mauku'));

        return array_values(array_filter(array_map(fn ($n) => mb_strtolower(trim($n)), explode(',', $raw))));
    }

    public static function check(RankKeyword $k): RankCheck
    {
        $key = (string) Setting::get('serper_api_key');
        if ($key === '') {
            throw new RuntimeException('Isi API key Serper dulu di Pengaturan › Pantau Google Maps.');
        }
        $body = ['q' => $k->searchText(), 'gl' => 'id', 'hl' => 'id'];
        if ($k->coords) {
            $body['ll'] = '@'.$k->coords.',14z';
        }
        $res = Http::timeout(40)->withHeaders(['X-API-KEY' => $key])->post('https://google.serper.dev/maps', $body);
        if (! $res->successful()) {
            throw new RuntimeException('Serper menolak ('.$res->status().'): '.mb_substr((string) $res->json('message', $res->body()), 0, 200));
        }
        $places = array_slice((array) $res->json('places', []), 0, 20);
        $names = self::names();
        $pos = null;
        $mine = null;
        foreach ($places as $i => $p) {
            $title = mb_strtolower((string) ($p['title'] ?? ''));
            foreach ($names as $n) {
                if ($n !== '' && str_contains($title, $n)) {
                    $pos = $i + 1;
                    $mine = $p;
                    break 2;
                }
            }
        }
        $top = array_map(fn ($p) => [
            'name' => mb_substr((string) ($p['title'] ?? ''), 0, 80),
            'rating' => isset($p['rating']) ? (float) $p['rating'] : null,
            'reviews' => isset($p['ratingCount']) ? (int) $p['ratingCount'] : null,
        ], array_slice($places, 0, 3));

        return $k->checks()->create([
            'position' => $pos,
            'rating' => isset($mine['rating']) ? (float) $mine['rating'] : null,
            'reviews' => isset($mine['ratingCount']) ? (int) $mine['ratingCount'] : null,
            'top' => $top,
            'checked_at' => now(),
        ]);
    }

    /** Cek semua kata kunci aktif. Kembalikan [berhasil, gagal, pesan gagal terakhir]. */
    public static function checkAll(): array
    {
        @set_time_limit(300);
        $ok = 0;
        $fail = 0;
        $err = null;
        foreach (RankKeyword::query()->where('active', true)->get() as $k) {
            try {
                self::check($k);
                $ok++;
            } catch (\Throwable $e) {
                $fail++;
                $err = $e->getMessage();
            }
        }

        return [$ok, $fail, $err];
    }

    /** Cek otomatis setiap Senin ≥ 07.00 WIB, dipicu kunjungan (pengganti cron). */
    public static function maybeRunWeekly(): void
    {
        if (! self::enabled() || Setting::get('rank_weekly') === false) {
            return;
        }
        $now = now('Asia/Jakarta');
        $weekStart = $now->copy()->startOfWeek(Carbon::MONDAY);
        if ($now->lt($weekStart->copy()->setTime(7, 0))) {
            return;
        }
        $key = 'rank_weekly_'.$weekStart->format('Y-m-d');
        if (Cache::get($key) || ! Cache::add($key.'_lock', 1, 900)) {
            return;
        }
        if (RankCheck::query()->where('checked_at', '>=', $weekStart->copy()->setTime(7, 0)->utc())->exists()) {
            Cache::put($key, 1, now()->addDays(8));

            return;
        }
        [$ok, $fail, $err] = self::checkAll();
        Cache::put($key, 1, now()->addDays(8));
        if ($fail) {
            Log::warning("Cek posisi Maps mingguan: {$fail} gagal. {$err}");
        }
    }
}
