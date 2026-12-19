<?php

namespace App\Services;

use App\Models\SeoKeyword;
use App\Models\SeoPage;
use App\Models\Service;
use App\Models\Setting;
use App\Support\Funnel;
use App\Support\MarketTarget;
use App\Support\Site;
use Illuminate\Support\Str;
use RuntimeException;

/** Agen AI SEO lokal: rekomendasi kata kunci per area, lalu menulis halaman lengkap. */
class SeoWriter
{
    public static function enabled(): bool
    {
        return KolScout::enabled() || AiAnalyst::enabled();
    }

    /** Fakta bisnis yang boleh dipakai AI (tanpa harga). */
    /** Target pelanggan (wanita) untuk semua tulisan AI. */
    public static function audience(): string
    {
        $t = trim((string) Setting::get('target_audience')) ?: config('site.defaults.target_audience');
        $staff = Setting::get('female_therapists')
            ? 'Semua terapis wanita (boleh disebut sebagai keunggulan).'
            : 'JANGAN menyebut jenis kelamin terapis (belum dipastikan).';

        return "Target pelanggan: {$t}\n".MarketTarget::prompt()."\nGaya bahasa: menyapa wanita (Bunda/Kak/Anda), hangat, sopan, aman, privat; contoh dan situasi selalu dari sudut pandang wanita. {$staff}";
    }

    public static function facts(): string
    {
        $s = new Site(Setting::all_());
        $svc = Service::visible()->get()
            ->map(fn ($v) => '- '.$v->name.($v->home_care ? ' (Outlet & Home Care)' : ' (hanya di Outlet)').($v->description ? ': '.Str::limit($v->description, 140) : ''))->implode("\n");

        return 'Nama: '.$s->get('brand_name').' '.$s->get('tagline')."\n"
            .'Slogan: "Me Time, Cara Mauku."'."\n"
            .'Kota: '.$s->get('city').'. Jam buka: setiap hari '.$s->get('hours').".\n"
            .'Ringkasan: '.$s->get('hero_text')."\n"
            .'Home care: '.$s->get('care_text')."\n"
            .'Aturan layanan: salon hanya di Outlet; spa/pijat tersedia di Outlet dan Home Care khusus wanita & anak; free transport untuk area '.$s->get('home_care_area').".\n"
            .'Pemesanan: chat WhatsApp (harga diinfokan via WhatsApp).'."\n"
            .self::audience()."\n"
            ."Layanan:\n".($svc ?: '- (lihat website)');
    }

    /** @return array<int,array{keyword:string,intent:string,reason:string,priority:string}> */
    /** Persona AI: spesialis SEO lokal kelas dunia yang berpikir seperti CEO (mengejar booking, bukan sekadar trafik). */
    public const PERSONA = 'Kamu spesialis SEO lokal terbaik kelas dunia, setara pakar Google Search: paham betul cara Google menilai halaman '
        .'(search intent, E-E-A-T, helpful content, Local Pack/Google Maps, struktur H1-H2-H3, densitas kata kunci yang wajar) dan berpikir seperti CEO: '
        .'pilih kata kunci yang mendatangkan BOOKING dengan peluang menang realistis untuk bisnis lokal kecil, bukan sekadar trafik.';

