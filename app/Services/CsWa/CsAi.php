<?php

namespace App\Services\CsWa;

use App\Models\Promo;
use App\Models\Setting;
use App\Models\Treatment;
use App\Models\WaConversation;
use App\Models\WaMessage;
use App\Services\AiAnalyst;
use App\Services\Erp\Referral;
use App\Support\Erp;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * CS WhatsApp AI: AI menjawab harga, promo, alamat, jam buka, dll.
 * Booking / komplain / minta CS → WAJIB CS manusia (aturan Owner): chat ditandai "Perlu CS" dan AI berhenti di chat itu.
 */
class CsAi
{
    /** Kata yang langsung diteruskan ke CS manusia tanpa AI. */
    private const HUMAN = '/\b(booking|book|booked|reservasi|reserve|jadwal|pesan|mesen|order|daftar antri|antri|antre|dp\b|mau datang|mau dateng|bisa datang|mau ke ?sana|ke ?situ|otw|besok|lusa|hari ini|sekarang|nanti (pagi|siang|sore|malam)|minggu depan|bulan depan|(senin|selasa|rabu|kamis|jumat|jum.at|sabtu|minggu) (ini|depan|besok|jam)|tgl|tanggal \d|jam \d|pukul \d|\d{1,2}[.:]\d{2}|slot|kosong|penuh|(bisa|mau|pengen|ingin) (home ?care|panggil|dipanggil)|ke rumah|staf|staff|admin|manusia|orang asli|cs\b|komplain|kecewa|refund|batal|reschedule|ganti jadwal|ubah jadwal)/iu';

    public const NOTICE = '(Dijawab asisten otomatis Mauku. Ketik STAF untuk bicara dengan CS.)';

    public const HANDOFF = 'Baik Kak, untuk booking / jadwal kami sambungkan ke CS Mauku ya 🙏 Mohon ditunggu sebentar, CS kami akan segera membalas.';

    /** Pesan berisi booking / jadwal / minta CS (diteruskan ke CS manusia). */
    public static function wantsHuman(string $text): bool
    {
        return (bool) preg_match(self::HUMAN, $text);
    }

    public static function enabled(): bool
    {
        return (bool) Setting::get('cs_ai_on') && AiAnalyst::enabled() && Setting::get('cs_account_id');
    }

    /** Dipanggil setelah pesan pelanggan tersimpan (setelah jeda, agar beberapa pesan beruntun dijawab sekali). */
    public static function handle(WaConversation $c): void
    {
        $last = $c->messages()->latest('id')->first();
        if (($owner = Setting::get('erp_owner_wa')) && Sendwia::phone((string) $owner) === $c->phone) {
            return; // chat dari Owner (mis. balasan laporan harian): tidak dijawab AI
        }
        // "Cek saldo / kode saya": dijawab langsung dari data sistem (bukan AI), hanya untuk nomor pengirim sendiri. Jalan walau AI mati.
        if ($last && $last->direction === 'in' && Setting::get('cs_account_id')) {
            $new = $c->messages()->where('direction', 'in')->where('id', '>', (int) $c->messages()->where('direction', 'out')->max('id'))->pluck('text')->implode("\n");
            if (Referral::asksBalance($new)) {
                self::send($c, Referral::balanceReply($c->phone), 'saldo');
                if (! preg_match(self::HUMAN, $new)) {
                    return;
                }
            }
        }
        if (! $last || $last->direction !== 'in' || $c->ai_paused || ! self::enabled()) {
            if ($last && $last->direction === 'in' && ! $c->needs_human) {
                $c->update(['needs_human' => true, 'human_reason' => $c->ai_paused ? 'Dipegang CS' : 'CS AI mati']);
            }

            return;
        }
        $incoming = $c->messages()->where('direction', 'in')->where('id', '>', (int) $c->messages()->where('direction', 'out')->max('id'))->pluck('text')->implode("\n");

        if (preg_match(self::HUMAN, $incoming)) {
            self::handoff($c, 'Booking / minta CS');

            return;
        }
        try {
            $answer = AiAnalyst::complete(self::system(), self::history($c), 0.3);
        } catch (Throwable $e) {
            Log::warning('CS AI gagal: '.$e->getMessage());
            self::handoff($c, 'AI gagal menjawab', false);

            return;
        }
        if (str_contains($answer, '[CS]') || mb_strlen($answer) > 1500) {
            self::handoff($c, 'Pertanyaan di luar pengetahuan AI');

            return;
        }
        if (! $c->notice_sent) {
            $answer .= "\n\n".(Setting::get('cs_notice') ?: self::NOTICE);
        }
        if (self::send($c, $answer, 'ai')) {
            $c->update(['notice_sent' => true]);
        }
    }

