<?php

namespace App\Services\Erp;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Transaction;
use App\Models\Visit;
use App\Services\AiAnalyst;
use App\Support\Funnel;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Asisten AI gaya manager: menjawab pertanyaan Owner/Admin dari angka bisnis Mauku.
 * Yang dikirim ke AI hanya angka gabungan. Nama pelanggan, no. HP, dan isi chat tidak pernah dikirim;
 * nama terapis diganti kode (Terapis A, B, …) lalu dikembalikan ke nama asli setelah AI menjawab.
 */
class ManagerAssistant
{
    public const SUGGESTIONS = [
        'Bagaimana kondisi bisnis bulan ini dibanding bulan lalu?',
        'Terapis mana yang perlu dibina, dan apa langkahnya?',
        'Layanan apa yang sebaiknya dipromosikan minggu ini?',
        'Bagaimana cara menaikkan pelanggan yang datang kembali?',
        'Apakah home care menguntungkan? Apa saranmu?',
        'Buat target & rencana kerja minggu depan untuk tim.',
    ];

    /** @return array{0: array, 1: array<string, string>} data + peta kode → nama terapis */
    public static function snapshot(): array
    {
        $today = today();
        $m0 = [$today->copy()->startOfMonth(), $today->copy()];
        $m1 = [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->subMonthNoOverflow()->endOfMonth()];
        $period = function (Carbon $f, Carbon $t) {
            $q = Transaction::where('status', 'lunas')->whereDate('trx_date', '>=', $f)->whereDate('trx_date', '<=', $t);
            $pnl = Finance::pnl($f->toDateString(), $t->toDateString());
            $b = Booking::whereDate('date', '>=', $f)->whereDate('date', '<=', min($t, today()))->get()->countBy('status');

            return [
                'periode' => $f->toDateString().' s/d '.$t->toDateString(),
                'omzet' => $pnl['sales'], 'jumlah_nota' => $pnl['count'],
                'rata_rata_nota' => $pnl['count'] ? (int) round($pnl['sales'] / $pnl['count']) : 0,
                'pelanggan_unik' => (clone $q)->whereNotNull('customer_id')->distinct()->count('customer_id'),
                'pelanggan_baru' => Customer::whereDate('created_at', '>=', $f)->whereDate('created_at', '<=', $t)->count(),
                'nota_home_care' => (clone $q)->where('location', 'home')->count(),
                'nota_batal' => Transaction::where('status', 'batal')->whereDate('trx_date', '>=', $f)->whereDate('trx_date', '<=', $t)->count(),
                'biaya' => $pnl['costs'], 'laba_bersih' => $pnl['profit'],
                'booking' => ['total' => $b->sum(), 'tidak_datang' => $b['tidak_datang'] ?? 0, 'batal' => $b['batal'] ?? 0],
                'layanan_terlaris' => Finance::salesBreakdown($f->toDateString(), $t->toDateString())['top']
                    ->map(fn ($r) => ['layanan' => $r->name, 'qty' => (int) $r->q, 'nilai' => (int) $r->a])->all(),
                'klik_whatsapp_website' => Visit::where('wa_click', true)->whereDate('created_at', '>=', $f)->whereDate('created_at', '<=', $t)->count(),
            ];
        };

        $codes = [];
        $therapists = collect(Kpi::report($m0[0]->toDateString(), $m0[1]->toDateString()))->values()->map(function ($r, $i) use (&$codes) {
            $code = 'Terapis '.chr(65 + $i % 26).($i >= 26 ? intdiv($i, 26) : '');
            $codes[$code] = $r['e']->name;

            return ['kode' => $code, 'divisi' => $r['e']->division, 'layanan' => $r['qty'], 'nilai_layanan' => $r['value'], 'pelanggan' => $r['customers'],
                'nilai_bintang_rata2' => $r['avg'], 'jumlah_penilaian' => $r['n'], 'persen_puas' => $r['puas'],
                'hari_kerja' => $r['work_days'], 'hadir' => $r['present'], 'terlambat' => $r['late']];
        })->all();

        $daily = DB::table('transactions')->where('status', 'lunas')->whereDate('trx_date', '>=', $today->copy()->subDays(13))
            ->groupBy('trx_date')->selectRaw('trx_date AS d, SUM(total - topup_total) AS omzet, COUNT(*) AS nota')->orderBy('d')->get()
            ->map(fn ($r) => ['tanggal' => substr($r->d, 0, 10), 'omzet' => (int) $r->omzet, 'nota' => (int) $r->nota])->all();
        $crm = Crm::cfg();
        $history = Crm::history($today->copy()->subDays(90)->toDateString(), $today->toDateString());

        return [[
            'hari_ini' => $today->translatedFormat('l, d F Y'),
            'bisnis' => 'Mauku Salon & Spa, Bekasi. Salon = di outlet saja; Spa = di outlet & home care (wanita & anak, gratis transport di Bekasi). Target pelanggan wanita.',
            'bulan_ini' => $period(...$m0),
            'bulan_lalu' => $period(...$m1),
            'omzet_14_hari_terakhir' => $daily,
            'terapis_bulan_ini' => $therapists,
            'saldo' => Finance::balances(),
            'stok_menipis' => Stock::levels()->where('low', true)->map(fn ($m) => $m->name.' ('.Stock::fmt($m->on_hand).' '.$m->unit.')')->values()->all(),
            'booking_7_hari_ke_depan' => Booking::whereDate('date', '>', $today)->whereDate('date', '<=', $today->copy()->addDays(7))->whereIn('status', Booking::ACTIVE)->count(),
            'pelanggan_perlu_follow_up' => count(Crm::due()),
            'follow_up_90_hari' => ['dihubungi' => count($history), 'datang_kembali' => collect($history)->where('outcome', 'kembali')->count(), 'batas_hilang_hari' => $crm['inactive']],
        ], $codes];
    }