    public static function keywords(string $branch, string $area, string $focus = '', int $count = 10, string $type = 'lokal'): array
    {
        $known = SeoKeyword::query()->pluck('keyword')->take(150)->implode('; ');
        $goal = rescue(fn () => Funnel::aiGoal(true), '', false)."\n";
        $prompt = $goal.($type === 'edukasi' ? self::PERSONA." Bisnis:\n".self::facts()."\n\n"
            ."Pakai Google Search (lihat juga 'Orang juga bertanya' dan saran otomatis Google Indonesia). Rekomendasikan {$count} kata kunci EDUKASI (orang mencari informasi, belum mau booking) "
            .'yang dekat dengan layanan bisnis ini, mis. manfaat/cara/tips/penyebab: "manfaat pijat bayi untuk tidur", "cara merawat rambut rusak setelah smoothing", "bolehkah ibu hamil dipijat". '
            .($focus ? "Fokus topik: {$focus}. " : '')
            .'Utamakan pertanyaan yang sering dicari wanita & ibu di Indonesia dan yang jawabannya bisa mengarah ke layanan bisnis ini. Tanpa nama kota. Jangan kata kunci harga/murah/promo, jangan klaim medis. '
            .($known ? "Jangan ulangi kata kunci ini: {$known}. " : '')
            .'volume: PERKIRAAN jumlah pencarian Google per bulan di Indonesia untuk kata kunci itu persis (angka bulat realistis). priority: "tinggi|sedang|rendah" dari peluang menang + kedekatan dengan layanan. '
            .'difficulty: "mudah|sedang|sulit" dari kuatnya situs di halaman 1 Google (portal kesehatan besar = sulit). intent selalu "info". '
            .'Jawab HANYA dengan blok ```json berisi array objek {"keyword": "...", "intent": "info", "reason": "1 kalimat kenapa topik ini membantu bisnis", "priority": "tinggi|sedang|rendah", "difficulty": "mudah|sedang|sulit", "volume": 0, "h1": "ide judul H1 berisi kata kunci"}.'
        : self::PERSONA." Bisnis:\n".self::facts()."\n\n"
            ."Pakai Google Search untuk melihat hasil pencarian nyata di Indonesia. Rekomendasikan {$count} kata kunci lokal yang paling mungkin dicari orang di Google untuk area \"{$area}\" (cabang {$branch})"
            .($focus ? ", fokus layanan: {$focus}" : '').'. '
            .'Pilih campuran: kata kunci layanan + area (mis. "pijat panggilan '.$area.'"), kata kunci kebutuhan (mis. ibu hamil, anak), dan kata kunci "terdekat". '
            .'Utamakan yang sesuai layanan yang benar-benar ada. Jangan memasukkan kata kunci harga/murah/promo. '
            .($known ? "Jangan ulangi kata kunci ini: {$known}. " : '')
            .'volume: PERKIRAAN jumlah pencarian Google per bulan untuk kata kunci itu persis (angka bulat realistis; kata kunci lokal kecamatan biasanya 10–500, tingkat kota 100–5.000), berdasarkan Google Trends, saran otomatis Google, dan pengetahuanmu. priority: "tinggi", "sedang", atau "rendah" berdasarkan perkiraan peluang menang dan niat booking. '
            .'difficulty: "mudah|sedang|sulit" dari kuatnya pesaing yang terlihat di halaman 1 Google (situs besar/direktori = sulit). '
            .'Jawab HANYA dengan blok ```json berisi array objek {"keyword": "...", "intent": "booking|info|banding", "reason": "1 kalimat alasan bisnis", "priority": "tinggi|sedang|rendah", "difficulty": "mudah|sedang|sulit", "volume": 0, "h1": "ide judul H1 berisi kata kunci"}.');

        $text = self::ask($prompt, true, 0.3);
        $taken = SeoPage::query()->pluck('keyword')->map(fn ($k) => mb_strtolower($k))->all();

        return collect(KolScout::parse($text))->map(fn ($r) => [
            'keyword' => Str::limit(mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) ($r['keyword'] ?? '')))), 70, ''),
            'intent' => (string) ($r['intent'] ?? ''), 'reason' => Str::limit((string) ($r['reason'] ?? ''), 200),
            'priority' => in_array($r['priority'] ?? '', ['tinggi', 'sedang', 'rendah'], true) ? $r['priority'] : 'sedang',
            'difficulty' => in_array($r['difficulty'] ?? '', ['mudah', 'sedang', 'sulit'], true) ? $r['difficulty'] : null,
            'h1' => Str::limit(trim((string) ($r['h1'] ?? '')), 115, ''),
            'volume' => self::num($r['volume'] ?? null),
        ])->filter(fn ($r) => $r['keyword'] !== '' && ! preg_match('/murah|harga|promo|diskon/u', $r['keyword']))
            ->reject(fn ($r) => in_array($r['keyword'], $taken, true))
            ->unique('keyword')->sortBy(fn ($r) => ['tinggi' => 0, 'sedang' => 1, 'rendah' => 2][$r['priority']])->values()->all();
    }

    /** Tulis halaman lengkap dan simpan sebagai SeoPage. */
    /** Angka volume dari jawaban AI ("1.300", "1300/bln", 1300) → int atau null. */
    private static function num($v): ?int
    {
        $n = (int) preg_replace('/\D/', '', (string) (is_array($v) ? '' : $v));

        return $n > 0 ? min($n, 10000000) : null;
    }

    /**
     * Perkirakan volume pencarian Google per bulan untuk beberapa kata kunci sekaligus.
     *
     * @return array<string,int> kata kunci (huruf kecil) => volume
     */
    public static function volumes(array $keywords, string $area = 'Bekasi'): array
    {
        $keywords = array_values(array_filter(array_map(fn ($k) => mb_strtolower(trim((string) $k)), $keywords)));
        if (! $keywords) {
            return [];
        }
        $text = self::ask(self::PERSONA.' Perkirakan volume pencarian Google per bulan (Indonesia, area '.$area.') untuk kata kunci berikut, persis sama tulisannya: '
            .implode('; ', $keywords).'. Pakai Google Search, Google Trends dan saran otomatis Google sebagai patokan; angka bulat realistis (lokal kecamatan biasanya 10–500, kota 100–5.000). '
            .'Jawab HANYA dengan blok ```json berisi array objek {"keyword": "...", "volume": 0}.', true, 0.2);

        return collect(KolScout::parse($text))
            ->mapWithKeys(fn ($r) => [mb_strtolower(trim((string) ($r['keyword'] ?? ''))) => self::num($r['volume'] ?? null)])
            ->filter(fn ($v, $k) => $v && in_array($k, $keywords, true))->all();
    }

    /** Pesan bila foto AI gagal dibuat pada write() terakhir. */
    public static ?string $imageError = null;

    public static function write(string $branch, string $area, string $keyword, array $alt = [], string $notes = '', bool $publish = false, ?string $image = null, bool $edu = false, ?string $stage = null): SeoPage
    {
        $stage ??= $edu ? 'tofu' : 'bofu';
        // Target densitas ±1–2% dari ±850 kata, dihitung per jumlah kata di kata kunci.
        $kwLen = max(1, count(SeoPage::words($keyword)));
        $minN = max(4, (int) round(850 * 0.01 / $kwLen));
        $maxN = max($minN + 1, (int) round(850 * 0.022 / $kwLen));
        $others = SeoPage::query()->published()->get(['slug', 'h1'])->map(fn ($p) => $p->h1.' (/'.$p->slug.')')->implode('; ');
        $prompt = "Kamu penulis konten SEO lokal berbahasa Indonesia untuk bisnis berikut:\n".self::facts()."\n\n"
            .($edu
                ? "Tulis SATU artikel EDUKASI yang benar-benar membantu pembaca untuk kata kunci utama \"{$keyword}\": jawab pertanyaannya dengan jelas di paragraf pertama, lalu jelaskan manfaat/cara/tips secara praktis. Sebut bisnis ini secara wajar hanya di 1 H2 terakhir (mis. 'Mau dibantu? …') dan di penutup, dengan lokasi {$branch}. Untuk topik kesehatan/kehamilan/bayi: tulis hati-hati, sarankan konsultasi dokter/bidan bila perlu."
                : "Tulis SATU halaman website untuk kata kunci utama \"{$keyword}\" (area {$area}, cabang {$branch}).")
            .($alt ? ' Kata kunci pendukung: '.implode(', ', $alt).'.' : '')
            .($notes ? ' Catatan pemilik: '.$notes.'.' : '')."\n"
            ."ATURAN WAJIB:\n"
            .'- '.Funnel::aiRule($stage)."\n"
            ."- Hanya pakai fakta di atas. Jangan mengarang alamat, nomor, jumlah pelanggan, tahun berdiri, sertifikat, penghargaan, testimoni, atau nama terapis.\n"
            ."- JANGAN menyebut harga, tarif, diskon, atau promo. Untuk harga: 'Info PL hubungi admin di WhatsApp'.\n"
            ."- Jangan menjanjikan hasil medis/penyembuhan. Bahasa sopan, hangat, mudah dibaca, kalimat pendek (maks 20 kata).\n"
            ."- Salon hanya di Outlet; Home Care hanya untuk wanita & anak. Sebut free transport hanya untuk area {$branch}.\n"
            ."- Ejaan: tulis 'Outlet' (bukan 'store') dan 'Home Care' (huruf besar).\n"
            .'- STRUKTUR JUDUL (kaidah SEO): tepat 1 H1 (field h1) berisi kata kunci utama; 4–5 subjudul H2 (sections[].h2), minimal 2 H2 memuat kata kunci utama (fokus HANYA 1 kata kunci ini, jangan mengejar kata kunci lain); '
            ."minimal 3 H2 punya 2–3 sub-subjudul H3 (sections[].subs[].h3) yang merinci H2 tersebut (mis. manfaat, untuk siapa, cara booking, area yang dilayani). H3 tidak boleh berdiri tanpa H2.\n"
            ."- DENSITAS: kata kunci utama \"{$keyword}\" ditulis PERSIS (urutan kata sama) {$minN}–{$maxN} kali di seluruh halaman (±1–2% dari total kata), tersebar merata: title (di awal), meta_description, h1, kalimat pertama intro, 1–2 H2, isi, dan 1 FAQ. Jangan dijejalkan berturut-turut."
            .($alt ? ' Tiap kata kunci pendukung 1–3 kali (boleh di H2/H3).' : '')."\n"
            ."- title maks 60 huruf, meta_description 120–155 huruf, h1 maks 70 huruf.\n"
            .'- intro 2 paragraf. sections 4–5 bagian (h2 + body 1–2 paragraf + subs H3 masing-masing 1 paragraf; pisahkan paragraf dengan baris kosong). faqs 4–5 tanya-jawab '.($edu ? 'yang sering ditanyakan tentang topik ini' : "khas area {$area}").".\n"
            .($edu ? "- Total 700–950 kata. Informatif, bukan iklan.\n" : "- Total 650–900 kata. Sebut nama area {$area} secara alami (boleh sebut kawasan/perumahan sekitar yang umum dikenal tanpa mengklaim lokasi kantor di sana).\n")
            .($others ? "- Halaman area lain yang sudah ada (jangan menyalin isinya): {$others}.\n" : '')
            .'Jawab HANYA dengan blok ```json berisi objek: {"slug": "kata-kunci-dengan-tanda-minus", "title": "...", "meta_description": "...", "h1": "...", "intro": "...", "sections": [{"h2": "...", "body": "...", "subs": [{"h3": "...", "body": "..."}]}], "faqs": [{"q": "...", "a": "..."}]}';

        $text = self::ask($prompt, false, 0.6);
        $d = self::object($text);
        if (empty($d['h1']) || empty($d['sections'])) {
            throw new RuntimeException('AI tidak memberi halaman yang lengkap. Coba lagi.');
        }
        $plain = fn ($v, $n) => Str::limit(trim(strip_tags((string) $v)), $n, '');
        $slug = Str::slug($d['slug'] ?? $keyword) ?: Str::slug($keyword);
        $base = Str::limit($slug, 70, '');
        for ($i = 2; ! SeoPage::slugAvailable($slug); $i++) {
            $slug = $base.'-'.$i;
        }
        $clean = fn ($t) => preg_replace('/\n{3,}/', "\n\n", trim(strip_tags((string) $t)));

        $page = SeoPage::create([
            'slug' => $slug, 'branch' => $branch, 'area' => $area, 'keyword' => mb_strtolower($keyword), 'keywords_alt' => array_values($alt),
            'title' => $plain($d['title'] ?? $keyword, 80), 'meta_description' => $plain($d['meta_description'] ?? '', 180), 'h1' => $plain($d['h1'], 120),
            'intro' => $clean($d['intro'] ?? ''),
            'sections' => collect($d['sections'])->filter(fn ($s) => is_array($s) && ! empty($s['h2']))->map(fn ($s) => ['h2' => $plain($s['h2'], 120), 'body' => $clean($s['body'] ?? ''),
                'subs' => collect(is_array($s['subs'] ?? null) ? $s['subs'] : [])->filter(fn ($h) => is_array($h) && ! empty($h['h3']))
                    ->map(fn ($h) => ['h3' => $plain($h['h3'], 120), 'body' => $clean($h['body'] ?? '')])->take(4)->values()->all()])->values()->all(),
            'faqs' => collect($d['faqs'] ?? [])->filter(fn ($f) => is_array($f) && ! empty($f['q']))->map(fn ($f) => ['q' => $plain($f['q'], 200), 'a' => $clean($f['a'] ?? '')])->values()->all(),
            'image' => $image,
            'status' => $publish ? 'published' : 'draft', 'ai_generated' => true,
        ]);
        // Foto utama dibuat Gemini sesuai isi halaman (bukan dari Galeri), kecuali admin mengunggah sendiri.
        self::$imageError = $image ? null : SeoImage::attach($page);

        return $page->refresh();
    }

    public static function askPublic(string $prompt, float $temp = 0.4): string
    {
        return self::ask($prompt, false, $temp);
    }

    /** Gemini (dengan Google Search jika diminta) atau AI utama di Pengaturan. */
    private static function ask(string $prompt, bool $search, float $temp): string
    {
        @set_time_limit(180);
        if ($key = KolScout::key()) {
            $body = ['contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]], 'generationConfig' => ['temperature' => $temp, 'maxOutputTokens' => 8192]];
            if ($search) {
                $body['tools'] = [['google_search' => new \stdClass]];
            }
            $res = AiAnalyst::http(150)->withHeaders(['x-goog-api-key' => $key])
                ->post('https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode(KolScout::model()).':generateContent', $body);
            if (! $res->successful()) {
                throw new RuntimeException('Gemini menolak ('.$res->status().'): '.mb_substr((string) $res->json('error.message', $res->body()), 0, 300));
            }
            $text = collect($res->json('candidates.0.content.parts', []))->pluck('text')->implode('');
            if (trim($text) === '') {
                throw new RuntimeException('AI tidak memberi jawaban. Coba lagi.');
            }

            return $text;
        }
        if (! AiAnalyst::enabled()) {
            throw new RuntimeException('Token AI belum diisi. Isi di Pengaturan › WhatsApp & AI › Token AI.');
        }

        return AiAnalyst::complete('Kamu konsultan dan penulis SEO lokal Indonesia. Ikuti format jawaban persis.', $prompt, $temp);
    }

    public static function object(string $text): array
    {
        if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/s', $text, $m) || preg_match('/(\{.*\})/s', $text, $m)) {
            $d = json_decode($m[1], true);

            return is_array($d) ? $d : [];
        }

        return [];
    }
}
