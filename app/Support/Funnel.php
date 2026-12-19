<?php

namespace App\Support;

use App\Filament\Pages\AdSettings;
use App\Filament\Pages\FollowupPage;
use App\Filament\Pages\GoogleReviews;
use App\Filament\Pages\TrustBuilding;
use App\Filament\Pages\WaInbox;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\GbpPosts\GbpPostResource;
use App\Filament\Resources\Kols\KolResource;
use App\Filament\Resources\SeoKeywords\SeoKeywordResource;
use App\Models\AdSpend;
use App\Models\Booking;
use App\Models\CustomerFollowup;
use App\Models\GbpPost;
use App\Models\Kol;
use App\Models\KolPost;
use App\Models\Review;
use App\Models\SeoKeyword;
use App\Models\SeoPage;
use App\Models\Setting;
use App\Models\Survey;
use App\Models\Transaction;
use App\Models\Visit;
use App\Models\WaConversation;
use App\Services\Apify;
use App\Services\ArticleAutopilot;
use Illuminate\Support\Carbon;

/**
 * Funnel marketing berorientasi AKUISISI PELANGGAN LOKAL (kota cabang, mis. Bekasi).
 * TOFU = dikenal warga lokal · MOFU = yakin memilih Mauku · BOFU = chat & booking · LOYAL = datang lagi.
 * Semua konten (artikel, KOL, Maps, iklan) diberi tahap; AI menulis sesuai tahapnya.
 */
class Funnel
{
    public const STAGES = [
        'tofu' => ['label' => 'TOFU · Kenal', 'short' => 'Kenal', 'color' => '#2E5A7A', 'goal' => 'Warga lokal tahu Mauku ada',
            'rule' => 'Kenalkan, jangan jualan. Edukasi, transformasi, suasana.'],
        'mofu' => ['label' => 'MOFU · Yakin', 'short' => 'Yakin', 'color' => '#8A5A12', 'goal' => 'Yakin Mauku pilihan tepat',
            'rule' => 'Edukasi + bukti asli: ulasan Google, perbandingan, Home Care.'],
        'bofu' => ['label' => 'BOFU · Booking', 'short' => 'Booking', 'color' => '#2F4A3A', 'goal' => 'Chat WhatsApp jadi booking',
            'rule' => 'Ajakan jelas: chat admin untuk cek jadwal.'],
        'loyal' => ['label' => 'LOYAL · Datang lagi', 'short' => 'Datang lagi', 'color' => '#8C3D52', 'goal' => 'Kembali & beri ulasan',
            'rule' => 'Pengingat, sapa ulang, minta ulasan ke semua pelanggan.'],
    ];

    /** Porsi ideal per bulan. */
    public const CONTENT_MIX = ['tofu' => 50, 'mofu' => 30, 'bofu' => 20];

    /** Cadangan bila anggaran iklan belum diisi. TOFU tanpa iklan: diisi organik + KOL + media lokal. */
    public const AD_MIX = ['tofu' => 0, 'mofu' => 30, 'bofu' => 70];

    /** Target awal (bulan 1) untuk 1 Outlet; bisa diubah di "Atur target". */
    public const DEFAULT_TARGETS = [
        'local_visitors' => 500, 'kol_views' => 15000, 'gsc_clicks' => 300,
        'followers_new' => 150, 'reviews_new' => 15, 'rating' => 4.8,
        'chats' => 120, 'bookings' => 40, 'conversion' => 35, 'home' => 10,
        'repeat' => 25,
    ];

    public static function city(): string
    {
        return (string) (Setting::get('city') ?: 'Bekasi');
    }

    /** Niat kata kunci → tahap: edukasi = TOFU, membandingkan = MOFU, mau booking = BOFU. */
    public static function ofIntent(?string $intent): string
    {
        return match ($intent) {
            'info' => 'tofu',
            'banding' => 'mofu',
            default => 'bofu',
        };
    }

    public static function ofKeyword(?string $keyword): string
    {
        $intent = $keyword ? SeoKeyword::query()->where('keyword', mb_strtolower(trim($keyword)))->value('intent') : null;

        return self::ofIntent($intent);
    }

    /** Tahap kampanye iklan dari namanya: pakai kata TOFU/MOFU/BOFU di nama kampanye, atau kata umum. */
    public static function ofCampaign(?string $name): ?string
    {
        $n = mb_strtolower((string) $name);
        foreach (['tofu', 'mofu', 'bofu'] as $s) {
            if (str_contains($n, $s)) {
                return $s;
            }
        }

        return match (true) {
            (bool) preg_match('/retarget|remarket|pengunjung|penonton|warm|hangat/', $n) => 'mofu',
            (bool) preg_match('/whats|\bwa\b|chat|pesan|message|search|pencarian|lead|booking|konversi|conversion/', $n) => 'bofu',
            (bool) preg_match('/awareness|reach|jangkauan|tayang|views?|video|kenal|brand/', $n) => 'tofu',
            default => null,
        };
    }

