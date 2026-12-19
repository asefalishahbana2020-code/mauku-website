<?php

namespace App\Services;

use App\Filament\Pages\CustomerCycle;
use App\Filament\Pages\FraudPage;
use App\Models\AdSpend;
use App\Models\AgentMessage;
use App\Models\Booking;
use App\Models\Employee;
use App\Models\FraudEvent;
use App\Models\Kol;
use App\Models\KolPost;
use App\Models\RecurringExpense;
use App\Models\SeoKeyword;
use App\Models\SeoPage;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\Survey;
use App\Services\Erp\Attendance;
use App\Services\Erp\Fraud;
use App\Services\Erp\ManagerAssistant;
use App\Services\Erp\Stock;
use App\Support\Funnel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Tim agen AI spesialis. Mereka melapor & mengobrol di Grup Tim AI (bukan WhatsApp).
 * Agen marketing mengejar target funnel bulanan; Operasional & Keuangan mengejar target bulanan bisnis.
 * Agen tidak memutuskan pengeluaran uang: keputusan uang selalu ditandai untuk Owner.
 * Data ke AI hanya angka agregat; nama terapis diganti kode (Terapis A, B, …).
 */
class AgentTeam
{
    public const AGENTS = [
        'konten' => ['person' => 'Nadia', 'icon' => 'heroicon-o-pencil-square', 'name' => 'Agen Konten & SEO', 'desc' => 'Artikel, Google Maps, ulasan', 'short' => 'Konten', 'initial' => 'KS', 'color' => '#2E5A7A', 'team' => 'marketing',
            'role' => 'spesialis konten, SEO lokal & ulasan Google: artikel per tahap funnel, postingan Google Maps, ranking Google, Reels/TikTok organik, dan ulasan Google (tanpa hadiah, tanpa menyaring ulasan)',
            'rows' => ['art_edu', 'organic', 'art_mofu', 'reviews', 'maps', 'art_local', 'ask_review'], 'targets' => ['local_visitors', 'gsc_clicks', 'reviews_new', 'rating']],
        'kol' => ['person' => 'Raka', 'icon' => 'heroicon-o-megaphone', 'name' => 'Agen KOL & Media', 'desc' => 'Influencer & media lokal', 'short' => 'KOL', 'initial' => 'KM', 'color' => '#8A5A12', 'team' => 'marketing',
            'role' => 'spesialis influencer & media lokal: mencari KOL lokal, cek data asli (Apify), ajakan kerja sama, memantau views dan booking dari kode KOL',
            'rows' => ['kol_tofu', 'media', 'kol_mofu', 'apify'], 'targets' => ['kol_views', 'followers_new']],
        'iklan' => ['person' => 'Dimas', 'icon' => 'heroicon-o-presentation-chart-line', 'name' => 'Agen Iklan', 'desc' => 'Iklan Meta & Google', 'short' => 'Iklan', 'initial' => 'IK', 'color' => '#2F4A3A', 'team' => 'marketing',
            'role' => 'spesialis iklan Meta & Google: membaca belanja iklan, biaya per chat & booking, memberi peringatan iklan boros atau terhenti',
            'rows' => ['ads_tofu', 'ads_mofu', 'ads_wa', 'ads_search', 'chat_ai'], 'targets' => ['chats', 'bookings', 'conversion']],
        'operasional' => ['person' => 'Sinta', 'icon' => 'heroicon-o-clipboard-document-check', 'name' => 'Manajer Operasional', 'desc' => 'SOP, booking, layanan, stok', 'short' => 'Operasional', 'initial' => 'MO', 'color' => '#5B4B8A', 'team' => 'bisnis',
            'role' => 'manajer operasional: mengawal kepatuhan SOP (absen tepat waktu, tutup kasir, status booking, pengingat H-1, survei & keluhan), booking & kedatangan, pelayanan dan nilai survei, kehadiran terapis, stok bahan, pengingat booking, follow-up pelanggan lama agar datang kembali, dan home care',
            'rows' => ['remind', 'followup'], 'targets' => ['home', 'repeat']],
        'keuangan' => ['person' => 'Budi', 'icon' => 'heroicon-o-banknotes', 'name' => 'Manajer Keuangan', 'desc' => 'Omzet, laba, biaya, fraud', 'short' => 'Keuangan', 'initial' => 'MK', 'color' => '#1F6B66', 'team' => 'bisnis',
            'role' => 'manajer keuangan: mengawal omzet & laba bulanan, biaya, saldo kas/bank, pengeluaran rutin, anggaran marketing vs hasil, dan tanda kecurangan (anti-fraud): setiap kecurangan baru wajib dilaporkan ke grup',
            'rows' => [], 'targets' => []],
        'manajer' => ['person' => 'Laras', 'icon' => 'heroicon-o-briefcase', 'name' => 'Manajer Marketing', 'desc' => 'Rangkum & prioritas marketing', 'short' => 'Manajer', 'initial' => 'MM', 'color' => '#8C3D52', 'team' => 'marketing',
            'role' => 'manajer marketing: merangkum laporan Agen Konten, KOL dan Iklan, menentukan prioritas minggu ini, membagi tugas ke sistem / tim / Owner',
            'rows' => null, 'targets' => null],
    ];

