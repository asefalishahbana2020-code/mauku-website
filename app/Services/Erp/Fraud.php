<?php

namespace App\Services\Erp;

use App\Models\Booking;
use App\Models\FraudEvent;
use App\Models\Setting;
use App\Models\User;
use App\Models\WaConversation;
use App\Models\WaMessage;
use App\Services\CsWa\Sendwia;
use App\Support\Access;
use App\Support\Erp;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Throwable;

/**
 * Anti-fraud: persetujuan PIN Owner, catatan kejadian berisiko, skor risiko per akun,
 * pelanggan datang tanpa nota, ringkasan harian ke WhatsApp Owner.
 */
class Fraud
{
    /** jenis => [label, bobot skor] */
    public const TYPES = [
        'rekening' => ['Rekening / e-wallet bukan milik perusahaan di chat', 8],
        'tanpa_nota' => ['Datang tanpa nota', 5],
        'batal' => ['Nota dibatalkan', 3],
        'selisih' => ['Selisih uang laci', 4],
        'kurang_layanan' => ['Layanan booking tidak dinotakan', 3],
        'harga' => ['Harga diubah manual', 2],
        'diskon' => ['Diskon manual besar', 1],
        'pin_salah' => ['PIN Owner salah', 2],
    ];

    public static function pinSet(): bool
    {
        return filled(Setting::get('erp_fraud_pin_secret'));
    }

    /** Akun ini perlu PIN Owner untuk tindakan berisiko (Owner sendiri tidak perlu). */
    public static function needsPin(): bool
    {
        return self::pinSet() && ! Access::owner();
    }

    /** Boleh mengubah harga / membatalkan nota: Owner selalu; lainnya dengan PIN (bila PIN dipasang) atau Owner/Admin (bila belum). */
    public static function mayApprove(): bool
    {
        return Access::owner() || (self::pinSet() ? true : Access::full());
    }

    /** Cek PIN Owner. Salah 5x dalam 15 menit → dikunci sementara. */
    public static function checkPin(?string $pin, string $for): void
    {
        $key = 'fraud-pin:'.(auth()->id() ?? request()->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw new RuntimeException('PIN salah terlalu sering. Coba lagi '.ceil(RateLimiter::availableIn($key) / 60).' menit lagi.');
        }
        if (! filled($pin) || ! Hash::check((string) $pin, (string) Setting::get('erp_fraud_pin_secret'))) {
            if (filled($pin)) {
                RateLimiter::hit($key, 900);
                self::log('pin_salah', 0, 'Untuk: '.$for);
            }
            throw new RuntimeException(filled($pin) ? 'PIN Owner salah.' : 'Perlu PIN Owner untuk '.$for.'.');
        }
        RateLimiter::clear($key);
    }

    public static function log(string $type, int $amount = 0, ?string $note = null, array $ref = [], bool $approved = false): void
    {
        try {
            FraudEvent::create(['date' => today(), 'type' => $type, 'user_id' => $ref['user_id'] ?? auth()->id(), 'transaction_id' => $ref['transaction_id'] ?? null,
                'booking_id' => $ref['booking_id'] ?? null, 'shift_id' => $ref['shift_id'] ?? null, 'conversation_id' => $ref['conversation_id'] ?? null, 'amount' => $amount,
                'note' => $note ? mb_substr($note, 0, 300) : null, 'approved' => $approved, 'created_at' => now()]);
        } catch (Throwable $e) {
            Log::warning('Catatan anti-fraud gagal: '.$e->getMessage());
        }
    }

    /** Kata yang menandakan pembicaraan pembayaran. */
    private const PAY_WORDS = '/\\b(transfer|trf|tf|rek|rekening|norek|no\\.?\\s*rek|bayar|pembayaran|dp|lunasi|kirim\\s+ke|a\\.?\\s*n\\.?|atas\\s+nama|bca|bri|bni|mandiri|bsi|cimb|permata|danamon|btn|jago|seabank|blu|dana|ovo|gopay|go-pay|shopeepay|linkaja|e-?wallet|qris)\\b/iu';

