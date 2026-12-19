<?php

namespace App\Services;

use App\Filament\Clusters\GoogleMaps;
use App\Filament\Clusters\KolMedia;
use App\Filament\Pages\AdAnalytics;
use App\Filament\Pages\AdGuide;
use App\Filament\Pages\AdSettings;
use App\Filament\Pages\AgentGroup;
use App\Filament\Pages\AiAssistant;
use App\Filament\Pages\AiReports;
use App\Filament\Pages\AttendanceBoard;
use App\Filament\Pages\BackupPage;
use App\Filament\Pages\Cashier;
use App\Filament\Pages\Commissions;
use App\Filament\Pages\CsSettings;
use App\Filament\Pages\CustomerAnalysisPage;
use App\Filament\Pages\CustomerCycle;
use App\Filament\Pages\DailyReportPage;
use App\Filament\Pages\FinancePage;
use App\Filament\Pages\FollowupPage;
use App\Filament\Pages\FraudPage;
use App\Filament\Pages\FunnelPage;
use App\Filament\Pages\GaSettings;
use App\Filament\Pages\GoogleReviews;
use App\Filament\Pages\GscSettings;
use App\Filament\Pages\KolReport;
use App\Filament\Pages\KpiPage;
use App\Filament\Pages\MarketTargetPage;
use App\Filament\Pages\MyAttendance;
use App\Filament\Pages\PayrollPage;
use App\Filament\Pages\ReconcilePage;
use App\Filament\Pages\ReferralPage;
use App\Filament\Pages\ScheduleMonth;
use App\Filament\Pages\Settings\CashierSettings;
use App\Filament\Pages\Settings\FinanceSettings;
use App\Filament\Pages\Settings\FraudSettings;
use App\Filament\Pages\Settings\HoursSettings;
use App\Filament\Pages\Settings\LoyaltySettings;
use App\Filament\Pages\Settings\MessageSettings;
use App\Filament\Pages\SimulationPage;
use App\Filament\Pages\SiteSettings;
use App\Filament\Pages\TechSettings;
use App\Filament\Pages\ThemeSettings;
use App\Filament\Pages\TherapistCalendar;
use App\Filament\Pages\TrustBuilding;
use App\Filament\Pages\Tutorial;
use App\Filament\Pages\WaInbox;
use App\Filament\Pages\WebPages;
use App\Filament\Pages\WebThemeSettings;
use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\Faqs\FaqResource;
use App\Filament\Resources\GalleryImages\GalleryImageResource;
use App\Filament\Resources\GbpPosts\GbpPostResource;
use App\Filament\Resources\GiftVouchers\GiftVoucherResource;
use App\Filament\Resources\KolPosts\KolPostResource;
use App\Filament\Resources\Kols\KolResource;
use App\Filament\Resources\Kols\MediaResource;
use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\Materials\MaterialResource;
use App\Filament\Resources\MembershipTiers\MembershipTierResource;
use App\Filament\Resources\Packages\PackageResource;
use App\Filament\Resources\Perks\PerkResource;
use App\Filament\Resources\Promos\PromoResource;
use App\Filament\Resources\RankKeywords\RankKeywordResource;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Filament\Resources\SeoKeywords\SeoKeywordResource;
use App\Filament\Resources\SeoPages\SeoPageResource;
use App\Filament\Resources\Services\ServiceResource;
use App\Filament\Resources\Stats\StatResource;
use App\Filament\Resources\Transactions\TransactionResource;
use App\Filament\Resources\Treatments\TreatmentResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\AdSpend;
use App\Models\AgentMessage;
use App\Models\Booking;
use App\Models\Employee;
use App\Models\FraudEvent;
use App\Models\Kol;
use App\Models\KolPost;
use App\Models\Promo;
use App\Models\RecurringExpense;
use App\Models\ScheduleOverride;
use App\Models\SeoKeyword;
use App\Models\SeoPage;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\Survey;
use App\Models\Treatment;
use App\Models\User;
use App\Models\Visit;
use App\Models\WorkSchedule;
use App\Services\CsWa\Sendwia;
use App\Services\Erp\Attendance;
use App\Services\Erp\Fraud;
use App\Services\Erp\ManagerAssistant;
use App\Services\Erp\Referral;
use App\Services\Erp\Simulation;
use App\Services\Erp\Stock;
use App\Support\Funnel;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard;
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
        'konten' => ['person' => 'Nadia', 'icon' => 'heroicon-o-pencil-square', 'name' => 'Agen Konten & SEO', 'desc' => 'SEO, website, Google Maps, ulasan', 'short' => 'Konten', 'initial' => 'KS', 'color' => '#2E5A7A', 'team' => 'marketing',
            'role' => 'spesialis konten, SEO lokal, isi website & reputasi: artikel per tahap funnel, ranking Google & Search Console, postingan & posisi Google Maps, Reels/TikTok organik & pengikut, ulasan Google (tanpa hadiah, tanpa menyaring ulasan)',
            'rows' => ['art_edu', 'organic', 'art_mofu', 'reviews', 'maps', 'art_local', 'ask_review'], 'targets' => ['local_visitors', 'gsc_clicks', 'reviews_new', 'rating', 'followers_new']],
        'kol' => ['person' => 'Raka', 'icon' => 'heroicon-o-megaphone', 'name' => 'Agen KOL & Media', 'desc' => 'Influencer & media lokal', 'short' => 'KOL', 'initial' => 'KM', 'color' => '#8A5A12', 'team' => 'marketing',
            'role' => 'spesialis influencer & media lokal: target market, mencari KOL & media lokal, cek data asli (Apify), ajakan kerja sama sampai posting, memantau views, chat & booking dari kode KOL',
            'rows' => ['kol_tofu', 'media', 'kol_mofu', 'apify'], 'targets' => ['kol_views']],
        'iklan' => ['person' => 'Dimas', 'icon' => 'heroicon-o-presentation-chart-line', 'name' => 'Agen Iklan & Konversi', 'desc' => 'Iklan, funnel, leads & chat WA', 'short' => 'Iklan', 'initial' => 'IK', 'color' => '#2F4A3A', 'team' => 'marketing',
            'role' => 'spesialis iklan & konversi: pemegang Funnel Lokal (pengganti Manajer Marketing: menyusun prioritas marketing mingguan), iklan Meta & Google, asal pelanggan (leads), Chat WhatsApp & Chat AI, serta promo/paket/voucher sebagai penawaran',
            'rows' => ['ads_tofu', 'ads_mofu', 'ads_wa', 'ads_search', 'chat_ai'], 'targets' => ['chats', 'bookings', 'conversion']],
        'operasional' => ['person' => 'Sinta', 'icon' => 'heroicon-o-clipboard-document-check', 'name' => 'Manajer Operasional', 'desc' => 'SOP, booking, karyawan, pelanggan, stok', 'short' => 'Operasional', 'initial' => 'MO', 'color' => '#5B4B8A', 'team' => 'bisnis',
            'role' => 'manajer operasional: mengawal kasir & booking, karyawan (jadwal, absensi, kinerja), pelanggan (siklus, survei, follow-up, member), layanan & stok, serta kesehatan sistem (backup, data simulasi, koneksi WA & AI); kepatuhan SOP (absen tepat waktu, tutup kasir, status booking, pengingat H-1, survei & keluhan), booking & kedatangan, pelayanan dan nilai survei, kehadiran terapis, stok bahan, pengingat booking, follow-up pelanggan lama agar datang kembali, dan home care',
            'rows' => ['remind', 'followup'], 'targets' => ['home', 'repeat']],
        'keuangan' => ['person' => 'Budi', 'icon' => 'heroicon-o-banknotes', 'name' => 'Manajer Keuangan', 'desc' => 'Keuangan, gaji, komisi, fraud', 'short' => 'Keuangan', 'initial' => 'MK', 'color' => '#1F6B66', 'team' => 'bisnis',
            'role' => 'manajer keuangan: mengawal omzet & laba bulanan, biaya, saldo kas/bank, pengeluaran rutin, komisi, penggajian, kasbon & rekonsiliasi, diskon/cashback/saldo member, anggaran marketing vs hasil, kontrol akses & riwayat perubahan, dan tanda kecurangan (anti-fraud): setiap kecurangan baru wajib dilaporkan ke grup',
            'rows' => [], 'targets' => []],
    ];

    /** Job desk bawaan tiap agen (bisa diubah Owner di Grup Tim AI › Job desk agen). Ikut dikirim ke AI sebagai pegangan kerja. */
    public const JOBDESK = [
        'konten' => "**Dipantau agen (Nadia, AI)**\n- Menjaga jadwal artikel otomatis per tahap funnel (TOFU/MOFU/BOFU) dan mengingatkan draft yang menunggu review.\n- Memastikan setiap artikel terbit juga diposting ke Google Maps; memantau posisi Google Maps.\n- Memantau ranking kata kunci, halaman terindeks & klik dari Google (Search Console, Google Analytics).\n- Memantau Reels/TikTok organik, pengikut baru, dan ulasan Google (Trust Building).\n- Menjaga isi website tetap segar: layanan utama, keunggulan, angka pencapaian, FAQ, galeri, ulasan di website.\n\n**Dikerjakan tim (manusia)**\n- Bapak/admin: review & menerbitkan draft artikel dan postingan Google Maps.\n- Tim konten: membuat & mengunggah video Reels/TikTok.\n- Bapak/admin: membalas ulasan Google, mengisi isi website.\n\n**Tanggung jawab (target per bulan)**\n- Pengunjung web lokal, klik dari Google, ulasan Google baru, rating Google, pengikut baru IG + TikTok.\n\n**Batas wewenang**\n- Tidak membuat testimoni palsu, tidak memberi hadiah untuk ulasan, tidak menyaring ulasan, tidak mencantumkan harga di website.",
        'kol' => "**Dipantau agen (Raka, AI)**\n- Menjaga Target Market (kota, usia, minat) sebagai dasar memilih KOL & media.\n- Mencari KOL & media lokal, mengecek data asli lewat Apify (followers, views, engagement, akun palsu).\n- Memantau alur KOL: kandidat → dihubungi → deal → posting → laporan.\n- Memantau views, chat & booking dari kode KOL; melaporkan KOL yang tidak efektif.\n\n**Dikerjakan tim (manusia)**\n- Bapak/tim: menghubungi, bernegosiasi & deal dengan KOL/media.\n- Tim: mengatur jadwal kunjungan KOL/media dan membayar biaya yang sudah disetujui Bapak.\n\n**Tanggung jawab (target per bulan)**\n- Tayangan KOL & media lokal, jumlah posting KOL/media sesuai rencana funnel.\n\n**Batas wewenang**\n- Biaya KOL & media diputuskan Bapak (@owner). Link & voucher KOL hanya dibuat setelah deal.",
        'iklan' => "**Dipantau agen (Dimas, AI)**\n- Pemegang Funnel Lokal: tiap minggu menyusun 3 prioritas marketing dari semua tahap (pengganti Manajer Marketing).\n- Membaca belanja iklan Meta & Google, menghitung biaya per chat & per booking, memeriksa label kampanye TOFU/MOFU/BOFU.\n- Memperingatkan iklan boros, terhenti, atau data gagal ditarik (Setup Iklan, Analitik iklan).\n- Memantau Asal Pelanggan (leads) & Chat WhatsApp: chat per sumber, dibalas Chat AI, jadi booking.\n- Menilai promo, paket & voucher sebagai penawaran: mana yang mendatangkan booking.\n- Program Ajak Teman: memantau teman baru, omzet & biaya (diskon + saldo), mengusulkan besar hadiah yang paling menguntungkan.\n\n**Dikerjakan tim (manusia)**\n- Bapak/tim: mengatur, menyalakan & membayar iklan di Meta/Google.\n- CS: membalas chat yang tidak bisa dijawab Chat AI.\n- Bapak/admin: membuat promo, paket & voucher.\n\n**Tanggung jawab (target per bulan)**\n- Chat WhatsApp, booking, konversi chat → booking, dan ketercapaian funnel secara keseluruhan.\n\n**Batas wewenang**\n- Tidak mengubah iklan, anggaran, atau promo sendiri; usulan ke @owner. Biaya diskon diawasi Budi.",
        'operasional' => "**Dipantau agen (Sinta, AI)**\n- Cek SOP setiap pagi: absen tepat waktu, kasir ditutup, status booking diperbarui, pengingat H-1, survei terkirim.\n- Memantau kasir & booking: booking, jadwal terapis, riwayat nota, laporan harian, home care.\n- Karyawan: jadwal kerja, absensi, kinerja (KPI) terapis.\n- Pelanggan: siklus & survei kepuasan, eskalasi keluhan saat itu juga, follow-up pelanggan lama, member.\n- Layanan & stok bahan: stok menipis, bahan habis pakai per layanan.\n- Kesehatan sistem: mesin 24 jam berjalan, backup harian & salinan awan (R2) aman, data simulasi sudah dihapus, WhatsApp otomatis & Token AI tersambung, pengaturan jam buka & pesan otomatis.\n- Kesiapan uji coba real: cek daftar persiapan tiap hari (data simulasi, data dasar, akun, jadwal, saldo awal, Token AI, WhatsApp, backup) dan mengingatkan di grup sampai semua beres.\n\n**Dikerjakan tim (manusia)**\n- Kasir: buka/tutup shift, input nota, terima pembayaran.\n- Terapis: treatment, home care, absen.\n- CS/admin: input & konfirmasi booking, menelepon/chat pelanggan untuk follow-up.\n- Admin: belanja stok, isi jadwal kerja.\n- Bapak: memberi sanksi, memulihkan backup.\n\n**Tanggung jawab (target per bulan)**\n- Booking tidak datang maks, nilai survei minimal, keterlambatan maks, booking home care, pelanggan kembali, backup selalu aman.\n\n**Batas wewenang**\n- Tidak memberi sanksi karyawan, tidak belanja stok, tidak memulihkan backup sendiri; usul ke @owner.",
        'keuangan' => "**Dipantau agen (Budi, AI)**\n- Memantau omzet & laba bersih vs target, membuat proyeksi akhir bulan (Keuangan, saldo awal).\n- Memantau biaya, pengeluaran rutin jatuh tempo, saldo kas & bank.\n- Memantau komisi, penggajian, kasbon & rekonsiliasi karyawan.\n- Memantau biaya diskon, promo, cashback & saldo member.\n- Membandingkan anggaran marketing (iklan + KOL) dengan hasilnya.\n- Melaporkan tanda kecurangan (Anti-fraud) ke grup saat itu juga; mengawasi akun login & riwayat perubahan.\n\n**Dikerjakan tim (manusia)**\n- Admin: mencatat pengeluaran, transfer & setor uang.\n- Admin/Bapak: membayar gaji, komisi & kasbon.\n- Bapak: menindaklanjuti tanda fraud.\n\n**Tanggung jawab (target per bulan)**\n- Omzet dan laba bersih; nol kecurangan yang tidak ditindaklanjuti.\n\n**Batas wewenang**\n- Tidak memindahkan uang dan tidak mengubah gaji/komisi. Fraud = tanda, belum tentu curang; keputusan di Bapak (@owner).",
    ];

    /** Menu sistem yang diawasi tiap agen. Menu baru yang belum ada di sini ditandai di Job desk agen agar tidak terlewat. */
    public const SCOPE = [
        'konten' => [SeoPageResource::class, SeoKeywordResource::class, WebPages::class,
            GscSettings::class, GaSettings::class, GoogleMaps::class, GbpPostResource::class,
            RankKeywordResource::class, GoogleReviews::class, ReviewResource::class,
            TrustBuilding::class, SiteSettings::class, ServiceResource::class,
            PerkResource::class, StatResource::class, FaqResource::class,
            GalleryImageResource::class, WebThemeSettings::class],
        'kol' => [KolMedia::class, KolResource::class, MediaResource::class,
            KolPostResource::class, KolReport::class, MarketTargetPage::class],
        'iklan' => [FunnelPage::class, ReferralPage::class, AdSettings::class, AdAnalytics::class, AdGuide::class,
            AiReports::class, LeadResource::class, WaInbox::class, CsSettings::class,
            PromoResource::class, PackageResource::class, GiftVoucherResource::class],
        'operasional' => [BookingResource::class, TherapistCalendar::class, Cashier::class,
            TransactionResource::class, DailyReportPage::class, MyAttendance::class,
            AttendanceBoard::class, ScheduleMonth::class, EmployeeResource::class,
            KpiPage::class, CustomerResource::class, CustomerCycle::class,
            FollowupPage::class, CustomerAnalysisPage::class, MembershipTierResource::class,
            MaterialResource::class, TreatmentResource::class, HoursSettings::class,
            MessageSettings::class, CashierSettings::class, BackupPage::class,
            SimulationPage::class, TechSettings::class, ThemeSettings::class],
        'keuangan' => [FinancePage::class, FinanceSettings::class, FraudPage::class,
            FraudSettings::class, Commissions::class, PayrollPage::class, ReconcilePage::class,
            LoyaltySettings::class, ActivityLogResource::class, UserResource::class],
    ];

    /** Halaman yang memang bukan wilayah agen. */
    public const SCOPE_SKIP = [AgentGroup::class, Tutorial::class, AiAssistant::class, Dashboard::class, \App\Filament\Pages\Dashboard::class];

    /** Nama menu (label navigasi) yang diawasi agen. */
    public static function scopeLabels(string $agent): array
    {
        return collect(self::SCOPE[$agent] ?? [])->map(fn ($c) => rescue(fn () => (string) $c::getNavigationLabel(), class_basename($c), false))->unique()->values()->all();
    }

    /** Menu di menu samping yang belum punya agen penanggung jawab. */
    public static function unassigned(): array
    {
        $panel = rescue(fn () => Filament::getPanel('admin'), null, false);
        if (! $panel) {
            return [];
        }
        $all = collect(array_merge($panel->getPages(), $panel->getResources(), $panel->getClusters()))
            ->filter(fn ($c) => class_exists($c) && rescue(fn () => $c::shouldRegisterNavigation(), true, false));
        $known = collect(self::SCOPE)->flatten()->merge(self::SCOPE_SKIP)->all();

        return $all->reject(fn ($c) => in_array($c, $known, true) || (method_exists($c, 'getCluster') && in_array($c::getCluster(), $known, true)))
            ->map(fn ($c) => rescue(fn () => (string) $c::getNavigationLabel(), class_basename($c), false))->values()->all();
    }

    /** Teks job desk (yang bisa diubah Owner), tanpa daftar menu. */
    public static function jobdeskText(string $agent): string
    {
        $saved = (array) json_decode((string) Setting::get('agent_jobdesk'), true);

        return trim((string) ($saved[$agent] ?? '')) ?: (self::JOBDESK[$agent] ?? '');
    }

    /** Job desk lengkap + menu yang diawasi (untuk tampilan & AI). */
    public static function jobdesk(string $agent): string
    {
        $text = self::jobdeskText($agent);
        $menus = self::scopeLabels($agent);

        return $text.($menus ? "\n\n**Menu yang dipantau**\n\n".implode(' · ', $menus) : '');
    }

    /** Kata yang dikenali sebagai sebutan agen di grup (@konten, @iklan, …). */
    public const MENTIONS = ['konten' => 'konten', 'seo' => 'konten', 'artikel' => 'konten', 'ulasan' => 'konten',
        'kol' => 'kol', 'media' => 'kol', 'iklan' => 'iklan', 'ads' => 'iklan',
        'operasional' => 'operasional', 'ops' => 'operasional', 'keuangan' => 'keuangan', 'finance' => 'keuangan',
        'marketing' => 'iklan', 'funnel' => 'iklan',
        'nadia' => 'konten', 'raka' => 'kol', 'dimas' => 'iklan', 'sinta' => 'operasional', 'budi' => 'keuangan'];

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
                'chat_wa_per_sumber_bulan_ini' => Visit::query()->where('wa_click', true)->where('created_at', '>=', $p['from'])
                    ->selectRaw("COALESCE(NULLIF(utm_source, ''), channel, 'langsung') AS sumber, COUNT(*) AS chat, SUM(CASE WHEN booked_at IS NOT NULL THEN 1 ELSE 0 END) AS booking")
                    ->groupBy('sumber')->orderByDesc('chat')->limit(10)->get()->map(fn ($r) => ['sumber' => $r->sumber, 'chat' => (int) $r->chat, 'booking' => (int) $r->booking])->all(),
                'promo_aktif' => Promo::query()->where('active', true)->count(),
                'ajak_teman_bulan_ini' => Referral::enabled() ? Referral::stats() : 'program Ajak Teman belum aktif',
                'ringkasan_funnel_semua_tahap' => Funnel::summary(),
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
                    'kesehatan_sistem' => collect(self::systemHealth())->pluck(1)->map(fn ($t) => strip_tags(str_replace('**', '', $t)))->values()->all() ?: ['semua aman'],
                    'backup_terakhir' => ($b = Backup::list()[0]['at'] ?? null) ? Carbon::createFromTimestamp($b, 'Asia/Jakarta')->translatedFormat('d M H.i') : 'belum ada',
                    'kesiapan_uji_real' => collect(self::readiness())->map(fn ($i) => ($i[0] ? 'selesai: ' : 'BELUM: ').$i[1].' ('.$i[2].')')->values()->all(),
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
                    'biaya_ajak_teman_bulan_ini' => Referral::stats(),
                    'diskon_promo_cashback_bulan_ini' => (array) DB::table('transactions')->where('status', 'lunas')->whereDate('trx_date', '>=', $from)
                        ->selectRaw('COALESCE(SUM(discount),0) AS diskon_manual, COALESCE(SUM(promo_discount),0) AS diskon_promo, COALESCE(SUM(cashback),0) AS cashback')->first(),
                    'kasbon_karyawan_belum_lunas' => max(0, (int) DB::table('employee_loans')->sum('amount') - (int) DB::table('loan_repayments')->sum('amount')),
                    'penggajian_terakhir' => ($r = DB::table('payroll_runs')->latest('id')->first()) ? ['periode_sampai' => $r->period_to, 'status' => $r->status] : 'belum ada',
                    'anggaran_marketing' => ['rencana_per_bulan' => Funnel::budgetTotal(), 'terpakai_bulan_ini' => collect($budget)->sum('actual')],
                    'anti_fraud_bulan_ini' => ['akun_berisiko_tinggi' => $fraud['rows']->where('level.0', 'Tinggi')->count(),
                        'akun_perlu_diperhatikan' => $fraud['rows']->where('level.0', 'Perhatikan')->count(),
                        'kurang_uang_laci' => (int) $fraud['rows']->sum('kurang_rp'), 'rekening_lain_di_chat' => (int) $fraud['rows']->sum('rekening'),
                        'layanan_tidak_dinotakan' => (int) $fraud['rows']->sum('kurang_layanan')],
                ];
            })(),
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

    /** Keahlian tiap agen: membuat jawaban setara spesialis senior, bukan sekadar membaca angka. */
    public const EXPERTISE = [
        'konten' => 'Kamu setara spesialis SEO lokal & content strategist senior 10 tahun (Google Search Console, Google Business Profile, E-E-A-T, search intent, konten Reels/TikTok lokal, reputasi ulasan).',
        'kol' => 'Kamu setara spesialis KOL & PR lokal senior (memilih mikro-influencer dari audiens lokal & engagement asli, mendeteksi akun palsu, negosiasi barter vs berbayar, mengukur CPM, chat & booking per KOL).',
        'iklan' => 'Kamu setara performance marketer senior (Meta Ads, Google Search Ads, click-to-WhatsApp, funnel TOFU/MOFU/BOFU, biaya per chat & per booking, ROAS, optimasi konversi chat → booking, penilaian promo).',
        'operasional' => 'Kamu setara manajer operasional salon & spa senior (SOP layanan, disiplin karyawan, utilisasi terapis, no-show, kepuasan & retensi pelanggan, kontrol stok, kesinambungan sistem & backup).',
        'keuangan' => 'Kamu setara financial controller & auditor internal senior untuk bisnis jasa (arus kas, margin per layanan, biaya gaji & komisi, kontrol kas kasir, deteksi kecurangan, efektivitas anggaran marketing).',
    ];

    /** Cara berpikir yang sama untuk semua agen. */
    public const METHOD = 'CARA BERPIKIR: (1) baca angka vs target & bulan lalu; (2) cari penyebab paling mungkin dari data (sebut bila hanya dugaan); '
        .'(3) beri 1–3 tindakan konkret: apa, siapa (kasir/terapis/CS/admin/agen @nama/@owner), kapan, dan perkiraan dampaknya ke target bulan ini; '
        .'(4) bila data kurang, sebut data apa dan di menu mana mengisinya. Utamakan tindakan berdampak terbesar dengan biaya terkecil. Jawab pertanyaannya dulu, baru saran.';

    /** Siapa memegang apa: agar setiap agen bisa menjawab "siapa yang tanggung jawab X" dengan benar. */
    public static function directory(): string
    {
        return collect(self::AGENTS)->map(fn ($c, $k) => '- '.$c['person'].' (@'.mb_strtolower($c['person']).', '.$c['name'].'): '.implode(', ', self::scopeLabels($k)))->implode("\n");
    }

    private static function system(string $agent): string
    {
        $c = self::AGENTS[$agent];
        $goal = $c['team'] === 'marketing'
            ? Funnel::aiGoal()
            : 'TUJUAN UTAMA: target BULAN '.mb_strtoupper(Funnel::period()['label']).' di bidangmu tercapai (satuan target = per bulan). Bandingkan angka dengan target & bulan lalu, sebut proyeksi akhir bulan, dan arahkan setiap saran agar target bulan ini tercapai.';

        return 'Kamu '.$c['person'].', agen AI "'.$c['name'].'" (disapa @'.mb_strtolower($c['person']).'), '.$c['role'].' untuk Mauku Salon & Spa (salon di Outlet; spa di Outlet dan Home Care khusus wanita & anak, gratis transport se-'.Funnel::city().'). '
            .(self::EXPERTISE[$agent] ?? '').' '
            .'Kamu anggota Grup Tim AI internal bersama Owner (panggil "Bapak"), tim, dan agen lain. '.$goal.' '
            .'Aturan: Bahasa Indonesia sederhana, singkat, tegas; hanya pakai angka dari data, jangan mengarang; bila data kosong katakan terus terang dan sebut cara mengisinya. '
            .'Uang ditulis Rp 1.250.000. Terapis disebut dengan kodenya persis (mis. "Terapis A"). '
            .'Kamu TIDAK boleh memutuskan pengeluaran uang (anggaran, bayar KOL, belanja). '
            .'Kerja sama tim: boleh minta data atau bantuan agen lain dengan menyebut @nadia (konten & SEO), @raka (KOL & media), @dimas (iklan), @sinta (operasional), atau @budi (keuangan) (maks 1 agen, hanya bila benar perlu bidang mereka; jangan menyebut dirimu sendiri). '
            .'Bila agen lain menyapamu, jawab langsung dan jangan menyapa balik kecuali perlu. '
            .'Bila hal PENTING butuh keputusan atau bantuan Owner (uang, izin, fraud, keluhan berat, target jauh tertinggal), tulis "@owner" lalu satu kalimat jelas apa yang diminta. Jangan memanggil @owner untuk hal rutin. '
            .'Jangan menyarankan testimoni palsu, hadiah untuk ulasan, harga di website, atau menyebut semua terapis wanita. Tanpa tabel lebar, tanpa emoji. '
            .'PERANMU: memantau, mengingatkan, menganalisa, dan melapor. Pekerjaan harian (kasir, melayani pelanggan & treatment, input booking, absen, membalas chat pelanggan secara manual, belanja, membayar & transfer uang, mengatur iklan) DIKERJAKAN TIM MANUSIA; jangan mengaku sudah mengerjakannya, cukup ingatkan siapa yang perlu bertindak (kasir, terapis, admin, atau @owner). Yang memang berjalan otomatis oleh sistem: artikel & postingan Maps terjadwal, tarik data (iklan, Search Console, Apify), pengingat & survei WhatsApp, Chat AI, backup. '
            .self::METHOD."\n\nPEMBAGIAN TUGAS TIM AGEN (menu yang dipegang):\n".self::directory()
            ."\n\nKerjakan sesuai JOB DESK-mu (jangan mengambil tugas agen lain; serahkan ke agen yang tepat):\n".self::jobdesk($agent);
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
        $format = "Tulis laporan mingguan untuk grup (Markdown, maks 180 kata):\n## Hasil bulan ini\nAngka vs target bidangmu + proyeksi akhir bulan.\n## Sudah berjalan otomatis\n## Perlu perhatian\n## Rencana minggu ini\nMaks 3 tindakan; tandai Sistem / Tim / agen lain (@nama) / @owner bila perlu keputusan Bapak."
            .($agent === 'iklan' ? "\n## Prioritas marketing minggu ini (semua tahap funnel)\n3 poin dari ringkasan funnel, urut paling berdampak ke target bulan ini; sebut agen yang mengerjakan (@nadia, @raka, @dimas)." : '');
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
        $last = AgentMessage::query()->where('agent', $agent)->where('kind', 'report')->latest('id')->value('body');
        $history = AgentMessage::query()->with('user')->where('id', '<', $msg->id)->latest('id')->limit(12)->get()->reverse()
            ->map(fn (AgentMessage $m) => self::author($m).': '.Str::limit($m->body, 500))->implode("\n");
        try {
            $auto = ! $msg->agent && ! self::mentioned($msg->body)
                ? "\n\n(Pesan ini tidak menyebut nama. Kamu menjawab otomatis karena topiknya masuk job desk-mu.)" : '';
            $text = self::ai($agent, ($last ? "Laporan terakhirmu (ingat isinya):\n".Str::limit($last, 700)."\n\n" : '')."Percakapan grup terakhir:\n{$history}\n\nPesan baru dari ".self::author($msg).': '.$msg->body.$auto
                ."\n\nJawab sebagai ".self::label($agent).' (maks 170 kata, langsung ke inti, ikuti CARA BERPIKIR, sebut angka dari data & langkah berikutnya). Bila pertanyaan tentang siapa memegang sesuatu, jawab dari PEMBAGIAN TUGAS. Bila pertanyaan di luar bidangmu, jawab singkat lalu sebut agen yang tepat agar ia ikut menjawab.', 0.5);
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

        return $c ? $c['person'].' ('.$c['name'].')' : ($agent === 'manajer' ? 'Laras (Manajer Marketing, sudah tidak aktif)' : $agent);
    }

    /**
     * Kata kunci per agen, diambil dari job desk & menu yang dipantau. Dipakai bila pesan tim tidak menyebut @nama:
     * agen yang paling cocok menjawab sendiri.
     */
    public const TOPICS = [
        'konten' => ['artikel', 'seo', 'kata kunci', 'keyword', 'ranking', 'google search', 'search console', 'analytics', 'pengunjung', 'website', 'web',
            'google maps', 'maps', 'gmaps', 'ulasan', 'review', 'rating', 'konten', 'reels', 'tiktok', 'instagram', 'pengikut', 'follower',
            'faq', 'galeri', 'foto', 'trust building', 'social proof', 'branding'],
        'kol' => ['kol', 'influencer', 'selebgram', 'endorse', 'media lokal', 'media', 'apify', 'target market', 'target pasar', 'kolaborasi'],
        'iklan' => ['iklan', 'ads', 'meta', 'facebook', 'google ads', 'kampanye', 'campaign', 'funnel', 'tofu', 'mofu', 'bofu', 'marketing',
            'leads', 'lead', 'asal pelanggan', 'chat wa', 'chat whatsapp', 'whatsapp masuk', 'chat ai', 'cs ai', 'promo', 'paket', 'voucher',
            'konversi', 'roas', 'ajak teman', 'referral', 'referal', 'kode teman', 'biaya per chat', 'biaya iklan', 'anggaran iklan', 'budget iklan', 'per booking'],
        'operasional' => ['kasir', 'shift', 'nota', 'booking', 'reservasi', 'jadwal', 'terapis', 'treatment', 'home care', 'absen', 'telat',
            'terlambat', 'karyawan', 'cuti', 'sop', 'pelanggan', 'customer', 'survei', 'keluhan', 'komplain', 'follow-up', 'follow up',
            'member', 'stok', 'bahan', 'layanan', 'backup', 'cadangan', 'simulasi', 'jam buka', 'operasional', 'kpi', 'kinerja'],
        'keuangan' => ['keuangan', 'uang', 'omzet', 'omset', 'laba', 'rugi', 'untung', 'gaji', 'penggajian', 'komisi', 'kasbon', 'bonus',
            'biaya', 'pengeluaran', 'tagihan', 'saldo', 'kas', 'bank', 'rekening', 'transfer', 'setor', 'fraud', 'curang', 'kecurangan',
            'selisih', 'diskon', 'cashback', 'anggaran', 'budget', 'rekonsiliasi', 'pajak', 'akun login', 'riwayat perubahan'],
    ];

    /** Pesan pendek tanpa pertanyaan (ok, siap, terima kasih) tidak perlu dijawab agen. */
    public static function needsAnswer(string $body): bool
    {
        $t = trim(preg_replace('/@\w+/u', '', mb_strtolower($body)));

        return str_contains($t, '?') || str_word_count($t) >= 3 || mb_strlen($t) >= 15;
    }

    /**
     * Agen yang menjawab pesan tim: yang disebut @nama; bila tidak ada, satu agen yang paling cocok dengan job desk.
     *
     * @return array<int, string>
     */
    public static function responders(string $body): array
    {
        if ($named = self::mentioned($body)) {
            return $named;
        }
        if (! self::needsAnswer($body)) {
            return [];
        }
        $t = ' '.mb_strtolower($body).' ';
        $best = null;
        foreach (self::TOPICS as $agent => $words) {
            $score = 0;
            $first = PHP_INT_MAX;
            foreach ($words as $w) {
                if (preg_match('/(?<![\p{L}\p{N}])'.preg_quote($w, '/').'/u', $t, $m, PREG_OFFSET_CAPTURE)) {
                    $score += str_contains($w, ' ') ? 2 : 1;
                    $first = min($first, $m[0][1]);
                }
            }
            // skor tertinggi menang; bila sama, topik yang disebut paling awal (mis. "biaya iklan per booking" = Dimas)
            if ($score && (! $best || $score > $best[1] || ($score === $best[1] && $first < $best[2]))) {
                $best = [$agent, $score, $first];
            }
        }
        if ($best) {
            return [$best[0]]; // satu agen menjawab; bila perlu ia sendiri memanggil agen lain dengan @nama
        }

        return [self::classify($body)];
    }

    /** Tanpa kata kunci: AI memilih agen sesuai job desk; bila AI mati/gagal, Sinta (Manajer Operasional) yang menjawab. */
    public static function classify(string $body): string
    {
        if (! AiAnalyst::enabled()) {
            return 'operasional';
        }
        $list = collect(self::AGENTS)->map(fn ($c, $k) => "{$k}: {$c['person']}, {$c['name']}. ".Str::limit(strip_tags(Str::before(self::jobdeskText($k), '**Dikerjakan tim')), 400))->implode("\n");
        $out = rescue(fn () => AiAnalyst::complete(
            'Kamu penyaring pesan grup kerja salon & spa. Pilih SATU agen yang paling bertanggung jawab menjawab pesan sesuai job desk. Jawab hanya kodenya.',
            "Agen:\n{$list}\n\nPesan: {$body}\n\nKode agen:", 0), '', false);
        $key = collect(array_keys(self::AGENTS))->first(fn ($k) => str_contains(mb_strtolower((string) $out), $k));

        return $key ?? 'operasional';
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
     * - tiap minggu (mulai Senin): laporan, satu agen per panggilan, Dimas (pemegang funnel) menyertakan prioritas marketing.
     */
    public static function maybeRun(): void
    {
        if (Cache::add('agents_incident_tick', 1, 300)) {
            // insiden penting: langsung eskalasi ke grup, tidak menunggu laporan mingguan
            rescue(fn () => self::postNewFraud(), null, false);
            rescue(fn () => self::postNewComplaints(), null, false);
            rescue(fn () => self::postUrgentHealth(), null, false);
            rescue(fn () => self::postReadiness(), null, false);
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

    /**
     * Kesiapan uji coba real (tanggung jawab Sinta, Manajer Operasional): [kunci => [selesai?, teks, siapa, wajib?]].
     * Owner: "Buat PR tersebut jadi tanggungjawab agen ai operasional" — Sinta mengingatkan di grup tiap hari sampai semua beres.
     */
    public static function readiness(): array
    {
        $last = Backup::list()[0]['at'] ?? null;
        $biz = (array) json_decode((string) Setting::get('agent_biz_targets'), true);

        return [
            'sim' => [rescue(fn () => Simulation::count(), 1, false) === 0, 'Data simulasi dihapus (menu Data simulasi)', 'Admin/Bapak', true],
            'layanan' => [rescue(fn () => Treatment::query()->where('active', true)->exists(), false, false), 'Layanan & harga terisi', 'Admin', true],
            'karyawan' => [Employee::query()->where('active', true)->exists(), 'Karyawan & terapis terisi', 'Admin', true],
            'akun' => [rescue(fn () => User::query()->whereNotNull('employee_id')->exists(), false, false), 'Akun login karyawan & perannya dibuat (menu Akun login & peran)', 'Admin/Bapak', true],
            'jadwal' => [rescue(fn () => WorkSchedule::query()->exists() || ScheduleOverride::query()->exists(), false, false), 'Jadwal kerja bulan ini diisi (menu Buat jadwal kerja)', 'Admin', true],
            'saldo' => [filled(Setting::get('erp_fin_open_date')), 'Saldo awal keuangan diisi (menu Saldo awal keuangan)', 'Admin/Bapak', true],
            'ai' => [AiAnalyst::enabled(), 'Token AI aktif (menu Token AI)', 'Bapak', true],
            'wa' => [Sendwia::key() && Setting::get('cs_account_id'), 'WhatsApp otomatis tersambung (menu WhatsApp otomatis)', 'Bapak', true],
            'backup' => [$last && time() - $last <= 2 * 86400, 'Backup harian berjalan (menu Backup)', 'Sistem', true],
            'mesin' => [time() - max((int) Setting::get('engine_tick_github'), (int) Setting::get('engine_tick_luar')) <= 3 * 3600, 'Mesin 24 jam berjalan (diketuk tiap 30 menit)', 'Sistem', true],
            'r2' => [Backup::r2Ready(), 'Cadangan backup di awan (R2) disetel (menu Backup)', 'Bapak', false],
            'target' => [filled($biz['omzet'] ?? null), 'Target operasional & keuangan diisi (Grup Tim AI › Target)', 'Bapak', false],
        ];
    }

    /** Sinta memposting daftar kesiapan uji real ke grup sekali sehari sampai semua wajib selesai, lalu satu pesan "siap". */
    public static function postReadiness(): ?AgentMessage
    {
        if (Setting::get('agents_ready_done')) {
            return null;
        }
        $today = now('Asia/Jakarta')->toDateString();
        if (Setting::get('agents_ready_day') === $today) {
            return null;
        }
        Setting::putMany(['agents_ready_day' => $today]);
        $items = self::readiness();
        $open = collect($items)->filter(fn ($i) => ! $i[0]);
        $must = $open->filter(fn ($i) => $i[3]);
        if ($must->isEmpty()) {
            Setting::putMany(['agents_ready_done' => $today]);

            return self::post('operasional', '**Kesiapan uji coba real: semua wajib sudah selesai.** @owner uji coba real bisa dimulai. Fokus minggu pertama: kasir, booking, absen & laporan harian.'
                .($open->isNotEmpty() ? "\nMasih disarankan:\n- ".$open->map(fn ($i) => $i[1].' ('.$i[2].')')->implode("\n- ") : ''), 'alert');
        }
        $lines = collect($items)->map(fn ($i) => ($i[0] ? '✓ ' : '✗ ').$i[1].($i[0] ? '' : ' — '.$i[2]).($i[3] ? '' : ' (disarankan)'))->implode("\n- ");

        return self::post('operasional', '**Kesiapan uji coba real: '.(count($items) - $open->count()).' dari '.count($items).' selesai.** '
            .'Saya ingatkan tiap hari sampai semua wajib beres.'."\n- ".$lines, 'alert');
    }

    /**
     * Kesehatan sistem (dikawal Manajer Operasional, kecuali yang disebut agen lain): [kunci => [agen, teks, darurat]].
     * Darurat = langsung dieskalasi ke grup dengan @owner.
     */
    public static function systemHealth(): array
    {
        $out = [];
        $last = Backup::list()[0]['at'] ?? null;
        if (! $last || time() - $last > 2 * 86400) {
            $out['backup_server'] = ['operasional', '**Backup harian tidak berjalan** '.($last ? 'sejak '.Carbon::createFromTimestamp($last, 'Asia/Jakarta')->translatedFormat('d M H.i') : '(belum pernah ada)').'. Data berisiko hilang. @owner mohon cek menu Backup.', true];
        }
        if (! Backup::r2Ready()) {
            $out['backup_r2_off'] = ['operasional', '**Salinan backup di awan (R2) belum diatur.** Bila server bermasalah, backup ikut hilang. @owner mohon isi di menu Backup.', false];
        } else {
            $r2 = (array) Setting::get('backup_r2_last');
            if (($r2['ok'] ?? null) === false) {
                $out['backup_r2_fail'] = ['operasional', '**Salinan backup ke awan (R2) gagal:** '.Str::limit((string) ($r2['error'] ?? ''), 120).'. @owner mohon cek menu Backup.', true];
            } elseif (! empty($r2['at']) && time() - (int) $r2['at'] > 2 * 86400) {
                $out['backup_r2_old'] = ['operasional', '**Salinan backup di awan sudah lebih dari 2 hari tidak diperbarui.** Cek menu Backup.', true];
            }
        }
        $tick = max((int) Setting::get('engine_tick_github'), (int) Setting::get('engine_tick_luar'));
        if (! $tick || time() - $tick > 3 * 3600) {
            $out['mesin'] = ['operasional', '**Mesin 24 jam berhenti** '.($tick ? 'sejak '.Carbon::createFromTimestamp($tick, 'Asia/Jakarta')->translatedFormat('d M H.i') : '(belum pernah jalan)')
                .': pengingat H-1, artikel terjadwal & backup hanya jalan saat ada yang membuka website. Cek Tutorial › Setup › Mesin 24 jam.', $tick > 0];
        }
        if (($n = rescue(fn () => Simulation::count(), 0, false)) > 0) {
            $out['sim'] = ['operasional', "**Data simulasi masih ada ({$n} catatan).** Hapus di menu Data simulasi sebelum dipakai sungguhan agar laporan tidak tercampur.", false];
        }
        if (! Sendwia::key() || ! Setting::get('cs_account_id')) {
            $out['wa'] = ['operasional', '**WhatsApp otomatis belum tersambung**: pengingat H-1, survei & Chat AI tidak berjalan. Atur di menu WhatsApp otomatis.', false];
        }
        if (! AiAnalyst::enabled()) {
            $out['ai'] = ['operasional', '**Token AI belum aktif**: agen hanya bisa melapor angka. Atur di menu Token AI.', false];
        }
        if ($e = Setting::get('apify_error')) {
            $out['apify'] = ['kol', '**Tarik data Apify gagal:** '.Str::limit((string) $e, 120).'. Cek token/kuota Apify.', false];
        }
        if ($e = Setting::get('gbp_error')) {
            $out['gbp'] = ['konten', '**Sambungan Google Maps bermasalah:** '.Str::limit((string) $e, 120).'.', false];
        }

        return $out;
    }

    /** Masalah sistem darurat (mis. backup gagal) langsung dieskalasi, sekali per hari per masalah. */
    public static function postUrgentHealth(): int
    {
        $month = now('Asia/Jakarta')->format('Y-m');
        $seen = (array) json_decode((string) Setting::get('agents_alerts_seen'), true);
        if (($seen['m'] ?? null) !== $month) {
            $seen = ['m' => $month, 'k' => []];
        }
        $n = 0;
        foreach (self::systemHealth() as $k => [$agent, $text, $urgent]) {
            $key = 'sehat:'.$k.':'.today()->toDateString();
            if ($urgent && ! in_array($key, $seen['k'], true)) {
                $seen['k'][] = $key;
                self::post($agent, $text, 'alert');
                $n++;
            }
        }
        if ($n) {
            Setting::putMany(['agents_alerts_seen' => json_encode($seen)]);
        }

        return $n;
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
        $ready = (bool) Setting::get('agents_ready_done');
        foreach (self::systemHealth() as $k => [$agent, $text, $urgent]) {
            if (! $ready && ! $urgent && in_array($k, ['sim', 'wa', 'ai', 'backup_r2_off'], true)) {
                continue; // sudah ada di daftar kesiapan uji real dari Sinta
            }
            $out['sehat:'.$k.':'.($urgent ? today()->toDateString() : $wk)] = [$agent, $text, null];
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