    /** Aturan tulis AI per tahap, selalu untuk calon pelanggan lokal. */
    public static function aiRule(string $stage): string
    {
        $c = self::city();
        $base = "ORIENTASI: akuisisi pelanggan LOKAL di {$c} dan sekitarnya. Pembaca yang dituju warga {$c}; pakai situasi sehari-hari yang dekat dengan mereka. ";

        return $base.match ($stage) {
            'tofu' => "TAHAP FUNNEL: TOFU (kenal). Tujuan: warga {$c} mengenal Mauku. Edukasi yang benar-benar membantu, JANGAN berjualan. Ajakan lembut hanya di bagian akhir (layanan Mauku di {$c}).",
            'mofu' => 'TAHAP FUNNEL: MOFU (yakin). Bantu pembaca memilih: kriteria memilih, perbandingan, untuk siapa cocok, apa yang didapat di Outlet vs Home Care. Sebut bukti hanya bila ada di fakta (mis. rating Google), jangan mengarang. Ajakan: lihat ulasan Google atau tanya admin WhatsApp.',
            default => "TAHAP FUNNEL: BOFU (booking). Pembaca sudah siap datang. Jawab langsung: layanan apa, di mana (Outlet atau Home Care area {$c}), cara booking lewat WhatsApp. Ajakan jelas dan diulang di akhir: chat admin WhatsApp untuk cek jadwal.",
        };
    }

    /** @return array<string, float|int|string> */
    public static function targets(): array
    {
        $t = json_decode((string) Setting::get('funnel_targets'), true);

        return array_merge(self::DEFAULT_TARGETS, is_array($t) ? array_filter($t, fn ($v) => $v !== null && $v !== '') : []);
    }

    public static function customTargets(): bool
    {
        return filled(Setting::get('funnel_targets'));
    }

    /** Satuan target = BULAN berjalan. Awal bulan, hari ke-, jumlah hari, porsi waktu yang sudah lewat. */
    public static function period(): array
    {
        $now = now('Asia/Jakarta');
        $days = $now->daysInMonth;

        return ['from' => $now->copy()->startOfMonth()->setTimezone(config('app.timezone')), 'label' => $now->translatedFormat('F Y'),
            'day' => $now->day, 'days' => $days, 'left' => $days - $now->day, 'frac' => round($now->day / $days, 3)];
    }

    /** Status kecepatan: done = sudah tercapai, ok = di jalur, kurang = tertinggal, belum = belum mulai, off = tidak direncanakan. */
    public static function pace(?float $done, ?float $plan, ?float $frac = null): string
    {
        $frac ??= self::period()['frac'];
        if ($plan === null || $done === null) {
            return 'info';
        }
        if ($plan <= 0) {
            return $done > 0 ? 'warn' : 'off';
        }

        return match (true) {
            $done >= $plan => 'done',
            $done >= 0.8 * $plan * $frac => 'ok',
            $done <= 0 => 'belum',
            default => 'kurang',
        };
    }

    /** Proyeksi akhir bulan dari kecepatan saat ini. */
    public static function projection(?float $done): ?int
    {
        $f = self::period()['frac'];

        return $done === null || $f <= 0 ? null : (int) round($done / $f);
    }

    /** Angka aktual BULAN INI (sejak tanggal 1), ditarik dari data sistem. */
    public static function actual(?Carbon $from = null): array
    {
        $from ??= self::period()['from'];
        $c = mb_strtolower(self::city());
        $local = fn ($q) => $q->where(fn ($w) => $w->whereRaw('LOWER(city) LIKE ?', ["%{$c}%"])->orWhereRaw('LOWER(region) LIKE ?', ["%{$c}%"]));

        $visitors = Visit::query()->where('created_at', '>=', $from)->distinct()->count('vid');
        $localVisitors = $local(Visit::query()->where('created_at', '>=', $from))->distinct()->count('vid');
        $kolViews = (int) KolPost::query()->where('posted_at', '>=', $from)->get(['views_d7', 'views_d3', 'reach'])
            ->sum(fn ($p) => $p->views_d7 ?: $p->views_d3 ?: $p->reach ?: 0);

        $soc = collect(json_decode((string) Setting::get('trust_hist_social'), true) ?: []);
        $followersNew = null;
        if ($soc->count() > 1) {
            $last = $soc->last();
            $base = $soc->first(fn ($r) => isset($r['d']) && Carbon::parse($r['d'])->gte($from)) ?? $soc->first();
            $followersNew = ((int) ($last['a'] ?? 0) + (int) ($last['b'] ?? 0)) - ((int) ($base['a'] ?? 0) + (int) ($base['b'] ?? 0));
        }
        $rating = Setting::get('rating');

        $waClicks = Visit::query()->where('created_at', '>=', $from)->where('wa_click', true)->distinct()->count('vid');
        $convos = WaConversation::query()->where('created_at', '>=', $from)->count();
        $chats = max($waClicks, $convos);
        $bk = Booking::query()->where('created_at', '>=', $from)->where('status', '!=', 'batal');
        $bookings = (clone $bk)->count();

        return [
            'local_visitors' => $localVisitors,
            'visitors' => $visitors,
            'local_pct' => $visitors ? (int) round($localVisitors / $visitors * 100) : null,
            'kol_views' => $kolViews,
            'gsc_clicks' => SeoKeyword::query()->whereNotNull('gsc_at')->exists() ? (int) SeoKeyword::query()->sum('gsc_clicks') : null,
            'followers_new' => $followersNew,
            'reviews_new' => Review::query()->where('source', 'google')->where('published_at', '>=', $from)->count(),
            'rating' => $rating !== null && $rating !== '' ? (float) str_replace(',', '.', (string) $rating) : null,
            'chats' => $chats,
            'bookings' => $bookings,
            'conversion' => $chats ? (int) round(min(1, $bookings / $chats) * 100) : null,
            'home' => (clone $bk)->where('location', 'home')->count(),
            'repeat' => self::repeatRate(),
        ];
    }

