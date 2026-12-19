<?php

namespace App\Services;

use App\Filament\Resources\SeoKeywords\SeoKeywordResource;
use App\Models\SeoKeyword;
use App\Models\SeoPage;
use App\Models\Setting;
use App\Services\CsWa\Sendwia;
use App\Support\Funnel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Jadwal posting artikel otomatis (pengganti cron, dipanggil dari middleware AiWeeklyReport).
 * Pada hari & jam yang diatur user: pilih kata kunci (bergantian lokal ↔ edukasi), Gemini tulis + buat foto,
 * simpan draft (atau terbit otomatis bila diizinkan & nilai SEO ≥ 80), lalu kabari Owner lewat WhatsApp.
 */
class ArticleAutopilot
{
    public const DAYS = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'];

    public const MIXES = ['funnel' => 'Ikuti funnel lokal: TOFU 50% · MOFU 30% · BOFU 20%', 'lokal' => 'BOFU saja (niat booking)', 'edukasi' => 'TOFU saja (edukasi)'];

    /** Tahap funnel → jenis kata kunci. */
    public const STAGE_TYPE = ['tofu' => 'edukasi', 'mofu' => 'banding', 'bofu' => 'lokal'];

    public const MIN_SCORE = 80;

    public static function config(): array
    {
        return [
            'on' => (bool) Setting::get('art_auto_on', false),
            'days' => array_map('intval', (array) (Setting::get('art_auto_days') ?: array_keys(self::DAYS))),
            'time' => (string) (Setting::get('art_auto_time') ?: '09:00'),
            'per_day' => max(1, min(3, (int) (Setting::get('art_auto_per_day') ?: 1))),
            'mix' => in_array($m = (string) Setting::get('art_auto_mix'), ['lokal', 'edukasi'], true) ? $m : 'funnel', // 'seling' lama = funnel
            'publish' => (bool) Setting::get('art_auto_publish', false),
        ];
    }

    /** Waktu jalan berikutnya (WIB), atau null bila jadwal mati. */
    public static function nextRun(): ?Carbon
    {
        $c = self::config();
        if (! $c['on'] || ! $c['days']) {
            return null;
        }
        [$h, $m] = array_map('intval', explode(':', $c['time']) + [0, 0]);
        $now = now('Asia/Jakarta');
        $doneToday = Setting::get('art_auto_last') === $now->toDateString();
        for ($i = 0; $i < 8; $i++) {
            $d = $now->copy()->startOfDay()->addDays($i)->setTime($h, $m);
            if (in_array($d->dayOfWeekIso, $c['days'], true) && ! ($i === 0 && $doneToday)) {
                return $d->lt($now) ? $now : $d;
            }
        }

        return null;
    }

    public static function nextType(): string
    {
        $mix = self::config()['mix'];
        if ($mix !== 'funnel') {
            return $mix;
        }

        // Tahap yang paling kurang dibanding porsi ideal (artikel 30 hari terakhir).
        return self::STAGE_TYPE[Funnel::neediest(Funnel::mix()['detail']['artikel'])];
    }

