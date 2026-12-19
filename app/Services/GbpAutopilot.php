<?php

namespace App\Services;

use App\Models\GbpPost;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Jadwal postingan Google Maps otomatis (pengganti cron, dari middleware AiWeeklyReport).
 * Pada hari & jam yang diatur: AI tulis + buat foto, lalu langsung tayang di Google (bila tersambung & diizinkan)
 * atau jadi draft untuk direview. Tanpa laporan WA: status (Siap direview / Sudah tayang + oleh siapa) tercatat di menu.
 */
class GbpAutopilot
{
    public static function config(): array
    {
        return [
            'on' => (bool) Setting::get('gbp_auto_on', false),
            'days' => array_map('intval', (array) (Setting::get('gbp_auto_days') ?: [2, 5])),
            'time' => (string) (Setting::get('gbp_auto_time') ?: '10:00'),
            'publish' => (bool) Setting::get('gbp_auto_publish', true),
        ];
    }

    public static function nextRun(): ?Carbon
    {
        $c = self::config();
        if (! $c['on'] || ! $c['days']) {
            return null;
        }
        [$h, $m] = array_map('intval', explode(':', $c['time']) + [0, 0]);
        $now = now('Asia/Jakarta');
        $doneToday = Setting::get('gbp_auto_last') === $now->toDateString();
        for ($i = 0; $i < 8; $i++) {
            $d = $now->copy()->startOfDay()->addDays($i)->setTime($h, $m);
            if (in_array($d->dayOfWeekIso, $c['days'], true) && ! ($i === 0 && $doneToday)) {
                return $d->lt($now) ? $now : $d;
            }
        }

        return null;
    }

    public static function maybeRun(): void
    {
        $c = self::config();
        if (! $c['on'] || ! SeoWriter::enabled()) {
            return;
        }
        $now = now('Asia/Jakarta');
        [$h, $m] = array_map('intval', explode(':', $c['time']) + [0, 0]);
        if (! in_array($now->dayOfWeekIso, $c['days'], true) || $now->lt($now->copy()->setTime($h, $m))
            || Setting::get('gbp_auto_last') === $now->toDateString()) {
            return;
        }
        if (! Cache::add('gbp_auto_lock', 1, 900)) {
            return;
        }
        Setting::putMany(['gbp_auto_last' => $now->toDateString()]); // sekali per hari, walau gagal
        @set_time_limit(300);
        $r = self::runOne($c['publish']); // tanpa WA: laporan kerja ke Grup Tim AI
        AgentTeam::post('konten', 'Postingan Google Maps otomatis: '.(! empty($r['waiting']) ? 'menunggu review Bapak' : ($r['live'] ?? false ? '**tayang di Google**' : 'draft'))
            .(($r['error'] ?? null) ? ' (gagal tayang: '.Str::limit($r['error'], 120).')' : '').'. "'.($r['text'] ?? '').'"', 'work');
    }

    /** Buat 1 postingan; tayangkan langsung bila diizinkan & Google tersambung. */
    public static function runOne(bool $publish): array
    {
        try {
            GbpPost::ensureArticles();
            // Hemat token: dahulukan postingan dari artikel yang belum tayang; AI menulis baru hanya bila stok habis.
            $post = GbpPost::query()->whereNotNull('seo_page_id')->where('status', 'draft')->oldest()->first();
            $fromArticle = (bool) $post;
            if ($fromArticle && ! ($publish && GbpApi::connected())) {
                Setting::putMany(['gbp_auto_log' => now('Asia/Jakarta')->format('d M H.i').' · menunggu review: postingan dari artikel '.Str::limit($post->body, 50)]);

                return ['text' => Str::limit($post->body, 120), 'live' => false, 'error' => null, 'photo' => (bool) $post->image, 'waiting' => true, 'id' => $post->id];
            }
            $post ??= GbpWriter::auto();
            $live = false;
            $err = null;
            if ($publish && GbpApi::connected()) {
                try {
                    GbpApi::publish($post);
                    $live = true;
                } catch (Throwable $e) {
                    $err = $e->getMessage();
                    $post->update(['post_error' => Str::limit($err, 250)]);
                }
            }
            Setting::putMany(['gbp_auto_log' => now('Asia/Jakarta')->format('d M H.i').' · '.($live ? 'tayang di Google' : 'draft').': '.Str::limit($post->body, 60)]);

            return ['text' => Str::limit($post->body, 120), 'live' => $live, 'error' => $err, 'photo' => $fromArticle ? (bool) $post->image : GbpWriter::$imageError === null, 'id' => $post->id];
        } catch (Throwable $e) {
            Setting::putMany(['gbp_auto_log' => now('Asia/Jakarta')->format('d M H.i').' · gagal: '.mb_substr($e->getMessage(), 0, 150)]);
            Log::info('Jadwal postingan Google Maps gagal: '.$e->getMessage());

            return ['fail' => $e->getMessage()];
        }
    }
}