    /** % pelanggan yang datang lagi dalam 60 hari setelah kunjungan (kunjungan 30–90 hari lalu). */
    public static function repeatRate(): ?int
    {
        $rows = Transaction::query()->where('status', 'lunas')->whereNotNull('customer_id')
            ->where('trx_date', '>=', now()->subDays(150)->toDateString())->orderBy('trx_date')->get(['customer_id', 'trx_date'])
            ->groupBy('customer_id');
        $base = 0;
        $back = 0;
        foreach ($rows as $list) {
            $first = $list->first(fn ($t) => Carbon::parse($t->trx_date)->between(now()->subDays(90), now()->subDays(30)));
            if (! $first) {
                continue;
            }
            $base++;
            $d = Carbon::parse($first->trx_date);
            if ($list->contains(fn ($t) => ($x = Carbon::parse($t->trx_date))->gt($d) && $x->lte($d->copy()->addDays(60)))) {
                $back++;
            }
        }

        return $base ? (int) round($back / $base * 100) : null;
    }

    /** Jumlah konten & belanja iklan per tahap, bulan ini. */
    public static function mix(?Carbon $from = null): array
    {
        $from ??= self::period()['from'];
        $content = ['tofu' => 0, 'mofu' => 0, 'bofu' => 0];
        $detail = ['artikel' => $content, 'kol' => $content, 'maps' => $content];

        $intents = SeoKeyword::query()->pluck('intent', 'keyword');
        foreach (SeoPage::query()->where('created_at', '>=', $from)->pluck('keyword') as $kw) {
            $detail['artikel'][self::ofIntent($intents[mb_strtolower((string) $kw)] ?? null)]++;
        }
        foreach (KolPost::query()->where('posted_at', '>=', $from)->pluck('goal') as $g) {
            $detail['kol'][array_key_exists((string) $g, $content) ? $g : 'tofu']++;
        }
        $detail['maps']['mofu'] = GbpPost::query()->where('status', 'posted')->where('posted_at', '>=', $from)->count();
        foreach ($detail as $d) {
            foreach ($d as $s => $n) {
                $content[$s] += $n;
            }
        }

        $ads = ['tofu' => 0, 'mofu' => 0, 'bofu' => 0, 'none' => 0];
        $unlabeled = [];
        foreach (AdSpend::query()->where('date', '>=', $from->toDateString())->get(['campaign', 'spend']) as $a) {
            $s = self::ofCampaign($a->campaign);
            $ads[$s ?? 'none'] += (int) $a->spend;
            if (! $s && $a->campaign) {
                $unlabeled[$a->campaign] = true;
            }
        }

        return ['content' => $content, 'detail' => $detail, 'ads' => $ads, 'unlabeled' => array_keys($unlabeled)];
    }

    /** % per tahap dari angka mentah. */
    public static function pct(array $n): array
    {
        $tot = array_sum(array_intersect_key($n, self::CONTENT_MIX));

        return array_map(fn ($v) => $tot ? (int) round($v / $tot * 100) : 0, array_intersect_key($n, self::CONTENT_MIX));
    }

    /** Tahap konten yang paling kurang dibanding porsi ideal (untuk jadwal artikel otomatis). */
    public static function neediest(array $counts): string
    {
        $tot = array_sum($counts) + 1;
        $gap = [];
        foreach (self::CONTENT_MIX as $s => $ideal) {
            $gap[$s] = $ideal / 100 * $tot - ($counts[$s] ?? 0);
        }
        arsort($gap);

        return (string) array_key_first($gap);
    }

