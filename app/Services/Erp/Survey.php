<?php

namespace App\Services\Erp;

use App\Models\Customer;
use App\Models\Setting;
use App\Models\Survey as Model;
use App\Models\Transaction;
use App\Models\WaConversation;
use App\Models\WaMessage;
use App\Services\CsWa\CsAi;
use App\Services\CsWa\Sendwia;
use App\Support\Erp;
use App\Support\ReviewLink;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Survei kepuasan lewat WhatsApp (bukan diisi kasir).
 * Nota lunas → ±2 jam kemudian CS AI kirim pertanyaan 1–5 per layanan/terapis → balasan pelanggan jadi nilai KPI.
 * Puas (semua ≥4): terima kasih + link ulasan Google. Kurang puas: maaf, Owner diberi tahu, link Google tetap ditawarkan
 * (kebijakan Google melarang link ulasan hanya untuk yang puas).
 */
class Survey
{
    public const ASK_ONE = "Halo Kak {nama}, terima kasih sudah me time di Mauku hari ini 🌿\nSeberapa puas Kakak dengan {layanan}? Balas angka 1–5 (5 = sangat puas).";

    public const ASK_MANY = "Halo Kak {nama}, terima kasih sudah me time di Mauku hari ini 🌿\nMohon nilai 1–5 untuk tiap layanan (5 = sangat puas):\n{daftar}\nContoh balasan: {contoh}";

    public const THANKS = "Terima kasih banyak, Kak {nama}! Senang sekali Kakak puas 🙏{google}\n\nAda cerita atau saran? Balas saja di sini ya, Kak.";

    public const SORRY = "Terima kasih atas nilainya, Kak {nama}, dan mohon maaf bila ada yang kurang 🙏\nBoleh ceritakan apa yang kurang? Pemilik Mauku akan menghubungi Kakak secepatnya.{google}";

    public const FOOTER = '(Balas STOP bila tidak ingin menerima pesan dari kami.)';

    private const WORDS = ['sangat puas' => 5, 'puas banget' => 5, 'mantap' => 5, 'puas' => 4, 'lumayan' => 3, 'cukup' => 3, 'biasa' => 3, 'kurang' => 2, 'kecewa' => 1, 'buruk' => 1];

    public static function enabled(): bool
    {
        return Setting::get('erp_survey_on') !== false;
    }

    /** Dipanggil setelah nota lunas: jadwalkan survei (tidak dikirim di malam hari). */
    public static function queue(Transaction $trx): ?Model
    {
        if (! self::enabled() || $trx->status !== 'lunas' || Model::where('transaction_id', $trx->id)->exists()) {
            return null;
        }
        $c = $trx->customer;
        if (! $c || ! $c->phone || $c->wa_opt_out) {
            return null;
        }
        $rows = $trx->items()->where('item_type', 'service')->get()
            ->unique(fn ($i) => preg_replace('/ \(pakai paket\)$/', '', $i->name).'|'.$i->therapist_id)->take(5);
        if ($rows->isEmpty()) {
            return null;
        }
        $due = now()->addMinutes(max(0, (int) (Setting::get('erp_survey_delay_min') ?? 120)));
        $tz = 'Asia/Jakarta';
        $local = $due->copy()->timezone($tz);
        if ($local->hour >= 20) {
            $due = $local->addDay()->setTime(10, 0)->timezone(config('app.timezone'));
        } elseif ($local->hour < 9) {
            $due = $local->setTime(10, 0)->timezone(config('app.timezone'));
        }
        $s = Model::create(['transaction_id' => $trx->id, 'customer_id' => $c->id, 'phone' => $c->phone, 'status' => 'antre', 'due_at' => $due]);
        foreach ($rows as $i) {
            $s->items()->create(['transaction_item_id' => $i->id, 'therapist_id' => $i->therapist_id, 'service_name' => mb_substr(preg_replace('/ \(pakai paket\)$/', '', $i->name), 0, 150)]);
        }

        return $s;
    }

    public static function askText(Model $s): string
    {
        $s->loadMissing('items.therapist', 'customer');
        $label = fn ($i) => $i->service_name.' bersama '.($i->therapist?->name ?? 'tim kami');
        $vars = ['{nama}' => self::firstName($s)];
        if ($s->items->count() === 1) {
            $text = strtr(self::ASK_ONE, $vars + ['{layanan}' => $label($s->items[0])]);
        } else {
            $list = $s->items->values()->map(fn ($i, $k) => ($k + 1).'. '.$i->service_name.' – '.($i->therapist?->name ?? 'tim kami'))->implode("\n");
            $text = strtr(self::ASK_MANY, $vars + ['{daftar}' => $list, '{contoh}' => implode(' ', array_fill(0, $s->items->count(), '5'))]);
        }

        return $text."\n\n".self::FOOTER;
    }

