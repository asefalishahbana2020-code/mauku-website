<?php

namespace App\Support;

use App\Models\AdSpend;
use App\Models\Booking;
use App\Models\GbpPost;
use App\Models\KolPost;
use App\Models\Review;
use App\Models\SeoKeyword;
use App\Models\SeoPage;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\Visit;
use App\Models\WaConversation;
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

    public const AD_MIX = ['tofu' => 20, 'mofu' => 30, 'bofu' => 50];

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

    /** Angka aktual 30 hari terakhir, ditarik dari data sistem. */
    public static function actual(int $days = 30): array
    {
        $from = now()->subDays($days);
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

    /** Jumlah konten & belanja iklan per tahap, 30 hari terakhir. */
    public static function mix(int $days = 30): array
    {
        $from = now()->subDays($days);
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

    /** Ringkasan untuk laporan AI. */
    public static function summary(): array
    {
        $m = self::mix();

        return [
            'orientasi' => 'akuisisi pelanggan lokal '.self::city(),
            'aktual_30_hari' => self::actual(),
            'target' => self::targets(),
            'porsi_konten_aktual_%' => self::pct($m['content']),
            'porsi_konten_ideal_%' => self::CONTENT_MIX,
            'porsi_iklan_aktual_%' => self::pct($m['ads']),
            'porsi_iklan_ideal_%' => self::AD_MIX,
            'kampanye_iklan_belum_berlabel' => $m['unlabeled'],
        ];
    }
}