    /**
     * Aktivitas marketing per tahap: [label, anggaran Rp/bulan (0 = gratis, null = belum diketahui), keterangan, rencana jumlah/bulan (null = otomatis), satuan].
     * Angka awal = perkiraan ideal 1 Outlet; bisa diubah di "Atur rencana & anggaran".
     */
    public const BUDGET = [
        'tofu' => [
            'art_edu' => ['Artikel SEO edukasi (AI)', 0, 'Gratis selama kuota Gemini cukup', null, 'artikel'],
            'organic' => ['Reels & TikTok organik', 0, 'Gratis, dibuat tim sendiri', 14, 'video'],
            'kol_tofu' => ['KOL mikro lokal (vlog)', 1500000, 'Perkiraan ±Rp 500 rb per KOL mikro; barter bisa lebih hemat', 3, 'posting'],
            'media' => ['Media lokal', 500000, 'Perkiraan ±Rp 250 rb per unggahan', 2, 'unggahan'],
            'ads_tofu' => ['Iklan tayangan video', 0, 'Tanpa iklan: TOFU diisi organik, KOL & media lokal', null, null],
        ],
        'mofu' => [
            'art_mofu' => ['Artikel membandingkan (AI)', 0, 'Gratis selama kuota Gemini cukup', null, 'artikel'],
            'reviews' => ['Ulasan Google', 0, 'Gratis, dilarang memberi hadiah', null, 'ulasan'],
            'maps' => ['Postingan Google Maps (AI)', 0, 'Gratis, wajib untuk tiap artikel terbit', null, 'postingan'],
            'kol_mofu' => ['Review jujur KOL (story)', 0, 'Biasanya satu paket dengan vlog KOL', 3, 'review'],
            'ads_mofu' => ['Iklan Meta: retargeting + bukti sosial lokal', 1200000, '±Rp 40 rb/hari · ulasan asli ke warga radius 5–10 km', null, null],
        ],
        'bofu' => [
            'art_local' => ['Artikel SEO lokal (AI)', 0, 'Gratis selama kuota Gemini cukup', null, 'artikel'],
            'ads_wa' => ['Iklan Meta klik-ke-WhatsApp', 1300000, '±Rp 43 rb/hari · audiens yang sudah kenal Mauku', null, null],
            'ads_search' => ['Google Search Ads', 1500000, 'Rp 50 rb/hari · jam buka, kata kunci lokal', null, null],
            'chat_ai' => ['Chat AI WhatsApp (Sendwia)', null, 'Isi biaya langganan Sendwia', null, 'chat'],
        ],
        'loyal' => [
            'remind' => ['Pengingat H-1 booking', 0, 'Termasuk langganan WhatsApp', null, 'booking'],
            'ask_review' => ['Survei kepuasan + link ulasan', 0, 'Gratis, dikirim otomatis setelah bayar', null, 'survei'],
            'followup' => ['Sapa ulang pelanggan lama', 0, 'Gratis, dari daftar Follow-up', null, 'pelanggan'],
            'apify' => ['Data asli KOL & ulasan (Apify)', 0, 'Gratis, kredit $5 per bulan', null, null],
        ],
    ];

    private static function saved(): array
    {
        $v = json_decode((string) Setting::get('funnel_budget'), true);

        return is_array($v) ? $v : [];
    }

    /** Anggaran per kanal (default + yang diubah pemilik) dan aktual bulan ini per tahap. */
    public static function budget(): array
    {
        $saved = self::saved();
        $m = self::mix();
        $from = self::period()['from'];
        $kol = ['tofu' => 0, 'mofu' => 0, 'bofu' => 0];
        foreach (KolPost::query()->where('posted_at', '>=', $from)->get(['goal', 'cost']) as $p) {
            $kol[array_key_exists((string) $p->goal, $kol) ? $p->goal : 'tofu'] += (int) $p->cost;
        }
        $out = [];
        foreach (self::BUDGET as $stage => $items) {
            $rows = [];
            foreach ($items as $k => [$label, $def, $note, $qty, $unit]) {
                $amt = array_key_exists($k, $saved) ? ($saved[$k] === null || $saved[$k] === '' ? null : (int) $saved[$k]) : $def;
                $q = $qty === null ? null : (array_key_exists($k.'_qty', $saved) && $saved[$k.'_qty'] !== null && $saved[$k.'_qty'] !== '' ? (int) $saved[$k.'_qty'] : $qty);
                $rows[$k] = ['label' => $label, 'amount' => $amt, 'free' => $amt === 0, 'note' => $note, 'qty' => $q, 'unit' => $unit];
            }
            $actual = $stage === 'loyal' ? null : ($m['ads'][$stage] ?? 0) + ($kol[$stage] ?? 0);
            $out[$stage] = ['items' => $rows, 'total' => (int) collect($rows)->sum('amount'), 'actual' => $actual,
                'unknown' => collect($rows)->contains('amount', null)];
        }

        return $out;
    }

    public static function budgetTotal(): int
    {
        return (int) collect(self::budget())->sum('total');
    }

    /** Porsi ideal iklan per tahap, dihitung dari rencana anggaran iklan (ads_*). */
    public static function adMix(): array
    {
        $n = ['tofu' => 0, 'mofu' => 0, 'bofu' => 0];
        foreach (self::budget() as $stage => $b) {
            foreach ($b['items'] as $k => $i) {
                if (str_starts_with($k, 'ads_') && isset($n[$stage])) {
                    $n[$stage] += (int) $i['amount'];
                }
            }
        }

        return array_sum($n) ? self::pct($n) : self::AD_MIX;
    }