    public static function handoff(WaConversation $c, string $reason, bool $tell = true): void
    {
        $recent = $c->handoff_at && $c->handoff_at->gt(now()->subMinutes(30));
        $c->update(['needs_human' => true, 'ai_paused' => true, 'human_reason' => $reason, 'handoff_at' => $recent ? $c->handoff_at : now()]);
        if ($tell && ! $recent) {
            self::send($c, Setting::get('cs_handoff_text') ?: self::HANDOFF, 'ai');
        }
    }

    /** Kirim lewat Sendwia & simpan. Gagal → tercatat di pesan (status gagal), chat ditandai Perlu CS. */
    public static function send(WaConversation $c, string $text, string $sender, ?int $userId = null): bool
    {
        $m = WaMessage::create(['conversation_id' => $c->id, 'direction' => 'out', 'sender' => $sender, 'text' => $text,
            'type' => 'text', 'status' => 'mengirim', 'user_id' => $userId, 'created_at' => now()]);
        try {
            $id = Sendwia::sendText($c->phone, $text, 'mauku-'.$m->id);
            $m->update(['status' => 'terkirim', 'wa_id' => $id]);
            $c->update(['last_msg_at' => now()]);

            return true;
        } catch (Throwable $e) {
            $m->update(['status' => 'gagal', 'error' => mb_substr($e->getMessage(), 0, 250)]);
            if ($sender === 'ai') {
                $c->update(['needs_human' => true, 'human_reason' => 'Balasan AI gagal terkirim']);
            }

            return false;
        }
    }

    private static function history(WaConversation $c): string
    {
        $msgs = $c->messages()->latest('id')->limit(12)->get()->reverse();
        $lines = $msgs->map(fn (WaMessage $m) => ($m->direction === 'in' ? 'Pelanggan' : 'Mauku').': '.mb_substr((string) $m->text, 0, 600))->implode("\n");

        return "Percakapan terakhir:\n".$lines."\n\nTulis balasan Mauku untuk pesan terakhir pelanggan.";
    }