    private static function firstName(Model $s): string
    {
        $n = trim((string) ($s->customer?->name ?? 'Kakak'));

        return mb_substr($n, 0, 40);
    }

    private static function google(): string
    {
        return ReviewLink::target() || Setting::get('google_reviews_url') || Setting::get('maps_url')
            ? "\n\nBila berkenan, Kakak bisa berbagi pengalaman di Google, supaya wanita lain di Bekasi juga kenal Mauku:\n".ReviewLink::url('survei')
            : '';
    }

    /** Pengganti cron: kirim survei yang sudah waktunya & tutup yang kedaluwarsa. Paling sering 1x per 2 menit. */
    public static function tick(): void
    {
        if (! Cache::add('survey_tick', 1, now()->addMinutes(2))) {
            return;
        }
        // tidak dijawab 3 hari → selesai tanpa nilai; sudah dinilai 1 hari tanpa cerita → selesai
        Model::where('status', 'terkirim')->where('sent_at', '<', now()->subDays(3))->update(['status' => 'selesai', 'done_at' => now()]);
        Model::where('status', 'dinilai')->where('scored_at', '<', now()->subDay())->update(['status' => 'selesai', 'done_at' => now()]);
        if (! self::enabled() || ! Setting::get('cs_account_id') || ! Sendwia::key()) {
            return; // WhatsApp CS belum tersambung: survei tetap antre
        }
        foreach (Model::where('status', 'antre')->where('due_at', '<=', now())->orderBy('due_at')->limit(10)->get() as $s) {
            self::send($s);
        }
    }

    /** Kirim pertanyaan survei. WhatsApp resmi: teks bebas hanya bila pelanggan chat <24 jam; selain itu wajib template Meta. */
    public static function send(Model $s): bool
    {
        if ($s->customer?->wa_opt_out) {
            $s->update(['status' => 'batal', 'error' => 'Pelanggan memilih STOP']);

            return false;
        }
        $c = WaConversation::firstOrCreate(['phone' => Sendwia::phone($s->phone)], ['name' => $s->customer?->name]);
        $open = $c->last_in_at && $c->last_in_at->gt(now()->subHours(23));
        $official = Setting::get('cs_wa_official') !== false;
        $text = self::askText($s);
        try {
            if ($open || ! $official) {
                if (! CsAi::send($c, $text, 'survei')) {
                    throw new \RuntimeException((string) $c->messages()->latest('id')->value('error') ?: 'Gagal terkirim');
                }
            } elseif ($tpl = trim((string) Setting::get('erp_survey_template'))) {
                $m = WaMessage::create(['conversation_id' => $c->id, 'direction' => 'out', 'sender' => 'survei', 'text' => $text, 'type' => 'template', 'status' => 'mengirim', 'created_at' => now()]);
                try {
                    $id = Sendwia::sendTemplate($c->phone, $tpl, (string) (Setting::get('erp_survey_template_lang') ?: 'id'),
                        [self::firstName($s), $s->items->map(fn ($i) => $i->service_name.' ('.($i->therapist?->name ?? 'tim kami').')')->implode(', ')]);
                    $m->update(['status' => 'terkirim', 'wa_id' => $id]);
                } catch (Throwable $e) {
                    $m->update(['status' => 'gagal', 'error' => mb_substr($e->getMessage(), 0, 250)]);
                    throw $e;
                }
            } else {
                throw new \RuntimeException('Pelanggan belum chat dalam 24 jam. WhatsApp resmi butuh template survei: isi namanya di Pengaturan › WhatsApp & AI › Pesan otomatis.');
            }
        } catch (Throwable $e) {
            $s->update(['status' => 'gagal', 'error' => mb_substr($e->getMessage(), 0, 250)]);

            return false;
        }
        $s->update(['status' => 'terkirim', 'sent_at' => now(), 'error' => null]);

        return true;
    }

    /** Nilai dari balasan: "5", "5 4", "5,4", "puas". null = bukan jawaban survei. */
    public static function parse(string $text, int $count): ?array
    {
        $t = mb_strtolower(trim($text));
        if ($t === '' || mb_strlen($t) > 60) {
            return null;
        }
        preg_match_all('/(?<!\d)[0-9]{1,2}(?!\d)/', $t, $m);
        $nums = array_map('intval', $m[0]);
        if ($nums) {
            if (array_filter($nums, fn ($n) => $n < 1 || $n > 5)) {
                return null;
            }
            if (count($nums) === 1) {
                return array_fill(0, $count, $nums[0]);
            }

            return count($nums) === $count ? $nums : null;
        }
        foreach (self::WORDS as $w => $n) {
            if (preg_match('/\b'.preg_quote($w, '/').'\b/u', $t) && ! preg_match('/\btidak '.preg_quote($w, '/').'/u', $t)) {
                return array_fill(0, $count, $n);
            }
        }

        return null;
    }

