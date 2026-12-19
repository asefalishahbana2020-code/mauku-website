<?php

namespace App\Services;

use App\Models\AiReport;
use App\Models\Setting;
use App\Models\Visit;
use App\Support\Funnel;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Analis iklan AI mingguan (DeepSeek atau Gemini).
 * Hanya angka statistik yang dikirim ke AI: tanpa IP, tanpa nomor HP, tanpa data pribadi pengunjung.
 */
class AiAnalyst
{
    public const PROVIDERS = ['deepseek' => 'DeepSeek', 'gemini' => 'Google Gemini'];

    public const DEFAULT_MODELS = ['deepseek' => 'deepseek-chat', 'gemini' => 'gemini-3.5-flash-lite'];

    public static function enabled(): bool
    {
        return filled(Setting::get('ai_api_key')) && array_key_exists((string) Setting::get('ai_provider'), self::PROVIDERS);
    }

    public static function provider(): string
    {
        $p = (string) Setting::get('ai_provider');

        return array_key_exists($p, self::PROVIDERS) ? $p : 'deepseek';
    }

    public static function model(): string
    {
        return trim((string) Setting::get('ai_model')) ?: self::DEFAULT_MODELS[self::provider()];
    }

    /** Laporan otomatis setiap Senin mulai 07.00 WIB (dipicu kunjungan pertama setelah jam itu). */
    public static function maybeRunWeekly(): void
    {
        if (! self::enabled() || Setting::get('ai_weekly') === false) {
            return;
        }
        $now = now('Asia/Jakarta');
        $weekStart = $now->copy()->startOfWeek(Carbon::MONDAY);
        if ($now->lt($weekStart->copy()->setTime(7, 0))) {
            return;
        }
        $key = 'ai_weekly_'.$weekStart->format('Y-m-d');
        if (Cache::get($key)) {
            return;
        }
        $end = $weekStart->copy()->subDay();
        if (AiReport::query()->where('is_auto', true)->whereDate('period_end', $end->toDateString())->exists()) {
            Cache::put($key, 1, now()->addDays(8));

            return;
        }
        if (! Cache::add($key.'_lock', 1, 600)) {
            return;
        }
        try {
            self::generate($end->copy()->subDays(6), $end, true);
            Cache::put($key, 1, now()->addDays(8));
        } catch (\Throwable $e) {
            Log::warning('Laporan AI mingguan gagal: '.$e->getMessage());
        }
    }

