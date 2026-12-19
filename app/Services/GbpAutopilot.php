<?php

namespace App\Services;

use App\Filament\Resources\GbpPosts\GbpPostResource;
use App\Models\GbpPost;
use App\Models\Setting;
use App\Services\CsWa\Sendwia;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Jadwal postingan Google Maps otomatis (pengganti cron, dari middleware AiWeeklyReport).
 * Pada hari & jam yang diatur: AI tulis + buat foto, lalu langsung tayang di Google (bila tersambung & diizinkan)
 * atau jadi draft untuk direview. Owner dikabari lewat WhatsApp.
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
        self::notify(self::runOne($c['publish']));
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

    private static function notify(array $d): void
    {
        $owner = Setting::get('erp_owner_wa');
        if (! $owner) {
            return;
        }
        $post = isset($d['id']) ? GbpPost::find($d['id']) : null;
        if (isset($d['fail'])) {
            $msg = 'Postingan Google Maps otomatis gagal dibuat: '.$d['fail'];
        } elseif ($d['live']) {
            $msg = "Postingan Google Maps hari ini sudah TAYANG:\n\"".$d['text'].'"';
        } elseif ($post && ! GbpApi::connected()) {
            // Selama API Google belum tersambung: kirim lengkap agar bisa langsung diposting dari HP
            $msg = 'Postingan Google Maps hari ini siap diposting dari HP. Teksnya di pesan berikut (tekan lama › Salin).'
                ."\n\nFoto: ".($post->imageUrl() ?: 'tidak ada')
                ."\nLink tombol \"Pelajari lebih lanjut\": ".$post->link()
                ."\n\nCara: Google Maps › Bisnis Anda › Tambahkan pembaruan › tempel teks, tambah foto, tombol Pelajari lebih lanjut + link › Posting."
                ."\nLalu tandai \"Sudah saya posting\" di admin: ".GbpPostResource::getUrl('index');
            $extra = $post->body;
        } else {
            $msg = "Postingan Google Maps hari ini siap direview:\n\"".$d['text'].'"'
                .($d['error'] ? "\nBelum terkirim ke Google: ".$d['error'] : '')
                ."\n\nBuka admin › Postingan Google Maps › Review.\n".GbpPostResource::getUrl('index');
        }
        try {
            Sendwia::sendText((string) $owner, $msg);
            if (isset($extra)) {
                Sendwia::sendText((string) $owner, $extra);
            }
        } catch (Throwable $e) {
            Log::info('Notifikasi postingan Google Maps ke Owner gagal: '.$e->getMessage());
        }
    }
}