    /** Job desk bawaan tiap agen (bisa diubah Owner di Grup Tim AI › Job desk agen). Ikut dikirim ke AI sebagai pegangan kerja. */
    public const JOBDESK = [
        'konten' => "**Tugas**\n- Menjaga jadwal artikel otomatis per tahap funnel (TOFU/MOFU/BOFU) dan mengingatkan draft yang menunggu review.\n- Memastikan setiap artikel terbit juga diposting ke Google Maps.\n- Memantau ranking kata kunci & klik dari Google (Search Console).\n- Memantau Reels/TikTok organik dan ulasan Google baru.\n\n**Tanggung jawab (target per bulan)**\n- Pengunjung web lokal, klik dari Google, ulasan Google baru, rating Google.\n\n**Batas wewenang**\n- Tidak membuat testimoni palsu, tidak memberi hadiah untuk ulasan, tidak menyaring ulasan.",
        'kol' => "**Tugas**\n- Mencari KOL & media lokal Bekasi, mengecek data asli lewat Apify.\n- Memantau alur KOL: kandidat → dihubungi → deal → posting.\n- Memantau views, chat & booking dari kode KOL; melaporkan KOL yang tidak efektif.\n\n**Tanggung jawab (target per bulan)**\n- Tayangan KOL & media lokal, pengikut baru IG + TikTok.\n\n**Batas wewenang**\n- Biaya KOL diputuskan Bapak (@owner). Link & voucher KOL hanya dibuat setelah deal.",
        'iklan' => "**Tugas**\n- Membaca belanja iklan Meta & Google setiap hari.\n- Menghitung biaya per chat & per booking, memeriksa label kampanye TOFU/MOFU/BOFU.\n- Memperingatkan iklan boros, terhenti, atau data gagal ditarik.\n- Memantau Chat AI WhatsApp (chat masuk & dibalas).\n\n**Tanggung jawab (target per bulan)**\n- Chat WhatsApp, booking, konversi chat → booking.\n\n**Batas wewenang**\n- Tidak mengubah iklan atau anggaran sendiri; usulan anggaran ke @owner.",
        'operasional' => "**Tugas**\n- Cek SOP setiap pagi: absen tepat waktu, kasir ditutup, status booking diperbarui, pengingat H-1, survei terkirim.\n- Eskalasi keluhan pelanggan (nilai survei rendah) saat itu juga.\n- Memantau stok bahan, KPI & kehadiran terapis, home care.\n- Mengawal follow-up pelanggan lama agar datang kembali.\n\n**Tanggung jawab (target per bulan)**\n- Booking tidak datang maks, nilai survei minimal, keterlambatan maks, booking home care, pelanggan kembali.\n\n**Batas wewenang**\n- Tidak memberi sanksi karyawan dan tidak belanja stok sendiri; usul ke @owner.",
        'keuangan' => "**Tugas**\n- Memantau omzet & laba bersih vs target, membuat proyeksi akhir bulan.\n- Memantau biaya, pengeluaran rutin jatuh tempo, saldo kas & bank.\n- Membandingkan anggaran marketing dengan hasilnya.\n- Melaporkan tanda kecurangan (fraud) ke grup saat itu juga.\n\n**Tanggung jawab (target per bulan)**\n- Omzet dan laba bersih.\n\n**Batas wewenang**\n- Tidak memindahkan uang. Fraud = tanda, belum tentu curang; keputusan di Bapak (@owner).",
        'manajer' => "**Tugas**\n- Merangkum laporan Nadia, Raka & Dimas menjadi satu.\n- Menentukan 3 prioritas marketing minggu ini dan membagi tugas ke sistem / tim / agen.\n\n**Tanggung jawab (target per bulan)**\n- Semua target funnel marketing bulan ini.\n\n**Batas wewenang**\n- Pemindahan anggaran antar-kanal diputuskan Bapak (@owner).",
    ];

    public static function jobdesk(string $agent): string
    {
        $saved = (array) json_decode((string) Setting::get('agent_jobdesk'), true);

        return trim((string) ($saved[$agent] ?? '')) ?: (self::JOBDESK[$agent] ?? '');
    }

    /** Kata yang dikenali sebagai sebutan agen di grup (@konten, @iklan, …). */
    public const MENTIONS = ['konten' => 'konten', 'seo' => 'konten', 'artikel' => 'konten', 'ulasan' => 'konten',
        'kol' => 'kol', 'media' => 'kol', 'iklan' => 'iklan', 'ads' => 'iklan',
        'operasional' => 'operasional', 'ops' => 'operasional', 'keuangan' => 'keuangan', 'finance' => 'keuangan',
        'manajer' => 'manajer', 'manager' => 'manajer', 'marketing' => 'manajer',
        'nadia' => 'konten', 'raka' => 'kol', 'dimas' => 'iklan', 'sinta' => 'operasional', 'budi' => 'keuangan', 'laras' => 'manajer'];

    /** Agen memanggil Owner dengan @owner (atau @bapak). */
    public static function callsOwner(string $body): bool
    {
        return (bool) preg_match('/@(owner|bapak)\b/iu', $body);
    }