    /** Buat laporan untuk periode (tanggal WIB, inklusif). */
    public static function generate(Carbon $from, Carbon $to, bool $auto = false): AiReport
    {
        @set_time_limit(180);
        $stats = self::stats($from, $to);
        $text = self::ask(self::prompt(), json_encode($stats, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        return AiReport::create([
            'period_start' => $from->toDateString(), 'period_end' => $to->toDateString(),
            'provider' => self::provider(), 'model' => self::model(),
            'content' => $text, 'stats' => $stats, 'is_auto' => $auto,
        ]);
    }

    private static function prompt(): string
    {
        $brand = Setting::get('brand_name', 'Mauku Salon & Spa');
        $area = Setting::get('home_care_area', 'Bekasi');
        $goal = rescue(fn () => Funnel::aiGoal(), '', false);

        return <<<TXT
{$goal}

Anda adalah analis iklan digital senior untuk {$brand}, salon & spa wanita dan anak di Bekasi (layanan di store dan home care, gratis transport area {$area}). Target pelanggan: wanita (ibu muda, ibu hamil/baru melahirkan, wanita karyawan, ibu dengan anak); semua saran iklan & konten harus menyasar wanita. Konversi utama website: klik tombol WhatsApp (chat). Booking ditandai manual oleh admin dari chat tersebut.

Anda menerima data JSON statistik website satu periode, dibandingkan dengan periode sebelumnya dan periode yang sama tahun lalu. Tulis laporan mingguan untuk pemilik usaha (bukan orang teknis) dalam Bahasa Indonesia yang singkat, jelas, dan langsung bisa dikerjakan. Panggil pembaca "Bapak".

Format (Markdown, wajib urut, tanpa pembuka/penutup basa-basi):
## Target bulan ini
Untuk tiap target di data funnel (satuan per bulan): aktual/target, proyeksi akhir bulan, dan status (tercapai / di jalur / tertinggal). Sebut notifikasi aktivitas yang tertinggal.
## Ringkasan
2–3 kalimat: kunjungan, chat WhatsApp, booking, nilai booking, dibanding minggu lalu (sebut angka dan persen).
## Yang berjalan baik
Maksimal 3 poin, masing-masing dengan angka.
## Yang perlu diperbaiki
Maksimal 3 poin, masing-masing dengan angka dan kemungkinan penyebab.
## Rekomendasi minggu ini
3–5 tindakan konkret, urut dari yang paling membantu target bulan ini tercapai (dahulukan target yang tertinggal; sebut kekurangan dan berapa per minggu yang dibutuhkan). Contoh jenis tindakan: pindahkan budget antar kampanye/sumber, matikan atau perbaiki iklan/materi yang boros, ubah jadwal iklan sesuai jam ramai chat, fokuskan target lokasi, perbaiki bagian halaman yang jarang dilihat, blokir IP mencurigakan, tindak lanjuti chat yang belum booking, lanjutkan KOL yang balik modal dan hentikan yang tidak (jika ada data KOL).
Jika ada data biaya iklan: di Ringkasan sebut total biaya iklan, biaya per chat, biaya per booking, dan ROAS (omzet ÷ biaya); di Rekomendasi sebut kampanye yang layak dinaikkan anggarannya dan yang sebaiknya dijeda, dengan angkanya.
## Catatan data
1–2 kalimat tentang keterbatasan data (mis. sampel kecil, booking belum ditandai, nama kampanye "(tanpa nama)" karena UTM belum dipasang).

Aturan: hanya gunakan angka yang ada di data, jangan mengarang. Jika data terlalu sedikit (mis. kunjungan < 30), katakan terus terang dan beri rekomendasi dasar (pasang UTM, isi ID tracking, tandai booking). Jangan menyebut data teknis seperti nama field JSON. Maksimal sekitar 450 kata.
TXT;
    }

    /** Panggil penyedia AI yang dipilih. */
    private static function ask(string $system, string $data): string
    {
        return self::complete($system, "Data periode ini (JSON):\n".$data);
    }

    /**
     * Permintaan HTTP ke penyedia AI: bila server AI sedang ramai / batas per menit (429, 500, 502, 503, 504),
     * tunggu sebentar lalu coba lagi (maks. 2x ulang) sebelum menyerah.
     */
    public static function http(int $timeout): PendingRequest
    {
        return Http::timeout($timeout)->retry(3, fn (int $attempt) => $attempt * 4000,
            fn ($e) => $e instanceof RequestException && in_array($e->response->status(), [429, 500, 502, 503, 504], true), throw: false);
    }

    /** Kirim satu permintaan teks ke penyedia AI yang dipilih di pengaturan. */
    public static function complete(string $system, string $user, float $temperature = 0.4): string
    {
        $key = trim((string) Setting::get('ai_api_key')); // spasi / baris baru ikut tersalin = 401
        $model = self::model();

        if (self::provider() === 'gemini') {
            $res = self::http(120)->withHeaders(['x-goog-api-key' => $key])
                ->post('https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode($model).':generateContent', [
                    'systemInstruction' => ['parts' => [['text' => $system]]],
                    'contents' => [['role' => 'user', 'parts' => [['text' => $user]]]],
                    'generationConfig' => ['temperature' => $temperature, 'maxOutputTokens' => 4096],
                ]);
            if (! $res->successful()) {
                throw new RuntimeException('Gemini menolak ('.$res->status().'): '.mb_substr((string) $res->json('error.message', $res->body()), 0, 300));
            }
            $text = collect($res->json('candidates.0.content.parts', []))->pluck('text')->implode('');
        } else {
            $res = self::http(120)->withToken($key)->post('https://api.deepseek.com/chat/completions', [
                'model' => $model,
                'messages' => [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $user]],
                'temperature' => $temperature,
                'max_tokens' => 4000,
            ]);
            if (! $res->successful()) {
                throw new RuntimeException('DeepSeek menolak ('.$res->status().'): '.mb_substr((string) $res->json('error.message', $res->body()), 0, 300));
            }
            $text = (string) $res->json('choices.0.message.content');
        }

        $text = trim($text);
        if ($text === '') {
            throw new RuntimeException('AI tidak memberi jawaban. Coba lagi beberapa saat lagi.');
        }

        return $text;
    }