    /** Rencana artikel per bulan dari jadwal artikel otomatis (null = jadwal mati). */
    public static function articlePlan(): ?int
    {
        $c = ArticleAutopilot::config();
        if (! $c['on'] || ! $c['days']) {
            return null;
        }

        return (int) round(count($c['days']) * $c['per_day'] * self::period()['days'] / 7); // dibagi per tahap di activities()
    }

    /** Postingan Instagram/TikTok Mauku (ditarik Apify bersama followers). */
    public static function socialPosts(Carbon $from): ?array
    {
        $raw = Setting::get('trust_posts');
        if (blank($raw)) {
            return null;
        }
        $posts = collect(json_decode((string) $raw, true) ?: [])->filter(fn ($p) => ! empty($p['t']) && Carbon::parse($p['t'])->gte($from));

        return ['n' => $posts->count(), 'views' => (int) $posts->sum('v')];
    }

    /**
     * Tabel Rencana · Aksi · Hasil per aktivitas marketing (bulan ini), dengan status kecepatan dan notifikasinya.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public static function activities(): array
    {
        $per = self::period();
        $from = $per['from'];
        $frac = $per['frac'];
        $b = self::budget();
        $t = self::targets();
        $a = self::actual();
        $n = fn ($v) => number_format((float) $v, 0, ',', '.');
        $rp = fn ($v) => 'Rp '.$n($v);
        $url = fn (string $class, bool $res = true) => rescue(fn () => $res ? $class::getUrl('index') : $class::getUrl(), null, false);

        // Artikel per tahap + kunjungan ke halamannya
        $intents = SeoKeyword::query()->pluck('intent', 'keyword');
        $pages = ['tofu' => [], 'mofu' => [], 'bofu' => []];
        foreach (SeoPage::query()->where('created_at', '>=', $from)->get(['slug', 'keyword']) as $pg) {
            $pages[self::ofIntent($intents[mb_strtolower((string) $pg->keyword)] ?? null)][] = '/artikel/'.$pg->slug;
        }
        $allPaths = SeoPage::query()->get(['slug', 'keyword'])->groupBy(fn ($pg) => self::ofIntent($intents[mb_strtolower((string) $pg->keyword)] ?? null))
            ->map(fn ($g) => $g->map(fn ($pg) => '/artikel/'.$pg->slug)->all());
        $visits = fn (string $s) => ($paths = $allPaths[$s] ?? []) ? Visit::query()->where('created_at', '>=', $from)->whereIn('landing', $paths) : null;
        $artPlan = self::articlePlan();
        $mixCfg = ArticleAutopilot::config()['mix'];
        $artShare = match ($mixCfg) {
            'lokal' => ['tofu' => 0, 'mofu' => 0, 'bofu' => 100],
            'edukasi' => ['tofu' => 100, 'mofu' => 0, 'bofu' => 0],
            default => self::CONTENT_MIX,
        };
        $artUrl = $url(SeoKeywordResource::class);
        $article = function (string $s, string $key, string $resultLabel, ?int $result) use ($pages, $artPlan, $artShare, $frac, $artUrl) {
            $plan = $artPlan === null ? null : (int) round($artPlan * $artShare[$s] / 100);
            $done = count($pages[$s]);
            $st = $artPlan === null ? 'setup' : self::pace($done, $plan, $frac);

            return ['key' => $key, 'plan_n' => $plan, 'done_n' => $done, 'status' => $st, 'url' => $artUrl,
                'action' => $done.' artikel dibuat', 'result' => $result === null ? '–' : $resultLabel.' '.number_format($result, 0, ',', '.'),
                'note' => $st === 'setup' ? 'Jadwal artikel otomatis mati: nyalakan di Target kata kunci › Jadwal.' : null];
        };

        // Iklan per tahap & platform bulan ini
        $ads = [];
        foreach (AdSpend::query()->where('date', '>=', $from->toDateString())->get() as $x) {
            $k = (self::ofCampaign($x->campaign) ?? 'none').'.'.$x->platform;
            $ads[$k] ??= ['spend' => 0, 'clicks' => 0, 'chats' => 0, 'conv' => 0];
            $ads[$k]['spend'] += (int) $x->spend;
            $ads[$k]['clicks'] += (int) $x->clicks;
            $ads[$k]['chats'] += (int) $x->chats;
            $ads[$k]['conv'] += (int) $x->conversions;
        }
        $anyAds = AdSpend::query()->exists();
        $adUrl = $url(AdSettings::class, false);
        $ad = function (string $key, string $stage, string $platform, string $res) use ($ads, $b, $frac, $anyAds, $adUrl, $rp, $n) {
            $plan = $b[$stage]['items'][$key]['amount'];
            $d = $ads[$stage.'.'.$platform] ?? ['spend' => 0, 'clicks' => 0, 'chats' => 0, 'conv' => 0];
            $st = ($plan > 0 && ! $anyAds) ? 'setup' : self::pace($d['spend'], $plan, $frac);
            $result = match ($res) {
                'chats' => $d['chats'] ? $n($d['chats']).' chat · '.$rp($d['spend'] / max(1, $d['chats'])).'/chat' : ($d['clicks'] ? $n($d['clicks']).' klik' : '–'),
                default => $d['clicks'] ? $n($d['clicks']).' klik'.($d['conv'] ? ' · '.$n($d['conv']).' konversi' : '') : '–',
            };

            return ['key' => $key, 'plan_n' => $plan, 'done_n' => $d['spend'], 'money' => true, 'status' => $st, 'url' => $adUrl,
                'action' => $d['spend'] ? 'Terpakai '.$rp($d['spend']) : 'Belum ada belanja', 'result' => $result,
                'note' => match ($st) {
                    'setup' => 'Data iklan belum tersambung: Iklan › Setup Iklan.',
                    'warn' => 'Ada belanja iklan di tahap ini padahal rencananya Rp 0.',
                    default => null,
                }];
        };

        // KOL & media lokal
        $kp = KolPost::query()->with('kol')->where('posted_at', '>=', $from)->get();
        $isMedia = fn ($p) => $p->kol && (in_array($p->kol->kind, Kol::MEDIA_KINDS, true) || in_array($p->kol->platform, ['media', 'komunitas'], true));
        $views = fn ($c) => (int) $c->sum(fn ($p) => $p->views_d7 ?: $p->views_d3 ?: $p->reach ?: 0);
        $kolUrl = $url(KolResource::class);
        $kolRow = function (string $key, string $stage, $list) use ($b, $frac, $views, $n, $kolUrl) {
            $plan = $b[$stage]['items'][$key]['qty'];
            $done = $list->count();

            return ['key' => $key, 'plan_n' => $plan, 'done_n' => $done, 'status' => self::pace($done, $plan, $frac), 'url' => $kolUrl,
                'action' => $done.' '.$b[$stage]['items'][$key]['unit'].' tayang', 'result' => $done ? $n($views($list)).' views' : '–', 'note' => null];
        };

        $social = self::socialPosts($from);
        $orgPlan = $b['tofu']['items']['organic']['qty'];
        $surveys = Survey::query()->whereNotNull('sent_at')->where('sent_at', '>=', $from);
        $sent = (clone $surveys)->count();
        $happy = (clone $surveys)->whereNotNull('min_rating')->where('min_rating', '>=', 4)->count();
        $scored = (clone $surveys)->whereNotNull('min_rating')->count();
        $bk = Booking::query()->where('created_at', '>=', $from)->where('status', '!=', 'batal');
        $bkN = (clone $bk)->count();
        $noShow = Booking::query()->where('date', '>=', $from->toDateString())->where('status', 'tidak_datang')->count();
        $reminded = Booking::query()->where('date', '>=', $from->toDateString())->whereNotNull('reminded_at')->count();
        $dueBk = Booking::query()->where('date', '>=', $from->toDateString())->where('date', '<=', now()->addDay()->toDateString())->where('status', '!=', 'batal')->count();
        $fu = CustomerFollowup::query()->where('date', '>=', $from->toDateString())->count();
        $published = SeoPage::query()->published()->where('published_at', '>=', $from)->count();
        $mapsDone = GbpPost::query()->where('status', 'posted')->where('posted_at', '>=', $from)->count();
        $convos = WaConversation::query()->where('created_at', '>=', $from)->count();
        $apifyAt = Setting::get('trust_sync_at');

        $rows = [
            'tofu' => [
                $article('tofu', 'art_edu', 'Pengunjung', ($q = $visits('tofu')) ? $q->distinct()->count('vid') : null),
                ['key' => 'organic', 'plan_n' => $orgPlan, 'done_n' => $social['n'] ?? null, 'url' => $url(TrustBuilding::class, false),
                    'status' => $social === null ? 'setup' : self::pace($social['n'], $orgPlan, $frac),
                    'action' => $social === null ? 'Belum terpantau' : $social['n'].' video diunggah', 'result' => $social && $social['n'] ? $n($social['views']).' views' : '–',
                    'note' => $social === null ? 'Terpantau otomatis setelah Apify & akun IG/TikTok diisi (Trust Building).' : null],
                $kolRow('kol_tofu', 'tofu', $kp->filter(fn ($p) => ! $isMedia($p) && ($p->goal ?? 'tofu') === 'tofu')),
                $kolRow('media', 'tofu', $kp->filter($isMedia)),
                $ad('ads_tofu', 'tofu', 'meta', 'clicks'),
            ],
            'mofu' => [
                $article('mofu', 'art_mofu', 'Pengunjung', ($q = $visits('mofu')) ? $q->distinct()->count('vid') : null),
                ['key' => 'reviews', 'plan_n' => (int) $t['reviews_new'], 'done_n' => $a['reviews_new'], 'url' => $url(GoogleReviews::class, false),
                    'status' => self::pace($a['reviews_new'], (float) $t['reviews_new'], $frac),
                    'action' => $sent.' permintaan ulasan terkirim', 'result' => $a['reviews_new'].' ulasan baru'.($a['rating'] ? ' · rating '.number_format($a['rating'], 1, ',', '.') : ''),
                    'note' => $sent === 0 ? 'Belum ada permintaan ulasan bulan ini: nyalakan survei otomatis setelah bayar.' : null],
                ['key' => 'maps', 'plan_n' => $published, 'done_n' => $mapsDone, 'url' => $url(GbpPostResource::class),
                    'status' => $published === 0 ? ($mapsDone ? 'ok' : 'info') : ($mapsDone >= $published ? 'done' : ($mapsDone ? 'kurang' : 'belum')),
                    'action' => $mapsDone.' postingan tayang', 'result' => ($p = SeoPage::mapsPending()) ? $p.' artikel belum diposting ke Maps' : 'Semua artikel sudah di Maps',
                    'note' => SeoPage::mapsPending() ? 'Wajib: setiap artikel terbit juga diposting ke Google Maps.' : null],
                $kolRow('kol_mofu', 'mofu', $kp->filter(fn ($p) => ($p->goal ?? '') === 'mofu')),
                $ad('ads_mofu', 'mofu', 'meta', 'chats'),
            ],
            'bofu' => [
                $article('bofu', 'art_local', 'Klik WA', ($q = $visits('bofu')) ? $q->where('wa_click', true)->distinct()->count('vid') : null),
                $ad('ads_wa', 'bofu', 'meta', 'chats'),
                $ad('ads_search', 'bofu', 'google', 'clicks'),
                ['key' => 'chat_ai', 'plan_n' => (int) $t['chats'], 'done_n' => $a['chats'], 'url' => $url(WaInbox::class, false),
                    'status' => self::pace($a['chats'], (float) $t['chats'], $frac),
                    'action' => $n($a['chats']).' chat masuk'.($convos ? ' · '.$n($convos).' dibalas sistem' : ''),
                    'result' => $n($bkN).' booking'.($a['conversion'] !== null ? ' · '.$a['conversion'].'% jadi booking' : ''), 'note' => null],
            ],
            'loyal' => [
                ['key' => 'remind', 'plan_n' => $dueBk, 'done_n' => $reminded, 'url' => $url(BookingResource::class),
                    'status' => $dueBk ? ($reminded >= 0.9 * $dueBk ? 'ok' : ($reminded ? 'kurang' : 'belum')) : 'info',
                    'action' => $reminded.' pengingat terkirim', 'result' => $noShow.' tidak datang', 'note' => $dueBk && ! $reminded ? 'Pengingat H-1 belum berjalan: isi kunci Sendwia & nomor WA.' : null],
                ['key' => 'ask_review', 'plan_n' => null, 'done_n' => $sent, 'url' => $url(GoogleReviews::class, false), 'status' => $sent ? 'ok' : 'belum',
                    'action' => $sent.' survei terkirim', 'result' => $scored ? round($happy / $scored * 100).'% puas' : '–',
                    'note' => $sent ? null : 'Survei setelah bayar belum terkirim bulan ini.'],
                ['key' => 'followup', 'plan_n' => null, 'done_n' => $fu, 'url' => $url(FollowupPage::class, false), 'status' => $fu ? 'ok' : 'belum',
                    'action' => $fu.' pelanggan disapa', 'result' => $a['repeat'] !== null ? $a['repeat'].'% datang lagi' : '–',
                    'note' => $fu ? null : 'Belum ada sapa ulang bulan ini: buka Follow-up pelanggan.'],
                ['key' => 'apify', 'plan_n' => null, 'done_n' => null, 'url' => $url(TrustBuilding::class, false),
                    'status' => ! Apify::enabled() ? 'setup' : ($apifyAt && (int) $apifyAt > now()->subDays(8)->timestamp ? 'ok' : 'kurang'),
                    'action' => $apifyAt ? 'Ditarik '.Carbon::createFromTimestamp((int) $apifyAt)->translatedFormat('d M') : 'Belum ditarik',
                    'result' => 'Rating, ulasan, followers, data KOL',
                    'note' => ! Apify::enabled() ? 'Sambungkan Apify (KOL & Media › Data asli).' : (($apifyAt && (int) $apifyAt > now()->subDays(8)->timestamp) ? null : 'Belum ditarik minggu ini: Trust Building › Perbarui sekarang.')],
            ],
        ];

        foreach ($rows as $stage => &$list) {
            foreach ($list as &$r) {
                $item = $b[$stage]['items'][$r['key']];
                $r += ['money' => false];
                $r['label'] = $item['label'];
                $r['budget'] = $item['amount'];
                $r['free'] = $item['free'];
                $r['budget_note'] = $item['note'];
                $r['plan'] = match (true) {
                    $r['key'] === 'maps' => 'Sama dengan artikel terbit ('.$n($r['plan_n']).')',
                    $r['money'] => $r['plan_n'] ? $rp($r['plan_n']) : 'Tidak dipakai',
                    $r['plan_n'] === null => $item['unit'] ? 'Otomatis' : 'Mingguan',
                    default => $n($r['plan_n']).' '.$item['unit'],
                };
                if (in_array($r['status'], ['kurang', 'belum'], true) && ! $r['note'] && $r['plan_n']) {
                    $need = max(0, $r['plan_n'] - (float) $r['done_n']);
                    $r['note'] = $r['money'] ? 'Belanja baru '.$rp($r['done_n']).' dari '.$rp($r['plan_n']).'; iklan mungkin terhenti atau data belum masuk.'
                        : 'Kurang '.$n($need).' '.$item['unit'].' lagi dalam '.$per['left'].' hari (±'.$n(ceil($need / max(1, $per['left']) * 7)).' per minggu).';
                }
            }
        }
        unset($list, $r);

        return $rows;
    }

    /** Notifikasi: aktivitas yang tertinggal, belum mulai, atau butuh setup. */
    public static function alerts(): array
    {
        return collect(self::activities())->flatMap(fn ($rows, $s) => collect($rows)
            ->filter(fn ($r) => in_array($r['status'], ['belum', 'kurang', 'setup', 'warn'], true))
            ->map(fn ($r) => ['stage' => $s, 'label' => $r['label'], 'status' => $r['status'], 'note' => $r['note'], 'url' => $r['url']]))
            ->values()->all();
    }

