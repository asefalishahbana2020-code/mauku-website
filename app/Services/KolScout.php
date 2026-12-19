<?php

namespace App\Services;

use App\Models\Kol;
use App\Models\Setting;
use App\Support\Funnel;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Cari KOL & media lokal memakai Gemini + Google Search (grounding),
 * supaya akun yang muncul benar-benar ada dan bersumber.
 */
class KolScout
{
    public static function key(): ?string
    {
        $own = trim((string) Setting::get('ai_gemini_key'));
        if ($own !== '') {
            return $own;
        }

        return AiAnalyst::provider() === 'gemini' && filled(Setting::get('ai_api_key')) ? trim((string) Setting::get('ai_api_key')) : null;
    }

    public static function enabled(): bool
    {
        return self::key() !== null;
    }

    public static function model(): string
    {
        $m = AiAnalyst::provider() === 'gemini' ? trim((string) Setting::get('ai_model')) : '';

        return $m !== '' && str_starts_with($m, 'gemini') ? $m : 'gemini-3.5-flash-lite';
    }

    /**
     * @param  array<string>  $kinds
     * @return array{added:int, skipped:int, sources:int}
     */
    public static function search(string $branch, array $kinds, string $area = '', int $count = 8, string $extra = ''): array
    {
        $key = self::key() ?? throw new RuntimeException('Isi token Gemini dulu di Pengaturan › WhatsApp & AI › Token AI.');
        @set_time_limit(180);

        $kindLabels = collect($kinds)->map(fn ($k) => Kol::KINDS[$k] ?? $k)->implode(', ');
        $known = Kol::query()->where('branch', $branch)->get(['name', 'handle'])
            ->map(fn ($k) => $k->handle ?: $k->name)->filter()->take(80)->implode(', ');
        $place = trim($area) !== '' ? trim($area).', '.$branch : $branch;
        $tags = '#'.implode(' #', KolHashtags::flat($branch, $area, 24));

        $goal = rescue(fn () => Funnel::aiGoal(true), '', false);
        $prompt = <<<P
{$goal}
Kamu ahli strategi influencer marketing senior (10+ tahun menangani brand kecantikan & wellness lokal di Indonesia) yang bekerja untuk Mauku Salon & Spa cabang {$branch} (spa & pijat khusus wanita dan anak, bisa datang ke store atau dipanggil ke rumah/home care, transport gratis se-{$branch}).
Cari dengan Google Search: {$count} KOL/kreator atau media yang BERDOMISILI dan audiensnya di {$place}, tipe: {$kindLabels}.
Metode riset: telusuri postingan terpopuler di hashtag daerah berikut (Instagram/TikTok), ambil akun yang postingannya ramai (views, like, komentar tinggi): {$tags}
Utamakan kreator nano–mini–menengah (5 ribu–100 ribu pengikut), audiens wanita, aktif 6 bulan terakhir, pernah membuat konten review (visit atau datang ke rumah). Untuk media: akun info/berita kota di Instagram/TikTok/Facebook (mis. pola @info{kota}, @{kota}.terkini, @{kota}keren), portal berita lokal, grup komunitas perumahan; ini dipakai untuk paid promote (repost konten).
{$extra}
ATURAN KERAS:
- Hanya akun/media yang benar-benar muncul di hasil pencarian. Jangan mengarang nama, handle, atau angka.
- JANGAN masukkan akun usaha/brand: salon, spa, pijat/massage, refleksi, klinik kecantikan, barbershop, home service pijat, toko, atau akun resmi bisnis lain (itu pesaing, bukan KOL). Hanya akun ORANG (kreator perorangan) atau media/akun info/komunitas.
- WAJIB: hanya akun yang mencantumkan nomor WhatsApp/HP kerja sama secara PUBLIK di bio/profil/website (mis. "WA 0812…", "endorse: 0857…", tombol WhatsApp). Akun tanpa nomor JANGAN dimasukkan. Jangan mengarang nomor.
- "followers" WAJIB diisi: angka dari hasil pencarian; bila tidak ada angka pasti, beri perkiraan terbaik dan tulis "followers" di "estimated".
- "rate" WAJIB diisi: perkiraan rate pasar lokal 1 paket (visit + 1 reels/video + story) dalam rupiah untuk ukuran akun itu; tulis "rate" di "estimated" kecuali ratecard resmi tertulis publik.
- Jangan masukkan yang sudah ada di daftar ini: {$known}
Jawab HANYA dengan blok ```json berisi array objek:
{"name": "...", "handle": "@... atau null", "platform": "instagram|tiktok|youtube|facebook|media|komunitas", "kind": "review|ibu|karyawan|beauty|lifestyle|info|media|komunitas", "url": "link profil/website atau null", "followers": angka atau null, "wa": "nomor WhatsApp di bio", "rate": angka rupiah, "estimated": ["nama field yang perkiraan"], "area": "kecamatan/area domisili atau null", "found_via": "hashtag/kata kunci tempat ditemukan atau null", "reason": "1-2 kalimat tajam ala marketer: kenapa audiensnya pas untuk Mauku + ide angle konten yang paling menjual (mis. me-time ibu baru melahirkan, pijat anak rewel, home care praktis)", "source_url": "link sumber temuan", "is_business": true jika akun usaha/brand/pesaing, selain itu false}
P;

        $res = AiAnalyst::http(150)->withHeaders(['x-goog-api-key' => $key])
            ->post('https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode(self::model()).':generateContent', [
                'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                'tools' => [['google_search' => new \stdClass]],
                'generationConfig' => ['temperature' => 0.2],
            ]);
        if (! $res->successful()) {
            throw new RuntimeException('Gemini menolak ('.$res->status().'): '.mb_substr((string) $res->json('error.message', $res->body()), 0, 300));
        }
        $text = collect($res->json('candidates.0.content.parts', []))->pluck('text')->implode('');
        $sources = collect($res->json('candidates.0.groundingMetadata.groundingChunks', []))->pluck('web.uri')->filter()->values();

        $items = self::parse($text);
        if (! $items) {
            throw new RuntimeException('AI belum menemukan hasil yang bisa dipakai. Coba ubah area atau tipe, lalu cari lagi.');
        }

        $added = $skipped = $business = $noWa = 0;
        foreach (array_slice($items, 0, 25) as $it) {
            $name = trim((string) ($it['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $handle = self::cleanHandle($it['handle'] ?? null);
            $url = self::cleanUrl($it['url'] ?? null);
            $kind = array_key_exists($it['kind'] ?? '', Kol::KINDS) ? $it['kind'] : ($kinds[0] ?? 'lifestyle');
            if (($it['is_business'] ?? false) === true || self::looksLikeBusiness($name, $handle, $kind)) {
                $business++;

                continue; // akun salon / spa / pijat = pesaing, bukan KOL
            }
            $wa = Kol::normalizeWa($it['wa'] ?? null);
            if (! $wa) {
                $noWa++;

                continue; // tanpa nomor WA aktif yang valid = tidak dimasukkan
            }
            $dupe = Kol::query()->where('branch', $branch)->where(function ($q) use ($name, $handle, $url) {
                $q->whereRaw('LOWER(name) = ?', [mb_strtolower($name)]);
                if ($handle) {
                    $q->orWhereRaw('LOWER(handle) = ?', [mb_strtolower($handle)]);
                }
                if ($url) {
                    $q->orWhere('url', $url);
                }
            })->exists();
            if ($dupe) {
                $skipped++;

                continue;
            }
            $platform = array_key_exists($it['platform'] ?? '', Kol::PLATFORMS) ? $it['platform'] : 'instagram';
            Kol::create([
                'branch' => $branch,
                'name' => Str::limit($name, 115, ''),
                'handle' => $handle,
                'platform' => $platform,
                'kind' => $kind,
                'url' => $url,
                'followers' => is_numeric($it['followers'] ?? null) ? (int) $it['followers'] : null,
                'contact' => $wa,
                'rate' => is_numeric($it['rate'] ?? null) && $it['rate'] > 0 && $it['rate'] < 100_000_000 ? (int) $it['rate'] : null,
                'ai_estimated' => self::estList($it, ['followers', 'rate']),
                'area' => ($a = trim((string) ($it['area'] ?? ''))) !== '' && strtolower($a) !== 'null' ? Str::limit($a, 78, '') : null,
                'found_via' => ($f = trim((string) ($it['found_via'] ?? ''))) !== '' && strtolower($f) !== 'null' ? Str::limit($f, 78, '') : null,
                'status' => 'kandidat',
                'ai_found' => true,
                'ai_reason' => Str::limit(trim((string) ($it['reason'] ?? '')), 500, ''),
                'source_url' => self::cleanUrl($it['source_url'] ?? null) ?? $sources->first(),
            ]);
            $added++;
        }

        return ['added' => $added, 'skipped' => $skipped, 'business' => $business, 'no_wa' => $noWa, 'sources' => $sources->count()];
    }

    /** Nama / akun berbau usaha sejenis (salon, spa, pijat, …) untuk KOL perorangan = pesaing, jangan dimasukkan. */
    public static function looksLikeBusiness(string $name, ?string $handle, string $kind): bool
    {
        if (in_array($kind, Kol::MEDIA_KINDS, true)) {
            return false;
        }

        return (bool) preg_match('/spa|salon|massage|pijat|refleksi|reflexi|reflexology|klinik|clinic|barber|treatment|home ?service|homecare|home ?care|official|store|shop/i', $name.' '.$handle);
    }

    /**
     * Tombol "Analisa metrik": Gemini + Google Search membaca info publik akun (pengikut, views, aktivitas),
     * mengisi angka yang ditemukan, dan memberi ringkasan. % penonton lokal & wanita tetap dari screenshot Insights.
     *
     * @return array{filled: array<string, int|float>, summary: string, verdict: string}
     */
    public static function analyze(Kol $k): array
    {
        $key = self::key() ?? throw new RuntimeException('Isi token Gemini dulu di Pengaturan › WhatsApp & AI › Token AI.');
        @set_time_limit(300);
        $apifyNote = null;
        if (Apify::enabled() && Apify::supports($k) && (! $k->apify_at || $k->apify_at->lt(now()->subDay()))) {
            try {
                Apify::enrichMany([$k]); // angka asli dulu (followers, engagement, views), baru dinilai AI
                $k->refresh();
            } catch (Throwable $e) {
                $apifyNote = 'Data asli Apify belum bisa diambil: '.$e->getMessage();
            }
        }
        $real = Apify::summary($k);
        $bio = $real ? Str::limit((string) ($k->apify_stats['bio'] ?? ''), 300) : '';
        $realLine = $real ? "DATA ASLI dari profil (Apify, PASTI, jangan diubah, jangan diberi tanda perkiraan): {$real}.".($bio !== '' ? " Bio: \"{$bio}\"." : '').' Pakai angka ini untuk followers, avg_views & engagement_rate, lalu fokus menilai kecocokan, audiens, rate wajar & risiko.' : '';
        $who = trim($k->name.' '.($k->handle ?? '').' '.(Kol::PLATFORMS[$k->platform] ?? $k->platform).' '.($k->profileUrl() ?? ''));
        $goal = rescue(fn () => Funnel::aiGoal(true), '', false);
        $prompt = <<<P
{$goal}
Kamu ahli strategi influencer marketing senior (10+ tahun menangani brand kecantikan & wellness lokal di Indonesia), bekerja untuk Mauku Salon & Spa cabang {$k->branch} (spa & pijat khusus wanita dan anak, store dan home care, transport gratis). Berpikir seperti marketer yang memegang budget: fokus ke apakah akun ini bisa mendatangkan chat WA & booking, bukan sekadar angka besar.
Patokan: engagement sehat ≥ 3% (nano/mikro), views reels ≥ 20% pengikut bagus; waspadai pengikut palsu (pengikut besar tapi like/komen sangat kecil), akun giveaway/endorse berlebihan, konten tidak relevan dengan wanita/ibu.
Cari dengan Google Search info PUBLIK terbaru akun ini: {$who}
{$realLine}
Nilai: jumlah pengikut, rata-rata views video/reels terbaru, perkiraan engagement rate (%), seberapa aktif posting, topik konten, apakah audiensnya kemungkinan wanita & warga {$k->branch}, dan apakah ini akun usaha/brand (salon/spa/pijat = pesaing).
ATURAN: SEMUA angka berikut WAJIB diisi (tidak boleh null): followers, avg_views, engagement_rate, audience_local_pct, audience_female_pct, rate.
Pakai angka nyata dari hasil pencarian bila ada. Bila tidak ada, beri PERKIRAAN terbaik seorang marketer berpengalaman (dari ukuran akun, like/komen yang terlihat, bahasa & lokasi konten, topik yang disukai wanita/ibu), lalu tulis nama field-nya di "estimated". Jangan menyamarkan perkiraan sebagai angka pasti.
Jawab HANYA blok ```json berisi satu objek:
{"followers": angka, "avg_views": angka, "engagement_rate": angka persen, "audience_local_pct": persen penonton dari {$k->branch}, "audience_female_pct": persen penonton wanita, "rate": rupiah 1 paket (visit + 1 reels + story), "estimated": ["field yang perkiraan"], "posts_per_week": angka|null, "wa": "nomor WhatsApp kerja sama yang tercantum publik di bio/profil, atau null (jangan mengarang)", "is_business": true|false, "verdict": "layak dihubungi" | "perlu dicek" | "kurang cocok" | "akun usaha/pesaing", "fit_score": 0-100 seberapa cocok untuk Mauku, "best_format": "format kerja sama terbaik (mis. visit store + 1 reels + 3 story, atau home care review)", "content_ideas": ["2-3 ide konten spesifik yang menjual untuk akun ini"], "fair_rate": "kisaran rate wajar di pasar lokal untuk ukuran akun ini (Rp) + dasar perkiraannya", "negotiation": "1 kalimat taktik nego (mis. barter treatment + fee kecil, bonus story)", "red_flags": "risiko / tanda bahaya, atau null", "summary": "2-3 kalimat kesimpulan marketer: angka yang ditemukan, kekuatan, langkah berikut"}
P;
        $res = AiAnalyst::http(150)->withHeaders(['x-goog-api-key' => $key])
            ->post('https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode(self::model()).':generateContent', [
                'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                'tools' => [['google_search' => new \stdClass]],
                'generationConfig' => ['temperature' => 0.2],
            ]);
        if (! $res->successful()) {
            throw new RuntimeException('Gemini menolak ('.$res->status().'): '.mb_substr((string) $res->json('error.message', $res->body()), 0, 300));
        }
        $text = collect($res->json('candidates.0.content.parts', []))->pluck('text')->implode('');
        $data = preg_match('/\{.*\}/s', $text, $m) ? json_decode($m[0], true) : null;
        if (! is_array($data)) {
            throw new RuntimeException('AI belum bisa menganalisa akun ini. Pastikan nama / @akun benar, lalu coba lagi.');
        }
        $filled = [];
        $est = $k->estimated();
        foreach (['followers' => 'int', 'avg_views' => 'int', 'engagement_rate' => 'float', 'audience_local_pct' => 'pct', 'audience_female_pct' => 'pct', 'rate' => 'int'] as $f => $type) {
            $v = $data[$f] ?? null;
            if (! is_numeric($v) || $v <= 0 || (in_array($type, ['pct', 'float'], true) && $v > 100) || ($f === 'rate' && $v >= 100_000_000)) {
                continue;
            }
            if ($k->{$f} !== null && ! $k->isEstimated($f)) {
                continue; // angka asli (dari KOL / screenshot / diisi manual) tidak ditimpa
            }
            $filled[$f] = match ($type) {
                'int' => (int) $v, 'pct' => (int) round($v), default => round((float) $v, 2)
            };
            $est = array_diff($est, [$f]);
            if ($real && in_array($f, ['followers', 'engagement_rate', 'avg_views'], true) && $k->{$f} !== null) {
                unset($filled[$f]); // angka asli Apify tidak ditimpa perkiraan

                continue;
            }
            if (in_array($f, (array) ($data['estimated'] ?? []), true) || in_array($f, ['audience_local_pct', 'audience_female_pct', 'rate'], true)) {
                $est[] = $f; // % penonton & rate tidak pernah publik → selalu perkiraan
            }
        }
        $estStr = implode(',', array_values(array_unique($est))) ?: null;
        if (blank($k->contact) && ($wa = Kol::normalizeWa($data['wa'] ?? null))) {
            $filled['contact'] = $wa;
        }
        $verdict = ($data['is_business'] ?? false) === true ? 'akun usaha/pesaing' : (string) ($data['verdict'] ?? 'perlu dicek');
        $str = fn ($v) => is_string($v) && trim($v) !== '' && strtolower(trim($v)) !== 'null' ? trim($v) : null;
        $score = is_numeric($data['fit_score'] ?? null) ? max(0, min(100, (int) $data['fit_score'])) : null;
        $ideas = collect(is_array($data['content_ideas'] ?? null) ? $data['content_ideas'] : [])->map($str)->filter()->take(3);
        $summary = Str::limit(collect([
            $str($data['summary'] ?? null),
            $score !== null ? 'Skor kecocokan: '.$score.'/100.' : null,
            ($f = $str($data['best_format'] ?? null)) ? 'Format terbaik: '.$f.'.' : null,
            $ideas->isNotEmpty() ? 'Ide konten: '.$ideas->implode('; ').'.' : null,
            ($r = $str($data['fair_rate'] ?? null)) ? 'Rate wajar: '.$r.'.' : null,
            ($n = $str($data['negotiation'] ?? null)) ? 'Nego: '.$n : null,
            ($x = $str($data['red_flags'] ?? null)) ? 'Waspada: '.$x : null,
        ])->filter()->implode("\n"), 1900, '');
        Kol::$aiWriting = true;
        try {
            $k->update($filled + [
                'ai_estimated' => $estStr,
                'ai_metrics' => Str::limit('['.$verdict.($score !== null ? ' · '.$score.'/100' : '').'] '.$summary, 2000, ''),
                'ai_metrics_at' => now(),
            ]);
        } finally {
            Kol::$aiWriting = false;
        }