    /** Label giliran berikutnya, mis. "TOFU · edukasi". */
    public static function nextLabel(): string
    {
        $t = self::nextType();

        return strtoupper((string) array_search($t, self::STAGE_TYPE, true)).' · '.$t;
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
            || Setting::get('art_auto_last') === $now->toDateString()) {
            return;
        }
        if (! Cache::add('art_auto_lock', 1, 900)) {
            return;
        }
        Setting::putMany(['art_auto_last' => $now->toDateString()]); // sekali per hari, walau gagal
        @set_time_limit(600);
        $done = [];
        for ($i = 0; $i < $c['per_day']; $i++) {
            $done[] = self::runOne($c['publish']);
        }
        self::notify(array_filter($done));
    }

    /** Tulis 1 artikel sesuai giliran. Return ringkasan untuk notifikasi. */
    public static function runOne(bool $publish = false): ?array
    {
        $type = self::nextType();
        try {
            $kw = self::pick($type) ?? self::refill($type)
                ?? collect(self::STAGE_TYPE)->reject(fn ($t) => $t === $type)->map(fn ($t) => self::pick($t))->filter()->first();
            if (! $kw) {
                throw new \RuntimeException('Tidak ada kata kunci tersisa.');
            }
            $edu = $kw->intent === 'info';
            $stage = Funnel::ofIntent($kw->intent);
            $page = SeoWriter::write($kw->branch, (string) ($kw->area ?: $kw->branch), $kw->keyword, [],
                $kw->h1_idea ? 'Ide judul H1: '.$kw->h1_idea.'.' : '', false, null, $edu, $stage);
            $score = null;
            try {
                $score = SeoOptimizer::analyzeArea($page)['score'];
            } catch (Throwable) {
            }
            $live = $publish && $score !== null && $score >= self::MIN_SCORE;
            if ($live) {
                $page->update(['status' => 'published']);
            }
            Setting::putMany(['art_auto_last_type' => self::STAGE_TYPE[$stage],
                'art_auto_log' => now('Asia/Jakarta')->format('d M H.i').' · '.strtoupper($stage).' · '.($live ? 'terbit' : 'draft').': '.$page->h1]);

            return ['h1' => $page->h1, 'url' => $page->url(), 'live' => $live, 'score' => $score, 'edu' => $edu, 'stage' => $stage, 'photo' => SeoWriter::$imageError === null];
        } catch (Throwable $e) {
            Setting::putMany(['art_auto_log' => now('Asia/Jakarta')->format('d M H.i').' · gagal: '.mb_substr($e->getMessage(), 0, 150)]);
            Log::info('Jadwal artikel gagal: '.$e->getMessage());

            return ['error' => $e->getMessage()];
        }
    }

    /** Kata kunci berikutnya tanpa artikel: prioritas tertinggi, lalu volume terbesar. */
    public static function pick(string $type): ?SeoKeyword
    {
        $taken = SeoPage::query()->pluck('keyword')->map(fn ($k) => mb_strtolower($k))->all();

        return SeoKeyword::query()->whereNotIn('keyword', $taken)
            ->when($type === 'edukasi', fn ($q) => $q->where('intent', 'info'))
            ->when($type === 'banding', fn ($q) => $q->where('intent', 'banding'))
            ->when($type === 'lokal', fn ($q) => $q->where(fn ($w) => $w->whereNull('intent')->orWhereNotIn('intent', ['info', 'banding'])))
            ->orderByRaw("CASE priority WHEN 'tinggi' THEN 0 WHEN 'sedang' THEN 1 ELSE 2 END")->orderByDesc('volume')->first();
    }

    /** Antrian habis: Gemini riset kata kunci baru sendiri, lalu ambil yang teratas. */
    public static function refill(string $type): ?SeoKeyword
    {
        $branch = (string) (SeoKeyword::query()->latest('id')->value('branch') ?: Setting::get('city') ?: 'Bekasi');
        $focus = $type === 'banding' ? 'kata kunci MEMBANDINGKAN/MEMILIH (intent "banding"), mis. "salon terbaik di '.$branch.'", "rekomendasi spa '.$branch.'", "creambath atau hair spa"' : '';
        foreach (SeoWriter::keywords($branch, $branch, $focus, 10, $type === 'edukasi' ? 'edukasi' : 'lokal') as $r) {
            if (SeoKeyword::query()->where('keyword', $r['keyword'])->exists()) {
                continue;
            }
            SeoKeyword::create([
                'keyword' => $r['keyword'], 'branch' => $branch, 'area' => $type === 'edukasi' ? null : $branch,
                'intent' => $type === 'edukasi' ? 'info' : ($type === 'banding' ? 'banding' : (array_key_exists($r['intent'], SeoKeyword::INTENTS) && $r['intent'] !== 'info' ? $r['intent'] : 'booking')),
                'priority' => $r['priority'], 'difficulty' => $r['difficulty'] ?? null, 'reason' => $r['reason'] ?: null,
                'h1_idea' => ($r['h1'] ?? '') ?: null, 'ai_found' => true, 'volume' => $r['volume'] ?? null, 'volume_ai' => true,
            ]);
        }

        return self::pick($type);
    }

    private static function notify(array $done): void
    {
        $owner = Setting::get('erp_owner_wa');
        if (! $owner || ! $done) {
            return;
        }
        $lines = collect($done)->map(fn ($d) => isset($d['error']) ? '• Gagal: '.$d['error']
            : '• ['.strtoupper($d['stage'] ?? ($d['edu'] ? 'tofu' : 'bofu')).'] '.$d['h1'].' – '.($d['live'] ? 'sudah TERBIT' : 'draft, nilai SEO '.($d['score'] ?? '-')).($d['live'] ? "\n  ".$d['url'] : ''))->implode("\n");
        $review = collect($done)->contains(fn ($d) => empty($d['error']) && ! $d['live']);
        try {
            Sendwia::sendText((string) $owner, "Artikel otomatis Mauku hari ini:\n".$lines
                .($review ? "\n\nSiap direview: buka admin › Target kata kunci › tombol Review.\n".SeoKeywordResource::getUrl('index') : ''));
        } catch (Throwable $e) {
            Log::info('Notifikasi artikel ke Owner gagal: '.$e->getMessage());
        }
    }
}