    /** Target utama + progres bulan ini, sebagai arahan WAJIB untuk setiap agen AI. */
    public static function aiGoal(bool $short = false): string
    {
        $per = self::period();
        $a = self::actual();
        $t = self::targets();
        $lines = [];
        foreach (['local_visitors' => 'pengunjung web lokal', 'kol_views' => 'tayangan KOL & media', 'reviews_new' => 'ulasan Google baru',
            'chats' => 'chat WhatsApp', 'bookings' => 'booking', 'home' => 'booking Home Care'] as $k => $l) {
            $v = $a[$k] ?? null;
            $st = self::pace($v, (float) ($t[$k] ?? 0), $per['frac']);
            $lines[] = "{$l}: {$v}/{$t[$k]}".($v !== null ? ' ('.($st === 'done' ? '' : 'proyeksi akhir bulan '.self::projection($v).', ').match ($st) {
                'done' => 'TERCAPAI', 'ok' => 'di jalur', 'belum' => 'BELUM MULAI', default => 'TERTINGGAL'
            }.')' : '');
        }
        $head = 'TUJUAN UTAMA: target marketing BULAN '.mb_strtoupper($per['label']).' tercapai (satuan target = per bulan; hari ke-'.$per['day'].' dari '.$per['days'].', sisa '.$per['left'].' hari). '
            .'Orientasi: akuisisi pelanggan lokal '.self::city().'.';
        if ($short) {
            return $head.' Progres: '.implode('; ', $lines).'.';
        }

        return $head."\nProgres target bulan ini:\n- ".implode("\n- ", $lines)."\n"
            .'Setiap saran WAJIB diarahkan agar target bulan ini tercapai: dahulukan target yang TERTINGGAL atau BELUM MULAI, sebut berapa yang kurang dan berapa per minggu yang dibutuhkan sampai akhir bulan.';
    }

