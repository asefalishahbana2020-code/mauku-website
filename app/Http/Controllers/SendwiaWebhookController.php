<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\WaConversation;
use App\Models\WaMessage;
use App\Services\CsWa\CsAi;
use App\Services\CsWa\Sendwia;
use App\Services\Erp\Survey;
use Illuminate\Http\Request;

/** Webhook Sendwia: pesan masuk, balasan dari HP, status kirim. Dibalas 200 cepat; AI bekerja setelah respons terkirim. */
class SendwiaWebhookController extends Controller
{
    /** Jeda (detik) sebelum AI menjawab, agar pesan beruntun dijawab sekali. */
    public static int $delay = 8;

    public function __invoke(Request $request)
    {
        $raw = $request->getContent();
        if (! Sendwia::verify($raw, $request->header('X-SendWia-Signature'))) {
            return response()->json(['ok' => false], 401);
        }
        $ev = json_decode($raw, true) ?: [];
        $type = (string) ($ev['type'] ?? $ev['event'] ?? '');
        $d = (array) ($ev['data'] ?? []);
        $acc = (string) Setting::get('cs_account_id');
        if ($acc !== '' && ! empty($d['account_id']) && $d['account_id'] !== $acc) {
            return response()->json(['ok' => true, 'skip' => 'nomor lain']);
        }

        match ($type) {
            'message.received' => $this->received($d),
            'message.sent_from_phone' => $this->fromPhone($d),
            'message.status', 'message.failed' => $this->status($type, $d),
            default => null,
        };

        return response()->json(['ok' => true]);
    }

    private static function text(array $d): string
    {
        $t = $d['text'] ?? null;
        $t = is_array($t) ? ($t['body'] ?? '') : (string) $t;
        if ($t === '' && ! empty($d['interactive']['title'])) {
            $t = (string) $d['interactive']['title'];
        }
        if ($t === '' && ($d['type'] ?? 'text') !== 'text') {
            $t = '['.($d['type'] ?? 'pesan').']';
        }

        return mb_substr($t, 0, 4000);
    }

    private function received(array $d): void
    {
        $phone = Sendwia::phone((string) ($d['from'] ?? ''));
        $wid = (string) ($d['message_id'] ?? $d['id'] ?? '');
        if ($phone === '' || ($wid !== '' && WaMessage::query()->where('wa_id', $wid)->exists())) {
            return;
        }
        $c = WaConversation::firstOrCreate(['phone' => $phone]);
        $c->fill(['name' => $d['contact_name'] ?? $c->name, 'last_in_at' => now(), 'last_msg_at' => now()])->save();
        $m = WaMessage::create(['conversation_id' => $c->id, 'direction' => 'in', 'sender' => 'pelanggan', 'text' => self::text($d),
            'type' => (string) ($d['type'] ?? 'text'), 'wa_id' => $wid ?: null, 'created_at' => now()]);

        $id = $m->id;
        dispatch(function () use ($id) {
            if (self::$delay > 0) {
                sleep(self::$delay);
            }
            $m = WaMessage::find($id);
            // hanya pesan terakhir yang memicu jawaban
            if ($m && ! WaMessage::query()->where('conversation_id', $m->conversation_id)->where('direction', 'in')->where('id', '>', $id)->exists()) {
                $c = $m->conversation;
                // balasan survei kepuasan / STOP ditangani dulu, sisanya CS AI
                $incoming = $c->messages()->where('direction', 'in')->where('id', '>', (int) $c->messages()->where('direction', 'out')->max('id'))->pluck('text')->implode("\n");
                try {
                    if (Survey::onReply($c, $incoming)) {
                        return;
                    }
                } catch (\Throwable $e) {
                    report($e);
                }
                CsAi::handle($c);
            }
        })->afterResponse();
    }

    /** CS membalas langsung dari HP/WA Business: dicatat & AI berhenti di chat itu. */
    private function fromPhone(array $d): void
    {
        $phone = Sendwia::phone((string) ($d['to'] ?? $d['phone'] ?? ''));
        $wid = (string) ($d['message_id'] ?? $d['id'] ?? '');
        if ($phone === '' || ($wid !== '' && WaMessage::query()->where('wa_id', $wid)->exists())) {
            return;
        }
        $c = WaConversation::firstOrCreate(['phone' => $phone]);
        $c->update(['ai_paused' => true, 'needs_human' => false, 'last_msg_at' => now()]);
        WaMessage::create(['conversation_id' => $c->id, 'direction' => 'out', 'sender' => 'hp', 'text' => self::text($d),
            'type' => (string) ($d['type'] ?? 'text'), 'wa_id' => $wid ?: null, 'status' => 'terkirim', 'created_at' => now()]);
    }

    private function status(string $type, array $d): void
    {
        $wid = (string) ($d['message_id'] ?? $d['id'] ?? '');
        $m = $wid !== '' ? WaMessage::query()->where('wa_id', $wid)->first() : null;
        if (! $m) {
            return;
        }
        $st = $type === 'message.failed' || ($d['status'] ?? '') === 'failed' ? 'gagal' : (['delivered' => 'diterima', 'read' => 'dibaca'][$d['status'] ?? ''] ?? $m->status);
        $m->update(['status' => $st, 'error' => $st === 'gagal' ? mb_substr((string) ($d['error']['message'] ?? 'Gagal terkirim'), 0, 250) : $m->error]);
        if ($st === 'gagal' && $m->sender === 'ai') {
            $m->conversation?->update(['needs_human' => true, 'human_reason' => 'Balasan AI gagal terkirim']);
        }
    }
}