    /** Nomor rekening / e-wallet resmi perusahaan (angka saja) + nomor Owner. */
    public static function officialNumbers(): array
    {
        preg_match_all('/\\d[\\d .\\-]{6,}\\d/', (string) Setting::get('erp_fraud_accounts'), $m);
        $out = array_map(fn ($n) => preg_replace('/\\D/', '', $n), $m[0]);
        if ($o = Setting::get('erp_owner_wa')) {
            $out[] = Sendwia::phone((string) $o);
        }

        return array_values(array_unique(array_filter($out)));
    }

    /** Nomor 8–18 digit di teks pembayaran yang tidak terdaftar sebagai rekening perusahaan. */
    public static function foreignAccounts(string $text, array $alsoOk = []): array
    {
        if (! preg_match(self::PAY_WORDS, $text)) {
            return [];
        }
        $text = preg_replace('/\\b[A-Z]{2,6}-\\d{6}-\\d{4}\\b/', ' ', $text); // nomor nota
        preg_match_all('/(?<![\\d])(\\+?\\d[\\d .\\-]{6,22}\\d)(?![\\d])/u', $text, $m);
        $official = [...self::officialNumbers(), ...$alsoOk];
        $norm = fn ($n) => str_starts_with($n, '0') ? '62'.substr($n, 1) : $n; // 0812… = 62812…
        $bad = [];
        foreach ($m[1] as $raw) {
            $n = preg_replace('/\\D/', '', $raw);
            if (strlen($n) < 8 || strlen($n) > 18) {
                continue;
            }
            $ok = false;
            foreach ($official as $o) {
                if ($n === $o || $norm($n) === $norm($o)) {
                    $ok = true;
                    break;
                }
            }
            // nominal uang (150.000 / 1.500.000) dan tanggal (18-12-2026) bukan nomor rekening
            if (! $ok && ! preg_match('/^\\d{1,3}([.,]\\d{3})+$/', trim($raw)) && ! preg_match('/^\\d{1,2}[-.\\/ ]\\d{1,2}[-.\\/ ]\\d{2,4}$/', trim($raw))) {
                $bad[] = $n;
            }
        }

        return array_values(array_unique($bad));
    }

    /** Dipanggil setiap pesan WhatsApp tersimpan (masuk & keluar). */
    public static function scanChat(WaMessage $m): void
    {
        try {
            if (! Setting::get('erp_fraud_chat_on') || in_array($m->sender, ['struk', 'survei'], true)) {
                return;
            }
            $c = $m->conversation;
            // nomor pelanggan itu sendiri bukan rekening asing
            if (! ($bad = self::foreignAccounts((string) $m->text, array_filter([$c?->phone])))) {
                return;
            }
            $who = $m->direction === 'in' ? 'Pelanggan menyebut' : 'CS'.($m->sender === 'hp' ? ' (dari HP)' : ($m->user?->name ? ' '.$m->user->name : '')).' mengirim';
            foreach ($bad as $n) {
                if (FraudEvent::where('type', 'rekening')->where('conversation_id', $c?->id)->where('note', 'like', '%'.$n.'%')->exists()) {
                    continue;
                }
                self::log('rekening', 0, $who.' nomor '.$n.' · chat '.($c?->name ?: $c?->phone).': "'.mb_substr((string) $m->text, 0, 160).'"',
                    ['user_id' => $m->user_id, 'conversation_id' => $c?->id]);
            }
            if ($c && ! $c->needs_human) {
                $c->update(['needs_human' => true, 'human_reason' => 'Cek: rekening bukan milik perusahaan']);
            }
        } catch (Throwable $e) {
            Log::warning('Cek rekening di chat gagal: '.$e->getMessage());
        }
    }