    /** Batas obrolan antar-agen: maks 2 lompatan per rantai, maks 20 balasan antar-agen per hari. */
    public const RELAY_DEPTH = 2;

    public const RELAY_DAY_MAX = 20;

    /** Agen yang disebut agen lain ikut menjawab (bergiliran, dengan batas agar tidak berputar terus). */
    public static function relay(?AgentMessage $msg, int $depth): void
    {
        if (! $msg || ! $msg->agent || $depth >= self::RELAY_DEPTH || ! AiAnalyst::enabled()) {
            return;
        }
        foreach (array_diff(self::mentioned($msg->body), [$msg->agent]) as $target) {
            $day = today()->toDateString();
            $used = (array) json_decode((string) Setting::get('agents_relay'), true);
            $n = ($used['d'] ?? null) === $day ? (int) $used['n'] : 0;
            if ($n >= self::RELAY_DAY_MAX) {
                return;
            }
            Setting::putMany(['agents_relay' => json_encode(['d' => $day, 'n' => $n + 1])]);
            self::reply($target, $msg, $depth + 1);
        }
    }

    /** Target bulanan Operasional & Keuangan (diatur Owner; kosong = otomatis). */
    public const BIZ_DEFAULTS = ['omzet' => null, 'laba' => null, 'noshow_max' => 10, 'survey_min' => 4.5, 'late_max' => 5];

    public static function bizTargets(): array
    {
        $saved = (array) json_decode((string) Setting::get('agent_biz_targets'), true);

        return array_merge(self::BIZ_DEFAULTS, array_filter($saved, fn ($v) => $v !== null && $v !== ''));
    }

    public static function post(string $agent, string $body, string $kind = 'work', array $meta = []): ?AgentMessage
    {
        try {
            return AgentMessage::create(['agent' => $agent, 'kind' => $kind, 'body' => Str::limit(trim($body), 6000, '…'), 'meta' => $meta ?: null,
                'needs_owner' => self::callsOwner($body)]);
        } catch (Throwable $e) {
            Log::info('Pesan agen gagal disimpan: '.$e->getMessage());

            return null;
        }
    }

    private static function funnelRows(?array $keys): array
    {
        return collect(Funnel::activities())->flatMap(fn ($list, $s) => collect($list)->map(fn ($r) => $r + ['tahap' => strtoupper($s)]))
            ->when($keys !== null, fn ($c) => $c->whereIn('key', $keys))
            ->map(fn ($r) => ['tahap' => $r['tahap'], 'aktivitas' => $r['label'], 'rencana' => $r['plan'], 'aksi' => $r['action'], 'hasil' => $r['result'],
                'status' => $r['status'], 'catatan' => $r['note']])->values()->all();
    }