    /** @param array<int, array{role: string, text: string}> $history */
    public static function ask(string $question, array $history = []): string
    {
        [$data, $codes] = self::snapshot();
        $system = 'Kamu adalah manajer operasional & bisnis berpengalaman untuk salon dan spa wanita di Indonesia, membantu Owner Mauku Salon & Spa. '
            .'Jawab dalam Bahasa Indonesia sederhana, ringkas, dan tegas seperti manajer kepada pemilik: mulai dengan kesimpulan, sebut angka dari data, '
            .'lalu beri maksimal 3 langkah tindakan konkret (siapa, apa, kapan). Jangan mengarang angka; bila data tidak ada, katakan terus terang dan sarankan cara mencatatnya. '
            .'Uang dalam Rupiah (Rp 1.250.000). Terapis disebut dengan kodenya persis (mis. "Terapis A"). Jangan menyarankan klaim palsu, testimoni palsu, atau menyebut semua terapis wanita. '
            .'Hindari tabel lebar; pakai poin pendek. '
            .'Untuk soal marketing, penjualan, atau pelanggan baru: '.rescue(fn () => Funnel::aiGoal(), '', false).' '
            .'Data bisnis terbaru (JSON):'."\n".json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $convo = collect($history)->take(-6)->map(fn ($m) => ($m['role'] === 'user' ? 'Owner: ' : 'Kamu: ').self::mask($m['text'], $codes))->implode("\n\n");
        $answer = AiAnalyst::complete($system, ($convo ? "Percakapan sebelumnya:\n$convo\n\n" : '').'Pertanyaan Owner: '.self::mask($question, $codes), 0.5);

        // kode terapis → nama asli (yang panjang dulu agar "Terapis AB" tidak tertimpa "Terapis A")
        uksort($codes, fn ($a, $b) => strlen($b) <=> strlen($a));

        return strtr($answer, $codes);
    }

    /** Nama terapis yang diketik Owner ikut diganti kode sebelum dikirim. */
    private static function mask(string $text, array $codes): string
    {
        $names = array_flip($codes);
        uksort($names, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));

        return strtr($text, $names);
    }
}