    public static function discountPct(): float
    {
        return max(0, (float) (Setting::get('erp_fraud_disc_pct') ?? 20));
    }

    public static function cashTolerance(): int
    {
        return max(0, (int) (Setting::get('erp_fraud_cash_tol') ?? 10000));
    }

    public static function blind(): bool
    {
        return (bool) Setting::get('erp_fraud_blind') && ! Access::owner();
    }

    /** Pelanggan sudah ditandai "Datang" tapi belum ada nota (sampai tanggal ini). */
    public static function noNota(string $date)
    {
        return Booking::with('items.treatment')->where('status', 'datang')->whereNull('transaction_id')
            ->whereDate('date', '<=', $date)->whereDate('date', '>=', Carbon::parse($date)->subDays(7))->orderBy('date')->get();
    }

    /** Dipanggil saat tutup kasir: catat selisih & pelanggan datang tanpa nota. */
    public static function onClose(array $r, int $shiftId, ?string $notes): void
    {
        $d = (int) $r['difference'];
        if (abs($d) > self::cashTolerance()) {
            self::log('selisih', $d, ($d < 0 ? 'Kurang ' : 'Lebih ').Erp::rp(abs($d)).($notes ? ' · '.$notes : ''), ['shift_id' => $shiftId]);
        }
        foreach (self::noNota(today()->toDateString()) as $b) {
            if (! FraudEvent::where('type', 'tanpa_nota')->where('booking_id', $b->id)->exists()) {
                self::log('tanpa_nota', 0, $b->customer_name.' ('.$b->date->translatedFormat('d M').')'.($notes ? ' · '.$notes : ''), ['booking_id' => $b->id, 'shift_id' => $shiftId]);
            }
        }
    }

    /** Skor risiko per akun: [rows, events, total]. */
    public static function report(string $from, string $to): array
    {
        $events = FraudEvent::with(['user', 'transaction', 'booking'])->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->latest('id')->get();
        $rows = $events->groupBy(fn ($e) => $e->user_id ?? 0)->map(function ($g, $uid) {
            $n = fn ($t) => $g->where('type', $t)->count();
            $score = 0;
            foreach (self::TYPES as $t => [$l, $w]) {
                // selisih lebih dari seharusnya bobotnya separuh
                $score += $t === 'selisih' ? $g->where('type', 'selisih')->sum(fn ($e) => $e->amount < 0 ? $w : $w / 2) : $n($t) * $w;
            }

            return [
                'name' => $uid ? (User::find($uid)?->name ?? 'Akun #'.$uid) : 'Tanpa akun (chat dari HP)',
                'batal' => $n('batal'), 'batal_rp' => (int) $g->where('type', 'batal')->sum('amount'),
                'diskon' => $n('diskon'), 'diskon_rp' => (int) $g->where('type', 'diskon')->sum('amount'),
                'harga' => $n('harga'), 'harga_rp' => (int) $g->where('type', 'harga')->sum('amount'),
                'selisih' => $n('selisih'), 'kurang_rp' => (int) -$g->where('type', 'selisih')->where('amount', '<', 0)->sum('amount'),
                'kurang_layanan' => $n('kurang_layanan'), 'tanpa_nota' => $n('tanpa_nota'), 'pin_salah' => $n('pin_salah'), 'rekening' => $n('rekening'),
                'score' => (int) round($score), 'level' => self::level((int) round($score)),
            ];
        })->sortByDesc('score')->values();

        return ['rows' => $rows, 'events' => $events->take(150), 'total' => (int) $rows->sum('score')];
    }

    /** [label, warna km-badge] */
    public static function level(int $score): array
    {
        return $score >= 15 ? ['Tinggi', 'bad'] : ($score >= 5 ? ['Perhatikan', 'warn'] : ['Aman', 'ok']);
    }