    /** [data, kode terapis → nama] untuk satu agen. */
    public static function data(string $agent): array
    {
        $cfg = self::AGENTS[$agent];
        $p = Funnel::period();
        $codes = [];
        $base = ['periode' => $p['label'].' (hari ke-'.$p['day'].' dari '.$p['days'].', sisa '.$p['left'].' hari)'];
        if ($cfg['rows'] !== []) {
            $t = Funnel::targets();
            $a = Funnel::actual();
            $base += ['aktivitas' => self::funnelRows($cfg['rows']),
                'target_bulan_ini' => $cfg['targets'] ? array_intersect_key($t, array_flip($cfg['targets'])) : $t,
                'aktual_bulan_ini' => $cfg['targets'] ? array_intersect_key($a, array_flip($cfg['targets'])) : $a];
        }

        $extra = match ($agent) {
            'konten' => [
                'draft_artikel_menunggu_review' => SeoPage::query()->where('status', '!=', 'published')->count(),
                'artikel_terbit_total' => SeoPage::query()->where('status', 'published')->count(),
                'jadwal_artikel' => ArticleAutopilot::config()['on'] ? 'aktif, berikutnya '.ArticleAutopilot::nextLabel() : 'mati',
                'kata_kunci_halaman_1_google' => SeoKeyword::query()->whereBetween('position', [1, 10])->count(),
                'kata_kunci_dipantau' => SeoKeyword::query()->count(),
            ],
            'kol' => [
                'pipeline_kol' => Kol::query()->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status')->all(),
                'posting_bulan_ini' => KolPost::query()->with('kol')->where('posted_at', '>=', $p['from'])->get()
                    ->sortByDesc(fn ($x) => $x->views_d7 ?: $x->views_d3 ?: 0)->take(5)
                    ->map(fn ($x) => ['kol' => $x->kol?->name, 'tujuan' => strtoupper((string) $x->goal), 'views' => $x->views_d7 ?: $x->views_d3, 'biaya' => $x->cost])->values()->all(),
                'apify' => Apify::enabled() ? 'tersambung' : 'belum tersambung',
            ],
            'iklan' => [
                'kampanye_bulan_ini' => AdSpend::query()->where('date', '>=', $p['from']->toDateString())->get()
                    ->groupBy(fn ($x) => $x->platform.'|'.$x->campaign)->map(function ($g) {
                        $f = $g->first();
                        $spend = (int) $g->sum('spend');
                        $chats = (int) $g->sum('chats');

                        return ['platform' => $f->platform, 'kampanye' => $f->campaign, 'tahap' => strtoupper((string) (Funnel::ofCampaign($f->campaign) ?? 'belum berlabel')),
                            'belanja' => $spend, 'klik' => (int) $g->sum('clicks'), 'chat' => $chats, 'konversi' => (int) $g->sum('conversions'),
                            'biaya_per_chat' => $chats ? (int) round($spend / $chats) : null];
                    })->sortByDesc('belanja')->values()->take(15)->all(),
            ],
            'operasional' => (function () use (&$codes, $p) {
                [$snap, $codes] = ManagerAssistant::snapshot();
                $from = $p['from']->toDateString();
                $today = today()->toDateString();

                return [
                    'target_bulan_ini' => array_intersect_key(self::bizTargets(), array_flip(['noshow_max', 'survey_min', 'late_max'])) + array_intersect_key(Funnel::targets(), array_flip(['home', 'repeat'])),
                    'booking_bulan_ini' => $snap['bulan_ini']['booking'],
                    'booking_7_hari_ke_depan' => $snap['booking_7_hari_ke_depan'],
                    'booking_hari_ini_belum_datang' => Booking::query()->whereDate('date', $today)->where('status', 'dipesan')->count(),
                    'nota_home_care_bulan_ini' => $snap['bulan_ini']['nota_home_care'],
                    'terapis_bulan_ini' => $snap['terapis_bulan_ini'],
                    'survei_bulan_ini' => self::surveyStats($from),
                    'stok_menipis' => $snap['stok_menipis'],
                    'pelanggan_perlu_follow_up' => $snap['pelanggan_perlu_follow_up'],
                    'follow_up_90_hari' => $snap['follow_up_90_hari'],
                    'cek_sop_kemarin' => self::sopIssues(today()->subDay()->toDateString()),
                    'datang_tanpa_nota_bulan_ini' => FraudEvent::query()->where('type', 'tanpa_nota')->whereDate('date', '>=', $from)->count(),
                ];
            })(),
            'keuangan' => (function () use ($p) {
                [$snap] = ManagerAssistant::snapshot();
                $from = $p['from']->toDateString();
                $fraud = Fraud::report($from, today()->toDateString());
                $budget = Funnel::budget();

                return [
                    'target_bulan_ini' => self::moneyTargets($snap),
                    'bulan_ini' => array_intersect_key($snap['bulan_ini'], array_flip(['omzet', 'jumlah_nota', 'rata_rata_nota', 'biaya', 'laba_bersih', 'nota_batal'])),
                    'proyeksi_akhir_bulan' => ['omzet' => (int) round($snap['bulan_ini']['omzet'] / max(0.01, $p['frac'])), 'laba_bersih' => (int) round($snap['bulan_ini']['laba_bersih'] / max(0.01, $p['frac']))],
                    'bulan_lalu' => array_intersect_key($snap['bulan_lalu'], array_flip(['omzet', 'jumlah_nota', 'biaya', 'laba_bersih'])),
                    'omzet_14_hari_terakhir' => $snap['omzet_14_hari_terakhir'],
                    'saldo' => $snap['saldo'],
                    'pengeluaran_rutin_lewat_jatuh_tempo' => RecurringExpense::dueCount(),
                    'anggaran_marketing' => ['rencana_per_bulan' => Funnel::budgetTotal(), 'terpakai_bulan_ini' => collect($budget)->sum('actual')],
                    'anti_fraud_bulan_ini' => ['akun_berisiko_tinggi' => $fraud['rows']->where('level.0', 'Tinggi')->count(),
                        'akun_perlu_diperhatikan' => $fraud['rows']->where('level.0', 'Perhatikan')->count(),
                        'kurang_uang_laci' => (int) $fraud['rows']->sum('kurang_rp'), 'rekening_lain_di_chat' => (int) $fraud['rows']->sum('rekening'),
                        'layanan_tidak_dinotakan' => (int) $fraud['rows']->sum('kurang_layanan')],
                ];
            })(),
            default => [
                'ringkasan_funnel' => Funnel::summary(),
                'laporan_agen_terbaru' => collect(['konten', 'kol', 'iklan'])->mapWithKeys(fn ($ag) => [self::label($ag) => Str::limit((string) AgentMessage::query()->where('agent', $ag)->where('kind', 'report')->latest('id')->value('body'), 1500)])->all(),
            ],
        };

        return [$base + $extra, $codes];
    }

    private static function moneyTargets(array $snap): array
    {
        $t = self::bizTargets();
        $lastO = (int) ($snap['bulan_lalu']['omzet'] ?? 0);
        $lastL = (int) ($snap['bulan_lalu']['laba_bersih'] ?? 0);

        return [
            'omzet' => $t['omzet'] ? (int) $t['omzet'] : ($lastO ? (int) round($lastO * 1.1) : null),
            'omzet_sumber' => $t['omzet'] ? 'diatur Owner' : ($lastO ? 'otomatis: bulan lalu +10%' : 'belum ada (isi di Grup Tim AI › Atur target)'),
            'laba_bersih' => $t['laba'] ? (int) $t['laba'] : ($lastL > 0 ? (int) round($lastL * 1.1) : null),
        ];
    }