    /** Pengetahuan AI: layanan + harga, promo otomatis aktif, info outlet, catatan Owner. */
    public static function knowledge(): string
    {
        $s = Setting::all_();
        $rows = Treatment::query()->where('active', true)->with('category')->orderBy('category_id')->orderBy('name')->get()
            ->map(fn (Treatment $t) => '- '.($t->category?->name ? $t->category->name.' › ' : '').$t->name.': outlet '.Erp::rp($t->price)
                .($t->home_care ? ', home care '.Erp::rp($t->home_price ?? $t->price) : ', tidak tersedia home care')
                .($t->duration_min ? ', ± '.$t->duration_min.' menit' : ''))->implode("\n");
        $today = now()->toDateString();
        $promos = Promo::query()->where('active', true)->where('kind', 'otomatis')
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $today))
            ->where(fn ($q) => $q->whereNull('start_date')->orWhere('start_date', '<=', $today))->get()
            ->map(fn (Promo $p) => '- '.$p->name.': potongan '.($p->discount_type === 'persen' ? rtrim(rtrim(number_format($p->value, 2, ',', ''), '0'), ',').'%' : Erp::rp($p->value))
                .($p->min_spend ? ', min. belanja '.Erp::rp($p->min_spend) : '').($p->end_date ? ', s/d '.$p->end_date->translatedFormat('j M Y') : '').($p->member_only ? ' (khusus member)' : ''))->implode("\n");

        return "INFO OUTLET\nNama: ".($s['brand_name'] ?? 'Mauku')." Salon & Spa, Bekasi\nAlamat: ".($s['address'] ?? '-')
            ."\nPatokan: ".($s['landmark'] ?? '-')."\nJam buka: ".($s['hours'] ?? '-')."\nParkir: ".($s['parking'] ?? '-')
            ."\nGoogle Maps: ".($s['maps_url'] ?? '-')
            ."\nSalon: hanya di outlet. Spa: di outlet atau home care (ke rumah) untuk wanita & anak, gratis transport wilayah Bekasi."
            ."\n\nLAYANAN & HARGA\n".($rows ?: '-')."\n\nPROMO BERJALAN\n".($promos ?: 'Tidak ada promo saat ini.')
            .(Referral::enabled() ? "\n\nPROGRAM AJAK TEMAN\n".(($camp = Referral::campaign()) ? $camp['name'].' (s/d '.$camp['to'].'). ' : '')
                .'Pelanggan yang pernah datang punya kode sendiri (tercetak di struk WA). Teman BARU menyebut kode itu di kasir dan dapat diskon '.Referral::label('friend')
                .' (min. belanja '.Erp::rp((int) Referral::cfg('erp_ref_min_spend')).'). Pengajak dapat saldo '.Referral::label('reward').' per teman, dipakai untuk layanan berikutnya (bukan uang tunai). '
                .'Untuk cek saldo & kode sendiri, pelanggan cukup ketik CEK SALDO. Info: '.url('/referal') : '')
            ."\n\nCATATAN DARI OWNER\n".(trim((string) ($s['cs_knowledge'] ?? '')) ?: '-');
    }

    public static function system(): string
    {
        return "Kamu CS WhatsApp Mauku Salon & Spa (Bekasi). Pelanggan kebanyakan wanita. Gaya: ramah, sopan, singkat (maks 5 kalimat), sapa \"Kak\", 1 emoji secukupnya, Bahasa Indonesia sehari-hari.\n"
            ."Tugasmu hanya menjawab: harga, promo, layanan, durasi, alamat, patokan, jam buka, parkir, home care, info umum dari data di bawah.\n"
            ."ATURAN WAJIB:\n"
            ."1. Jawab HANYA dari data di bawah. Jangan mengarang harga, promo, kode voucher, nama terapis, ketersediaan jadwal, atau fasilitas.\n"
            ."2. Jangan pernah menyatakan semua terapis wanita.\n"
            ."3. Bila pelanggan mau booking / tanya jadwal kosong / komplain / minta CS / pertanyaan yang jawabannya tidak ada di data → balas tepat: [CS]\n"
            ."4. Boleh menawarkan: \"Bila ingin booking, cukup balas BOOKING ya Kak, CS kami bantu atur jadwalnya.\"\n"
            ."5. Jangan meminta data pribadi (KTP, rekening, dll.). Jangan menyebut kamu AI kecuali ditanya.\n\n"
            .self::knowledge();
    }

    /** Hapus chat lebih dari 90 hari (UU PDP; diberitahukan ke pelanggan). Dijalankan paling banyak sekali sehari. */
    public static function prune(): void
    {
        if (Cache::add('cs_wa_prune', 1, now()->addDay())) {
            WaMessage::query()->where('created_at', '<', now()->subDays(90))->delete();
            WaConversation::query()->where('last_msg_at', '<', now()->subDays(90))->whereDoesntHave('messages')->delete();
        }
    }
}