        return ['filled' => $filled, 'summary' => $summary, 'verdict' => $verdict, 'real' => $real, 'apify_note' => $apifyNote];
    }

    /**
     * Baca teks balasan chat KOL (ratecard, transport, isi paket, izin video, angka Insights yang ditulis).
     * Pakai penyedia AI utama (Gemini atau DeepSeek).
     *
     * @return array<string, mixed> kolom kols yang terbaca
     */
    public static function readReply(Kol $k, string $reply): array
    {
        $system = 'Kamu asisten admin influencer marketing. Ekstrak data dari balasan chat seorang KOL ke Mauku Salon & Spa. '
            .'Jangan mengarang: bila tidak disebut, isi null. Angka rupiah ditulis penuh (750rb = 750000, 1,5jt = 1500000). '
            .'Jawab HANYA JSON satu objek: {"rate": total fee paket utama dalam rupiah|null, "transport": biaya transport rupiah|null, '
            .'"rate_note": "isi paket singkat, mis. visit + 1 reels + 3 story"|null, "content_rights": true bila video boleh dipakai iklan / diupload ulang Mauku, false bila tidak boleh, null bila tidak disebut, '
            .'"followers": angka|null, "engagement_rate": persen|null, "audience_local_pct": persen penonton kota '.$k->branch.'|null, "audience_female_pct": persen wanita|null, "avg_views": angka|null, "wa": nomor WhatsApp KOL/manajer bila disebut|null}';
        $text = AiAnalyst::complete($system, 'KOL: '.$k->name.' ('.($k->handle ?? '-').')
Balasan:
'.Str::limit($reply, 4000, ''), 0);
        $data = preg_match('/\{.*\}/s', $text, $m) ? json_decode($m[0], true) : null;
        if (! is_array($data)) {
            throw new RuntimeException('AI belum bisa membaca balasan ini. Coba tempel ulang teks chatnya.');
        }
        $out = KolVision::clean($data, 'profile');
        foreach (['rate', 'transport'] as $f) {
            $v = $data[$f] ?? null;
            if (is_numeric($v) && $v >= 0 && $v < 1_000_000_000) {
                $out[$f] = (int) $v;
            }
        }
        if (is_string($data['rate_note'] ?? null) && ($n = trim($data['rate_note'])) !== '' && strtolower($n) !== 'null') {
            $out['rate_note'] = Str::limit($n, 158, '');
        }
        if (is_bool($data['content_rights'] ?? null)) {
            $out['content_rights'] = $data['content_rights'];
        }
        if ($wa = Kol::normalizeWa($data['wa'] ?? null)) {
            $out['contact'] = $wa;
        }

        return $out;
    }

    /** Daftar field perkiraan dari jawaban AI → "followers,rate" (hanya field yang dikenal). */
    private static function estList(array $it, array $allowed): ?string
    {
        $e = array_values(array_intersect($allowed, array_map('strval', (array) ($it['estimated'] ?? []))));
        if (in_array('rate', $allowed, true) && ! in_array('rate', $e, true) && is_numeric($it['rate'] ?? null)) {
            $e[] = 'rate'; // ratecard hampir tidak pernah publik
        }

        return $e ? implode(',', $e) : null;
    }

    public static function parse(string $text): array
    {
        if (preg_match('/```(?:json)?\s*(\[.*?\])\s*```/s', $text, $m)) {
            $json = $m[1];
        } elseif (preg_match('/\[\s*\{.*\}\s*\]/s', $text, $m)) {
            $json = $m[0];
        } else {
            return [];
        }
        $data = json_decode($json, true);

        return is_array($data) ? array_values(array_filter($data, 'is_array')) : [];
    }

    private static function cleanHandle($h): ?string
    {
        $h = trim((string) $h);
        if ($h === '' || strtolower($h) === 'null') {
            return null;
        }

        return Str::limit(str_starts_with($h, '@') ? $h : '@'.$h, 115, '');
    }

    private static function cleanUrl($u): ?string
    {
        $u = trim((string) $u);

        return preg_match('#^https?://#i', $u) ? Str::limit($u, 295, '') : null;
    }

    /** Draft pesan ajakan kerja sama (pakai penyedia AI utama). */
    public static function outreach(Kol $k): string
    {
        $system = 'Kamu ahli influencer marketing senior yang mewakili Mauku Salon & Spa. Tulis pesan DM/WA ajakan kerja sama yang membuat kreator ingin membalas (personal: sebut hal spesifik dari kontennya bila diketahui) yang sopan, hangat, singkat (maks 130 kata), bahasa Indonesia santai-sopan. '
            .'Isi wajib: perkenalan Mauku (spa & pijat khusus wanita dan anak, store dan home care, transport gratis se-'.$k->branch.'); ajakan visit/treatment lalu review; '
            .'MINTA RATECARD: harga review visit ke store dan review home care, biaya transport, isi paket (mis. 1 reels + story); '
            .'tanyakan apakah video boleh dipakai Mauku untuk iklan dan diupload ulang di akun Mauku (wajib ditanya sebelum deal); '
            .'minta screenshot Insights (jumlah pengikut, engagement, % penonton '.$k->branch.', % wanita, rata-rata views reels); sebut aturan konten singkat: terapis tidak tampil (cukup tangan), tidak menyebut harga, pakai label kolaborasi/paid partnership, pakai link khusus, dan di video/caption ajak penonton chat WA Mauku sambil menyebut kata kunci (link & kata kunci hanya ditulis bila diberikan di bawah). '
            .'Jangan menjanjikan angka atau harga. Jangan pakai emoji berlebihan (maks 2). Tanpa tanda kurung siku.';
        $user = 'Untuk: '.$k->name.($k->handle ? ' ('.$k->handle.')' : '').', platform '.(Kol::PLATFORMS[$k->platform] ?? $k->platform).', tipe '.(Kol::KINDS[$k->kind] ?? $k->kind)
            .'. '.(! $k->hasLink() ? 'Belum deal: JANGAN tulis link khusus atau kode voucher apa pun; cukup sebut link khusus dan kode akan dikirim setelah sepakat kerja sama.'
            : 'Link khusus mereka: '.collect($k->links())->map(fn ($u, $p) => $p.' '.$u)->implode(', ').' (pakai sesuai platform posting). '.($k->hasVoucher()
                ? 'Kode voucher khusus mereka: '.$k->keyword.' (promo: '.$k->voucher_offer.($k->voucher_end ? ', berlaku sampai '.$k->voucher_end->translatedFormat('d F Y') : '').'); minta KOL menyebut kode ini di video dan caption sebagai ajakan booking lewat chat WA Mauku'
                : 'Kata kunci: "sebut '.$k->keyword.'" (untuk TikTok, karena link di video tidak bisa diklik)')).(in_array($k->platform, ['media', 'komunitas'], true) || $k->kind === 'info' || $k->kind === 'media' ? '. Ini media/akun info lokal: tanyakan ratecard PAID PROMOTE (repost video review Mauku dari kreator, feed/reels/story, durasi tayang), bukan endorse; tidak perlu minta Insights wanita.' : '');

        return AiAnalyst::complete($system, $user, 0.6);
    }
}