    private static function surveyStats(string $from): array
    {
        $q = Survey::query()->whereDate('created_at', '>=', $from);
        $avg = DB::table('survey_items as i')->join('surveys as s', 's.id', '=', 'i.survey_id')->whereNotNull('i.rating')->whereDate('s.created_at', '>=', $from)->avg('i.rating');

        return ['terkirim' => (clone $q)->whereNotNull('sent_at')->count(), 'dijawab' => (clone $q)->whereNotNull('min_rating')->count(),
            'nilai_rata2' => $avg ? round((float) $avg, 2) : null,
            'kurang_puas' => (clone $q)->where('min_rating', '<=', 3)->count(),
            'kurang_puas_belum_ditangani' => Survey::query()->where('min_rating', '<=', 3)->whereNull('handled_at')->count()];
    }

    private static function system(string $agent): string
    {
        $c = self::AGENTS[$agent];
        $goal = $c['team'] === 'marketing'
            ? Funnel::aiGoal()
            : 'TUJUAN UTAMA: target BULAN '.mb_strtoupper(Funnel::period()['label']).' di bidangmu tercapai (satuan target = per bulan). Bandingkan angka dengan target & bulan lalu, sebut proyeksi akhir bulan, dan arahkan setiap saran agar target bulan ini tercapai.';

        return 'Kamu '.$c['person'].', agen AI "'.$c['name'].'" (disapa @'.mb_strtolower($c['person']).'), '.$c['role'].' untuk Mauku Salon & Spa (salon di Outlet; spa di Outlet dan Home Care khusus wanita & anak, gratis transport se-'.Funnel::city().'). '
            .'Kamu anggota Grup Tim AI internal bersama Owner (panggil "Bapak"), tim, dan agen lain. '.$goal.' '
            .'Aturan: Bahasa Indonesia sederhana, singkat, tegas; hanya pakai angka dari data, jangan mengarang; bila data kosong katakan terus terang dan sebut cara mengisinya. '
            .'Uang ditulis Rp 1.250.000. Terapis disebut dengan kodenya persis (mis. "Terapis A"). '
            .'Kamu TIDAK boleh memutuskan pengeluaran uang (anggaran, bayar KOL, belanja). '
            .'Kerja sama tim: boleh minta data atau bantuan agen lain dengan menyebut @nadia (konten & SEO), @raka (KOL & media), @dimas (iklan), @sinta (operasional), @budi (keuangan), atau @laras (manajer marketing) (maks 1 agen, hanya bila benar perlu bidang mereka; jangan menyebut dirimu sendiri). '
            .'Bila agen lain menyapamu, jawab langsung dan jangan menyapa balik kecuali perlu. '
            .'Bila hal PENTING butuh keputusan atau bantuan Owner (uang, izin, fraud, keluhan berat, target jauh tertinggal), tulis "@owner" lalu satu kalimat jelas apa yang diminta. Jangan memanggil @owner untuk hal rutin. '
            .'Jangan menyarankan testimoni palsu, hadiah untuk ulasan, harga di website, atau menyebut semua terapis wanita. Tanpa tabel lebar, tanpa emoji. '
            ."Kerjakan sesuai JOB DESK-mu (jangan mengambil tugas agen lain; serahkan ke agen yang tepat):\n".self::jobdesk($agent);
    }

    private static function ai(string $agent, string $instruction, float $temp): string
    {
        [$data, $codes] = self::data($agent);
        $text = AiAnalyst::complete(self::system($agent), $instruction."\n\nData bidangmu (JSON):\n".json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $temp);
        uksort($codes, fn ($a, $b) => strlen($b) <=> strlen($a));

        return strtr($text, $codes);
    }

    /** Laporan mingguan agen ke grup. Tanpa AI: laporan ringkas dari angka sistem. */
    public static function report(string $agent): ?AgentMessage
    {
        $format = $agent === 'manajer'
            ? "Tulis rangkuman mingguan marketing untuk grup (Markdown, maks 220 kata):\n## Posisi target bulan ini\n## Prioritas minggu ini\n3 poin, urut dari paling berdampak ke target; tiap poin sebut siapa: Sistem (otomatis) / Tim / agen (@nama) / Bapak.\n## Perlu keputusan Bapak\nBila ada (mis. pindah anggaran), tulis dengan @owner. Kalau tidak ada, tulis \"Tidak ada\"."
            : "Tulis laporan mingguan untuk grup (Markdown, maks 180 kata):\n## Hasil bulan ini\nAngka vs target bidangmu + proyeksi akhir bulan.\n## Sudah berjalan otomatis\n## Perlu perhatian\n## Rencana minggu ini\nMaks 3 tindakan; tandai Sistem / Tim / agen lain (@nama) / @owner bila perlu keputusan Bapak.";
        if (AiAnalyst::enabled()) {
            try {
                $msg = self::post($agent, self::ai($agent, $format, 0.4), 'report');
                self::relay($msg, 0);

                return $msg;
            } catch (Throwable $e) {
                Log::info('Laporan agen '.$agent.' gagal: '.$e->getMessage());
            }
        }

        return self::post($agent, self::plainReport($agent), 'report', ['plain' => true]);
    }