    /** Baris anti-fraud untuk laporan harian Owner. */
    public static function dayLines(string $date): array
    {
        $ev = FraudEvent::with('user')->whereDate('date', $date)->get();
        $open = self::noNota($date);
        $l = [];
        if ($c = $ev->where('type', 'harga')->count()) {
            $l[] = '• Harga diubah: '.$c.'x (-'.Erp::rp($ev->where('type', 'harga')->sum('amount')).')';
        }
        if ($c = $ev->where('type', 'diskon')->count()) {
            $l[] = '• Diskon manual besar: '.$c.'x ('.Erp::rp($ev->where('type', 'diskon')->sum('amount')).')';
        }
        if ($c = $ev->where('type', 'rekening')->count()) {
            $l[] = '• REKENING LAIN di chat WA: '.$c.'x — cek menu Anti-fraud';
        }
        if ($c = $ev->where('type', 'kurang_layanan')->count()) {
            $l[] = '• Layanan booking tidak dinotakan: '.$c.'x';
        }
        if ($c = $ev->where('type', 'pin_salah')->count()) {
            $l[] = '• PIN Owner salah: '.$c.'x ('.$ev->where('type', 'pin_salah')->pluck('user.name')->filter()->unique()->implode(', ').')';
        }
        if ($open->isNotEmpty()) {
            $l[] = '• Datang tanpa nota: '.$open->count().' ('.$open->pluck('customer_name')->take(5)->implode(', ').')';
        }

        return $l;
    }

    /** Ringkasan satu baris (untuk template WhatsApp: parameter tidak boleh berisi baris baru). */
    public static function oneLine(array $r): string
    {
        $diff = collect($r['shifts'])->sum('diff');
        $ev = FraudEvent::whereDate('date', $r['date']->toDateString())->get();

        return 'Omzet '.Erp::rp($r['sales']).', '.$r['count'].' nota, batal '.count($r['void']).', selisih laci '.($diff ? Erp::rp($diff) : 'pas')
            .', datang tanpa nota '.self::noNota($r['date']->toDateString())->count().', harga/diskon manual '.$ev->whereIn('type', ['harga', 'diskon'])->count().', rekening lain di chat '.$ev->where('type', 'rekening')->count();
    }

    /**
     * Kirim laporan harian ke WA Owner otomatis (1 pesan). Teks bebas bila Owner chat nomor CS < 24 jam,
     * selain itu template Meta (bila diisi). Kembalikan null bila terkirim, atau alasan bila tidak.
     */
    public static function sendOwner(string $date): ?string
    {
        $owner = Setting::get('erp_owner_wa');
        if (! Setting::get('erp_fraud_daily_wa')) {
            return 'Kirim otomatis dimatikan.';
        }
        if (! $owner || ! Setting::get('cs_account_id') || ! Sendwia::key()) {
            return 'Nomor Owner / WhatsApp CS belum diatur.';
        }
        $r = DailyReport::make($date);
        $c = WaConversation::where('phone', Sendwia::phone($owner))->first();
        $open = $c?->last_in_at && $c->last_in_at->gt(now()->subHours(23));
        try {
            if ($open || Setting::get('cs_wa_official') === false) {
                Sendwia::sendText($owner, DailyReport::text($r)."\n\n(Balas pesan ini, mis. \"ok\", agar laporan besok tetap bisa terkirim.)", 'mauku-daily-'.$date.'-'.time());
            } elseif ($tpl = trim((string) Setting::get('erp_owner_template'))) {
                Sendwia::sendTemplate($owner, $tpl, (string) (Setting::get('erp_owner_template_lang') ?: 'id'), [$r['date']->translatedFormat('d M Y'), self::oneLine($r)]);
            } else {
                return 'Owner belum chat nomor CS dalam 24 jam & template laporan belum diisi.';
            }
        } catch (Throwable $e) {
            Log::info('Laporan harian ke Owner gagal: '.$e->getMessage());

            return 'Gagal terkirim: '.mb_substr($e->getMessage(), 0, 120);
        }

        return null;
    }
}