    /** Dipanggil sebelum CS AI untuk pesan masuk. true = pesan sudah ditangani sebagai survei / STOP. */
    public static function onReply(WaConversation $c, string $incoming): bool
    {
        $local = Erp::phone($c->phone);
        if (preg_match('/^\s*(stop|berhenti|unsubscribe)\s*\.?\s*$/iu', $incoming)) {
            Customer::where('phone', $local)->update(['wa_opt_out' => true]);
            Model::where('phone', $local)->whereIn('status', ['antre', 'terkirim', 'gagal'])->update(['status' => 'batal', 'error' => 'Pelanggan memilih STOP']);
            CsAi::send($c, 'Baik Kak, Kakak tidak akan menerima pesan survei & pengingat dari Mauku lagi. Untuk booking cukup chat ke nomor ini kapan saja 🙏', 'survei');

            return true;
        }
        $s = Model::with('items.therapist', 'customer')->where('phone', $local)->whereIn('status', ['terkirim', 'dinilai'])->latest('id')->first();
        if (! $s) {
            return false;
        }
        if ($s->status === 'terkirim') {
            $r = self::parse($incoming, $s->items->count());
            if ($r === null) {
                if (preg_match('/^\s*\d[\d\s,.\/-]*$/u', $incoming)) {
                    CsAi::send($c, 'Mohon balas angka 1–5 untuk '.($s->items->count() > 1 ? 'tiap layanan, contoh: '.implode(' ', array_fill(0, $s->items->count(), '5')) : 'layanannya').' ya, Kak 🙏', 'survei');

                    return true;
                }

                return false; // pertanyaan lain → CS AI seperti biasa
            }
            foreach ($s->items->values() as $k => $it) {
                $it->update(['rating' => $r[$k]]);
            }
            $min = min($r);
            $s->update(['status' => 'dinilai', 'scored_at' => now(), 'min_rating' => $min]);
            $vars = ['{nama}' => self::firstName($s), '{google}' => self::google()];
            if ($min >= 4) {
                CsAi::send($c, strtr(Setting::get('erp_survey_thanks') ?: self::THANKS, $vars), 'survei');
            } else {
                CsAi::send($c, strtr(Setting::get('erp_survey_sorry') ?: self::SORRY, $vars), 'survei');
                $c->update(['needs_human' => true, 'ai_paused' => true, 'human_reason' => 'Survei kurang puas']);
                self::notifyOwner($s);
            }

            return true;
        }
        // sudah dinilai: pesan berikutnya = cerita/saran (kecuali minta booking / CS → CS AI biasa)
        if (CsAi::wantsHuman($incoming)) {
            return false;
        }
        $s->update(['comment' => mb_substr(trim($incoming), 0, 500), 'status' => 'selesai', 'done_at' => now()]);
        if (! $s->isLow()) {
            CsAi::send($c, 'Terima kasih atas ceritanya, Kak 🙏 Sampai jumpa di me time berikutnya.', 'survei');
        }

        return true;
    }

    private static function notifyOwner(Model $s): void
    {
        $owner = Setting::get('erp_owner_wa');
        if (! $owner) {
            return;
        }
        $lines = $s->items->map(fn ($i) => '• '.$i->service_name.' – '.($i->therapist?->name ?? '-').': '.$i->rating.'★')->implode("\n");
        try {
            Sendwia::sendText($owner, "Survei kurang puas – Mauku\n".($s->customer?->name ?? '-').' ('.$s->phone.")\n".$lines."\nBuka Pelanggan › Siklus pelanggan untuk menindaklanjuti.");
        } catch (Throwable $e) {
            Log::info('Notifikasi survei ke Owner gagal: '.$e->getMessage());
        }
    }

    /** Nilai survei per terapis (dasar KPI): [therapist_id => [ ['rating'=>, 'comment'=>], … ]]. */
    public static function ratings(string $from, string $to): array
    {
        $rows = DB::table('survey_items as i')->join('surveys as s', 's.id', '=', 'i.survey_id')
            ->join('transactions as t', 't.id', '=', 's.transaction_id')->where('t.status', 'lunas')->whereNotNull('i.rating')->whereNotNull('i.therapist_id')
            ->whereDate('t.trx_date', '>=', $from)->whereDate('t.trx_date', '<=', $to)->get(['i.id', 'i.rating', 's.comment', 'i.therapist_id']);

        return $rows->groupBy('therapist_id')->map(fn ($g) => $g->map(fn ($r) => (object) ['id' => 's'.$r->id, 'rating' => (int) $r->rating, 'comment' => $r->comment])->values())->all();
    }

    public static function dueLabel(Model $s): string
    {
        return Carbon::parse($s->due_at)->timezone('Asia/Jakarta')->format('H.i');
    }
}