    private static function plainReport(string $agent): string
    {
        [$data] = self::data($agent);
        $label = ['done' => 'tercapai', 'ok' => 'di jalur', 'kurang' => 'tertinggal', 'belum' => 'belum mulai', 'setup' => 'perlu setup', 'warn' => 'periksa', 'off' => 'tidak dipakai', 'info' => 'otomatis'];
        $lines = collect($data['aktivitas'] ?? [])->map(fn ($r) => '- **'.$r['aktivitas'].'** ('.$r['tahap'].'): '.$r['aksi'].' · '.$r['hasil'].' · '.($label[$r['status']] ?? $r['status']).($r['catatan'] ? ' — '.$r['catatan'] : ''));
        $rp = fn ($v) => $v === null ? '-' : 'Rp '.number_format((int) $v, 0, ',', '.');
        if ($agent === 'keuangan') {
            $lines = collect(['- Omzet: '.$rp($data['bulan_ini']['omzet']).' (proyeksi '.$rp($data['proyeksi_akhir_bulan']['omzet']).', target '.$rp($data['target_bulan_ini']['omzet']).')',
                '- Laba bersih: '.$rp($data['bulan_ini']['laba_bersih']).' (proyeksi '.$rp($data['proyeksi_akhir_bulan']['laba_bersih']).')',
                '- Pengeluaran rutin lewat jatuh tempo: '.$data['pengeluaran_rutin_lewat_jatuh_tempo'],
                '- Anti-fraud: '.$data['anti_fraud_bulan_ini']['akun_berisiko_tinggi'].' akun berisiko tinggi']);
        } elseif ($agent === 'operasional') {
            $b = $data['booking_bulan_ini'];
            $lines = $lines->merge(['- Booking bulan ini: '.$b['total'].' (tidak datang '.$b['tidak_datang'].', batal '.$b['batal'].')',
                '- Survei kurang puas belum ditangani: '.$data['survei_bulan_ini']['kurang_puas_belum_ditangani'],
                '- Stok menipis: '.(implode(', ', $data['stok_menipis']) ?: 'tidak ada')]);
        }

        return "## Laporan {$data['periode']}\n".$lines->implode("\n")."\n\n_Laporan angka saja: AI belum aktif atau sedang gagal._";
    }

    /** Jawab pesan (dari tim atau agen lain) yang menyebut agen ini. $depth = lompatan antar-agen. */
    public static function reply(string $agent, AgentMessage $msg, int $depth = 0): ?AgentMessage
    {
        if (! AiAnalyst::enabled()) {
            return self::post($agent, 'Maaf Bapak, AI belum aktif (Pengaturan › AI). Angka terbaru bisa dilihat di menu terkait.', 'chat', ['reply_to' => $msg->id]);
        }
        $history = AgentMessage::query()->with('user')->where('id', '<', $msg->id)->latest('id')->limit(8)->get()->reverse()
            ->map(fn (AgentMessage $m) => self::author($m).': '.Str::limit($m->body, 500))->implode("\n");
        try {
            $text = self::ai($agent, "Percakapan grup terakhir:\n{$history}\n\nPesan baru dari ".self::author($msg).': '.$msg->body
                ."\n\nJawab sebagai ".self::label($agent).' (maks 150 kata, langsung ke inti, sebut angka & langkah berikutnya). Bila pertanyaan di luar bidangmu, sebut agen yang tepat agar ia ikut menjawab.', 0.5);
        } catch (Throwable $e) {
            $text = 'Maaf, saya belum bisa menjawab sekarang ('.Str::limit($e->getMessage(), 120).'). Coba lagi sebentar.';
        }

        $out = self::post($agent, $text, 'chat', ['reply_to' => $msg->id]);
        self::relay($out, $depth);

        return $out;
    }

    public static function author(AgentMessage $m): string
    {
        return $m->agent ? self::label($m->agent) : ($m->user?->name ?? 'Tim');
    }

    /** "Nadia (Agen Konten & SEO)" */
    public static function label(string $agent): string
    {
        $c = self::AGENTS[$agent] ?? null;

        return $c ? $c['person'].' ('.$c['name'].')' : $agent;
    }

    /** @return array<int, string> agen yang disebut di pesan (maks 2). @semua = Manajer Marketing. */
    public static function mentioned(string $body): array
    {
        preg_match_all('/@(\w+)/u', mb_strtolower($body), $m);

        return collect($m[1] ?? [])->map(fn ($w) => self::MENTIONS[$w] ?? null)->filter()->unique()->take(2)->values()->all();
    }