    /** Ringkasan untuk laporan AI. */
    public static function summary(): array
    {
        $m = self::mix();
        $per = self::period();

        return [
            'orientasi' => 'akuisisi pelanggan lokal '.self::city(),
            'satuan_target' => 'per bulan ('.$per['label'].', hari ke-'.$per['day'].' dari '.$per['days'].')',
            'aktual_bulan_ini' => self::actual(),
            'target_bulan_ini' => self::targets(),
            'notifikasi' => collect(self::alerts())->map(fn ($x) => strtoupper($x['stage']).' '.$x['label'].': '.$x['status'].($x['note'] ? ' – '.$x['note'] : ''))->all(),
            'porsi_konten_aktual_%' => self::pct($m['content']),
            'porsi_konten_ideal_%' => self::CONTENT_MIX,
            'porsi_iklan_aktual_%' => self::pct($m['ads']),
            'porsi_iklan_ideal_%' => self::adMix(),
            'kampanye_iklan_belum_berlabel' => $m['unlabeled'],
            'anggaran_per_bulan' => collect(self::budget())->map(fn ($b) => ['total_rencana' => $b['total'], 'aktual_bulan_ini' => $b['actual'],
                'kanal' => collect($b['items'])->map(fn ($i) => $i['amount'] === null ? 'belum diisi' : ($i['free'] ? 'gratis' : $i['amount']))->all()])->all(),
        ];
    }
}