    /** Statistik ringkas (tanpa data pribadi). */
    public static function stats(Carbon $from, Carbon $to): array
    {
        $len = $from->diffInDays($to) + 1;
        $range = fn (Carbon $a, Carbon $b) => Visit::query()->whereBetween('created_at', [$a->copy()->startOfDay(), $b->copy()->endOfDay()]);
        $agg = 'COUNT(*) AS kunjungan, SUM(CASE WHEN wa_click = 1 THEN 1 ELSE 0 END) AS chat_wa,
            SUM(CASE WHEN booked_at IS NOT NULL THEN 1 ELSE 0 END) AS booking, SUM(COALESCE(booked_value, 0)) AS nilai_booking_rp,
            SUM(CASE WHEN scroll >= 50 AND engaged_sec >= 30 THEN 1 ELSE 0 END) AS kunjungan_berkualitas,
            SUM(CASE WHEN scroll < 25 AND engaged_sec < 10 THEN 1 ELSE 0 END) AS bounce,
            ROUND(AVG(engaged_sec)) AS rata2_detik_aktif, ROUND(AVG(scroll)) AS rata2_gulir_persen';
        $total = fn ($q) => collect((array) $q->selectRaw($agg)->first()?->getAttributes())->map(fn ($v) => (int) $v)->all();
        $by = function (string $col, int $limit = 10) use ($range, $from, $to, $agg) {
            $q = $range($from, $to);
            if ($col === 'channel') {
                $q->selectRaw('channel, '.$agg)->groupBy('channel');
            } else {
                $q->where(fn ($w) => $w->whereIn('channel', ['google-ads', 'meta-ads', 'tiktok-ads', 'campaign'])->orWhereNotNull($col))
                    ->selectRaw('channel, '.$col.' AS k, '.$agg)->groupBy('channel', $col);
            }

            return $q->orderByDesc('kunjungan')->limit($limit)->get()->map(function ($r) use ($col) {
                $a = collect($r->getAttributes())->except(['k', 'channel'])->map(fn ($v) => (int) $v)->all();
                $src = Visit::CHANNELS[$r->channel] ?? $r->channel;

                return $col === 'channel' ? ['sumber' => $src] + $a : ['sumber' => $src, 'nama' => $r->k ?: '(tanpa nama)'] + $a;
            })->all();
        };

        $hours = $range($from, $to)->where('wa_click', true)->get(['wa_at', 'created_at'])
            ->countBy(fn ($v) => ($v->wa_at ?? $v->created_at)->timezone('Asia/Jakarta')->format('G'))->sortKeys()->all();
        $loc = $range($from, $to)->selectRaw("COALESCE(city, region, 'Tidak diketahui') AS k, COUNT(*) AS kunjungan, SUM(CASE WHEN wa_click = 1 THEN 1 ELSE 0 END) AS chat_wa")
            ->groupBy(DB::raw("COALESCE(city, region, 'Tidak diketahui')"))->orderByDesc('kunjungan')->limit(8)->get()
            ->map(fn ($r) => ['lokasi' => $r->k, 'kunjungan' => (int) $r->kunjungan, 'chat_wa' => (int) $r->chat_wa])->all();
        $sections = [];
        foreach (['care' => 'Home care & store', 'services' => 'Layanan', 'gallery' => 'Galeri', 'booking' => 'Ajakan booking', 'faq' => 'FAQ', 'reviews' => 'Ulasan', 'location' => 'Lokasi'] as $k => $l) {
            $sections[$l] = $range($from, $to)->where('sections', 'like', '%'.$k.'%')->count();
        }
        $suspicious = $range($from, $to)->whereIn('channel', ['google-ads', 'meta-ads', 'tiktok-ads'])->whereNotNull('ip')
            ->selectRaw('ip')->groupBy('ip')->havingRaw('COUNT(*) >= 3 AND SUM(CASE WHEN wa_click = 1 THEN 1 ELSE 0 END) = 0')->get()->count();
        $open = Visit::query()->where('wa_click', true)->whereNull('booked_at')->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->count();

        return [
            'periode' => $from->translatedFormat('d M Y').' – '.$to->translatedFormat('d M Y'),
            'total' => $total($range($from, $to)),
            'periode_sebelumnya' => $total($range($from->copy()->subDays($len), $from->copy()->subDay())),
            'periode_sama_tahun_lalu' => $total($range($from->copy()->subYear(), $to->copy()->subYear())),
            'per_sumber' => $by('channel'),
            'per_kampanye' => $by('utm_campaign'),
            'per_adset_atau_kata_kunci' => $by('utm_term', 8),
            'per_iklan_materi' => $by('utm_content', 8),
            'perangkat_hp_persen' => ($t = $range($from, $to)->count()) ? round($range($from, $to)->where('is_mobile', true)->count() / $t * 100) : 0,
            'lokasi_perkiraan' => $loc,
            'jam_chat_wa' => $hours,
            'bagian_halaman_dilihat_kunjungan' => $sections,
            'chat_belum_ditandai_booking' => $open,
            'jumlah_ip_mencurigakan' => $suspicious,
            'biaya_iklan' => rescue(function () use ($from, $to) {
                $s = AdSpendSync::summary($from, $to);

                return $s['platforms'] ? ['per_platform' => $s['platforms'], 'per_kampanye' => array_slice($s['campaigns'], 0, 10)] : 'belum disambungkan';
            }, 'belum disambungkan', false),
            'funnel_akuisisi_lokal' => rescue(fn () => Funnel::summary(), [], false),
            'bukti_sosial_trust_building' => rescue(fn () => TrustBuild::summary(), [], false),
            'posting_kol_periode_ini' => rescue(fn () => KolStats::summary($from, $to), [], false),
        ];
    }
}