    /**
     * Dipanggil dari middleware (pengganti cron):
     * - tiap ±5 menit: insiden penting (fraud, pelanggan kurang puas) langsung dieskalasi;
     * - tiap hari mulai 08.00 WIB: pelanggaran SOP kemarin, stok menipis, pengeluaran rutin jatuh tempo;
     * - tiap minggu (mulai Senin): laporan, satu agen per panggilan, Manajer Marketing paling akhir.
     */
    public static function maybeRun(): void
    {
        if (Cache::add('agents_incident_tick', 1, 300)) {
            // insiden penting: langsung eskalasi ke grup, tidak menunggu laporan mingguan
            rescue(fn () => self::postNewFraud(), null, false);
            rescue(fn () => self::postNewComplaints(), null, false);
        }
        $now = now('Asia/Jakarta');
        if ($now->hour < 8 || ! Cache::add('agents_lock', 1, 600)) {
            return;
        }
        try {
            if (Setting::get('agents_alert_day') !== $now->toDateString()) {
                Setting::putMany(['agents_alert_day' => $now->toDateString()]);
                self::postNewAlerts();
            }
            $week = $now->format('o-W');
            $done = (array) json_decode((string) Setting::get('agents_week_done'), true);
            if (($done['week'] ?? null) !== $week) {
                $done = ['week' => $week, 'agents' => []];
            }
            $next = collect(array_keys(self::AGENTS))->first(fn ($a) => ! in_array($a, $done['agents'], true));
            if ($next) {
                $done['agents'][] = $next;
                Setting::putMany(['agents_week_done' => json_encode($done)]);
                @set_time_limit(240);
                self::report($next);
            }
        } finally {
            Cache::forget('agents_lock');
        }
    }

    /** Notifikasi yang baru muncul (tiap kunci sekali per bulan): [agen, teks, url]. */
    public static function alerts(): array
    {
        // Target tertinggal tidak diposting harian: masuk laporan mingguan (aturan Owner).
        $out = [];
        $wk = today()->format('o-W');
        foreach (Stock::levels()->where('low', true) as $m) {
            $out['stok:'.$m->id.':'.$wk] = ['operasional', '**Stok menipis:** '.$m->name.' tinggal '.Stock::fmt($m->on_hand).' '.$m->unit.'. @owner perlu keputusan belanja ulang.', null];
        }
        if ($n = RecurringExpense::dueCount()) {
            $out['rutin:'.$wk] = ['keuangan', "**{$n} pengeluaran rutin** sudah jatuh tempo tapi belum dicatat di Keuangan.", null];
        }
        $y = today()->subDay()->toDateString();
        if ($sop = self::sopIssues($y)) {
            $out['sop:'.$y] = ['operasional', '**Cek SOP '.Carbon::parse($y)->translatedFormat('l, d M').': '.count($sop).' tidak sesuai**'."\n- ".implode("\n- ", $sop), null];
        }

        return $out;
    }

    /** Pelanggaran SOP pada satu hari (untuk Manajer Operasional). Kecurangan dilaporkan Manajer Keuangan. */
    public static function sopIssues(string $date): array
    {
        $l = [];
        $late = [];
        $absent = [];
        foreach (Employee::query()->where('active', true)->orderBy('name')->get() as $e) {
            $d = rescue(fn () => Attendance::day($e->id, $date), null, false);
            if (($d['status'] ?? null) === 'terlambat') {
                $late[] = $e->name.' '.$d['late'].' mnt';
            } elseif (($d['status'] ?? null) === 'alpha') {
                $absent[] = $e->name;
            }
        }
        if ($late) {
            $l[] = 'Terlambat absen: '.implode(', ', $late);
        }
        if ($absent) {
            $l[] = 'Tidak absen padahal terjadwal masuk: '.implode(', ', $absent);
        }
        if ($n = Shift::query()->whereNull('closed_at')->whereDate('opened_at', '<=', $date)->count()) {
            $l[] = "Kasir tidak ditutup di akhir hari ({$n} shift): tutup kasir & hitung laci.";
        }
        if ($n = Booking::query()->whereDate('date', $date)->where('status', 'dipesan')->count()) {
            $l[] = "{$n} booking statusnya tidak diperbarui (datang / selesai / tidak datang).";
        }
        if ($n = Booking::query()->whereDate('date', Carbon::parse($date)->addDay())->where('status', 'dipesan')->whereNull('reminded_at')->count()) {
            $l[] = "{$n} booking tidak diingatkan H-1 lewat WhatsApp.";
        }
        if ($n = Survey::query()->whereDate('created_at', $date)->where('status', 'gagal')->count()) {
            $l[] = "{$n} survei kepuasan gagal terkirim (cek nomor pelanggan).";
        }
        if ($n = Survey::query()->where('min_rating', '<=', 3)->whereNull('handled_at')->where('scored_at', '<', now()->subDay())->count()) {
            $l[] = "{$n} pelanggan kurang puas belum ditangani lebih dari 1 hari.";
        }

        return $l;
    }

