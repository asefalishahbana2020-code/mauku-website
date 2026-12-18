<?php

namespace App\Services\Erp;

use App\Models\Setting;
use App\Models\Transaction;
use App\Models\WaConversation;
use App\Models\WaMessage;
use App\Services\CsWa\CsAi;
use App\Services\CsWa\Sendwia;
use App\Support\Erp;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Struk otomatis ke WhatsApp pelanggan (anti-fraud: pelanggan tahu persis yang dibayar).
 * WhatsApp resmi: teks bebas hanya bila pelanggan chat < 24 jam; selain itu template Meta (bila diisi), atau dilewati.
 */
class Receipt
{
    public const STATUS = ['antre' => 'Antre', 'terkirim' => 'Terkirim', 'gagal' => 'Gagal', 'lewat' => 'Tidak dikirim'];

    public static function enabled(): bool
    {
        return (bool) Setting::get('erp_receipt_auto');
    }

    public static function queue(Transaction $t): void
    {
        if (self::enabled() && $t->status === 'lunas') {
            $t->update(['receipt_status' => 'antre']);
        }
    }

    public static function tick(): void
    {
        if (! self::enabled() || ! Cache::add('receipt_tick', 1, now()->addMinute())) {
            return;
        }
        if (! Setting::get('cs_account_id') || ! Sendwia::key()) {
            return; // WhatsApp CS belum tersambung: struk tetap antre
        }
        foreach (Transaction::where('receipt_status', 'antre')->where('created_at', '>', now()->subDay())->orderBy('id')->limit(10)->get() as $t) {
            self::send($t);
        }
        Transaction::where('receipt_status', 'antre')->where('created_at', '<=', now()->subDay())->update(['receipt_status' => 'lewat', 'receipt_error' => 'Kedaluwarsa (lebih dari 1 hari)']);
    }

    public static function send(Transaction $t): bool
    {
        $t->loadMissing(['customer', 'booking']);
        $phone = Erp::phone($t->customer?->phone ?? $t->booking?->customer_phone);
        $fail = function (string $status, string $why) use ($t) {
            $t->update(['receipt_status' => $status, 'receipt_error' => mb_substr($why, 0, 250)]);

            return false;
        };
        if (! $phone) {
            return $fail('lewat', 'Tidak ada nomor WhatsApp');
        }
        if ($t->customer?->wa_opt_out) {
            return $fail('lewat', 'Pelanggan memilih STOP');
        }
        $c = WaConversation::firstOrCreate(['phone' => Sendwia::phone($phone)], ['name' => $t->customer?->name ?? $t->customer_name]);
        $open = $c->last_in_at && $c->last_in_at->gt(now()->subHours(23));
        $text = "Terima kasih sudah me time di Mauku 🌿\nBerikut struk Kakak:\n\n".Pos::receiptText($t)."\n\nBila ada yang tidak sesuai, balas pesan ini ya, Kak.";
        try {
            if ($open || Setting::get('cs_wa_official') === false) {
                if (! CsAi::send($c, $text, 'struk')) {
                    return $fail('gagal', (string) $c->messages()->latest('id')->value('error') ?: 'Gagal terkirim');
                }
            } elseif ($tpl = trim((string) Setting::get('erp_receipt_template'))) {
                $first = trim(explode(' ', trim((string) ($t->customer?->name ?? $t->customer_name)))[0] ?? '') ?: 'Kak';
                $id = Sendwia::sendTemplate($c->phone, $tpl, (string) (Setting::get('erp_receipt_template_lang') ?: 'id'),
                    [$first, $t->number, Erp::rp($t->total), $t->items->pluck('name')->take(5)->implode(', ')]);
                WaMessage::create(['conversation_id' => $c->id, 'direction' => 'out', 'sender' => 'struk', 'text' => $text, 'type' => 'template',
                    'status' => 'terkirim', 'wa_id' => $id, 'created_at' => now()]);
            } else {
                return $fail('lewat', 'Pelanggan tidak chat dalam 24 jam & template struk belum diisi');
            }
        } catch (Throwable $e) {
            return $fail('gagal', $e->getMessage());
        }
        $t->update(['receipt_status' => 'terkirim', 'receipt_error' => null]);

        return true;
    }
}