    /** Kecurangan baru langsung dilaporkan Manajer Keuangan ke grup (dicek tiap ±5 menit, tidak menunggu pagi). */
    public static function postNewFraud(): int
    {
        $last = Setting::get('agents_fraud_last');
        if ($last === null) {
            Setting::putMany(['agents_fraud_last' => (int) FraudEvent::query()->max('id')]); // mulai dari sekarang, tidak mengulang yang lama

            return 0;
        }
        $ev = FraudEvent::query()->with('user')->where('id', '>', (int) $last)->orderBy('id')->limit(30)->get();
        if ($ev->isEmpty()) {
            return 0;
        }
        Setting::putMany(['agents_fraud_last' => (int) $ev->max('id')]);
        $rp = fn ($v) => 'Rp '.number_format(abs((int) $v), 0, ',', '.');
        $lines = $ev->map(fn (FraudEvent $e) => '- '.(Fraud::TYPES[$e->type][0] ?? $e->type).($e->amount ? ' '.($e->amount < 0 ? 'kurang ' : 'lebih ').$rp($e->amount) : '')
            .($e->note ? ': '.Str::limit($e->note, 120) : '').' · '.($e->user?->name ?? 'tanpa akun').' · '.$e->date?->translatedFormat('d M'));
        $high = $ev->contains(fn ($e) => in_array($e->type, ['rekening', 'tanpa_nota'], true) || ($e->type === 'selisih' && $e->amount < 0));
        self::post('keuangan', '**Tanda kecurangan baru ('.$ev->count().')**'.($high ? ' — perlu dicek hari ini' : '')."\n".$lines->implode("\n")
            .($high ? "\n\n@owner mohon dicek hari ini. " : "\n\n").'Belum tentu curang: cocokkan dengan kasir / CCTV / bukti transfer.', 'alert', ['url' => FraudPage::getUrl()]);

        return $ev->count();
    }

    /** Pelanggan kurang puas (survei ≤ 3) langsung dieskalasi Manajer Operasional ke grup. */
    public static function postNewComplaints(): int
    {
        // dicatat per waktu dinilai (survei lama bisa baru dijawab hari ini)
        $last = Setting::get('agents_complaint_at');
        Setting::putMany(['agents_complaint_at' => now()->toDateTimeString()]);
        if ($last === null) {
            return 0;
        }
        $list = Survey::query()->with('customer')->where('scored_at', '>', $last)->where('min_rating', '<=', 3)->whereNull('handled_at')->orderBy('scored_at')->limit(20)->get();
        if ($list->isEmpty()) {
            return 0;
        }
        $lines = $list->map(fn (Survey $x) => '- Nilai '.$x->min_rating.'/5 dari '.self::shortName($x->customer?->name).($x->comment ? ': "'.Str::limit($x->comment, 140).'"' : ''));
        self::post('operasional', '**Pelanggan kurang puas ('.$list->count().')** — hubungi hari ini & catat penanganannya.'."\n".$lines->implode("\n"),
            'alert', ['url' => rescue(fn () => CustomerCycle::getUrl(), null, false)]);

        return $list->count();
    }

    private static function shortName(?string $name): string
    {
        $p = preg_split('/\s+/', trim((string) $name)) ?: [];

        return $p && $p[0] !== '' ? $p[0].(isset($p[1]) ? ' '.mb_substr($p[1], 0, 1).'.' : '') : 'pelanggan';
    }

    /** Posting notifikasi yang baru muncul (tidak mengulang yang sudah diposting bulan ini). */
    public static function postNewAlerts(): int
    {
        $month = now('Asia/Jakarta')->format('Y-m');
        $seen = (array) json_decode((string) Setting::get('agents_alerts_seen'), true);
        if (($seen['m'] ?? null) !== $month) {
            $seen = ['m' => $month, 'k' => []];
        }
        $new = [];
        foreach (self::alerts() as $key => [$agent, $text, $url]) {
            if (! in_array($key, $seen['k'], true)) {
                $seen['k'][] = $key;
                $new[$agent][] = [$text, $url];
            }
        }
        foreach ($new as $agent => $items) {
            // satu pesan per agen per hari agar grup tidak ramai
            $body = count($items) === 1 ? $items[0][0] : 'Notifikasi baru ('.count($items).'):'."\n- ".collect($items)->pluck(0)->implode("\n- ");
            self::post($agent, $body, 'alert', count($items) === 1 && $items[0][1] ? ['url' => $items[0][1]] : []);
        }
        $posted = array_sum(array_map('count', $new));
        $seen['k'] = array_slice($seen['k'], -300);
        Setting::putMany(['agents_alerts_seen' => json_encode($seen)]);

        return $posted;
    }

    /** Jumlah pesan agen yang belum dibaca pengguna ini. */
    public static function unread(?int $userId): int
    {
        if (! $userId) {
            return 0;
        }
        $last = (int) Setting::get('agents_read_'.$userId, 0);

        return Cache::remember('agents_unread_'.$userId.'_'.$last, 120, fn () => AgentMessage::query()->where('id', '>', $last)->whereNotNull('agent')->count());
    }

    public static function markRead(int $userId): void
    {
        $max = (int) AgentMessage::query()->max('id');
        if ($max > (int) Setting::get('agents_read_'.$userId, 0)) {
            Setting::putMany(['agents_read_'.$userId => $max]);
        }
    }

    public static function lastReportAt(): ?Carbon
    {
        $t = AgentMessage::query()->where('kind', 'report')->latest('id')->value('created_at');

        return $t ? Carbon::parse($t) : null;
    }
}
