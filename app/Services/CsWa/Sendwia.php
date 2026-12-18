<?php

namespace App\Services\CsWa;

use App\Models\Setting;
use App\Services\Erp\Simulation;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Sendwia REST API v2 (WhatsApp Official / CoEx, partner Meta). Cara pakai mengikuti CRM Fastpro.
 * Kunci API & secret webhook diisi Owner di admin; tidak pernah ditulis ke log / pesan error.
 * Aturan Meta: teks bebas hanya dalam 24 jam sejak pesan terakhir pelanggan (CS AI selalu membalas, jadi aman).
 */
class Sendwia
{
    private const BASE = 'https://api.sendwia.com';

    public static function key(): string
    {
        return trim((string) Setting::get('cs_sendwia_key'));
    }

    public static function call(string $method, string $path, ?array $body = null, ?string $idem = null): array
    {
        if (self::key() === '') {
            throw new RuntimeException('API key Sendwia belum diisi.');
        }
        $req = Http::timeout(25)->withToken(self::key())->acceptJson();
        if ($idem) {
            $req = $req->withHeaders(['Idempotency-Key' => mb_substr($idem, 0, 120)]);
        }
        try {
            $res = $body === null ? $req->send($method, self::BASE.$path) : $req->send($method, self::BASE.$path, ['json' => $body]);
        } catch (ConnectionException) {
            throw new RuntimeException('Tidak bisa menghubungi Sendwia. Coba lagi sebentar.');
        }
        $data = $res->json() ?? [];
        if ($res->failed() || ! empty($data['error'])) {
            $er = is_array($data['error'] ?? null) ? $data['error'] : [];
            throw new RuntimeException('Sendwia: '.mb_substr((string) ($er['message'] ?? ('HTTP '.$res->status())), 0, 200).(! empty($er['code']) ? ' ('.$er['code'].')' : ''));
        }

        return $data;
    }

    /** Daftar nomor (akun) di Sendwia: [id => "Nama · 62…"]. */
    public static function accounts(): array
    {
        $out = [];
        foreach ((array) (self::call('GET', '/api/v2/accounts')['data'] ?? []) as $a) {
            if (! empty($a['id'])) {
                $out[$a['id']] = ['name' => $a['name'] ?? $a['id'], 'phone' => self::phone((string) ($a['phone_number'] ?? ''))];
            }
        }

        return $out;
    }

    public static function phone(string $p): string
    {
        $p = preg_replace('/\D/', '', $p);

        return str_starts_with($p, '0') ? '62'.substr($p, 1) : $p;
    }

    /** Kirim teks; kembalikan id pesan dari Sendwia. */
    public static function sendText(string $to, string $text, ?string $idem = null): ?string
    {
        if (Simulation::isSimPhone(self::phone($to))) {
            throw new RuntimeException('Nomor data simulasi: pesan tidak dikirim.');
        }
        $acc = (string) Setting::get('cs_account_id');
        if ($acc === '') {
            throw new RuntimeException('Nomor CS belum dipilih di Pengaturan › WhatsApp & AI.');
        }
        $to = self::phone($to);
        $text = mb_substr($text, 0, 4096);
        $r = self::call('POST', '/api/v2/messages', ['from' => $acc, 'to' => $to, 'type' => 'text', 'text' => ['body' => $text]],
            $idem ?? 'mauku-'.$to.'-'.substr(sha1($text), 0, 16).'-'.intdiv(time(), 60));

        return $r['data']['message_id'] ?? $r['data']['id'] ?? null;
    }

    /**
     * Kirim template Meta yang sudah APPROVED (WhatsApp resmi, di luar jendela 24 jam).
     * Format mengikuti Meta Cloud API; parameter {{1}}, {{2}}, … diisi berurutan.
     */
    public static function sendTemplate(string $to, string $name, string $lang, array $params = []): ?string
    {
        if (Simulation::isSimPhone(self::phone($to))) {
            throw new RuntimeException('Nomor data simulasi: pesan tidak dikirim.');
        }
        $acc = (string) Setting::get('cs_account_id');
        if ($acc === '') {
            throw new RuntimeException('Nomor CS belum dipilih di Pengaturan › WhatsApp & AI.');
        }
        $to = self::phone($to);
        $r = self::call('POST', '/api/v2/messages', ['from' => $acc, 'to' => $to, 'type' => 'template', 'template' => ['name' => $name, 'language' => ['code' => $lang],
            'components' => $params ? [['type' => 'body', 'parameters' => array_map(fn ($p) => ['type' => 'text', 'text' => mb_substr((string) $p, 0, 200)], array_values($params))]] : []]],
            'mauku-tpl-'.$to.'-'.substr(sha1($name.implode('|', $params)), 0, 12).'-'.intdiv(time(), 300));

        return $r['data']['message_id'] ?? $r['data']['id'] ?? null;
    }

    /** Daftarkan alamat webhook website ke Sendwia; secret disimpan (tidak ditampilkan). */
    public static function registerWebhook(string $url): void
    {
        if (! str_starts_with($url, 'https://')) {
            throw new RuntimeException('Alamat webhook harus https.');
        }
        $r = self::call('POST', '/api/v2/webhooks', ['url' => $url, 'description' => 'Website Mauku (CS AI)',
            'events' => ['message.received', 'message.status', 'message.failed', 'message.sent_from_phone']]);
        $secret = $r['data']['initial_secret'] ?? null;
        if (! $secret) {
            throw new RuntimeException('Sendwia tidak mengembalikan secret webhook.');
        }
        Setting::putMany(['cs_webhook_secret' => $secret, 'cs_webhook_id' => $r['data']['id'] ?? null, 'cs_webhook_url' => $url]);
    }

    /** X-SendWia-Signature: t=<unix>,v1=<hex> = HMAC-SHA256("<t>.<body>", secret); toleransi 5 menit. */
    public static function verify(string $raw, ?string $header): bool
    {
        $secret = (string) Setting::get('cs_webhook_secret');
        if ($secret === '' || ! $header) {
            return false;
        }
        $parts = [];
        foreach (explode(',', $header) as $kv) {
            [$k, $v] = array_pad(explode('=', trim($kv), 2), 2, '');
            $parts[$k] = $v;
        }
        $t = (int) ($parts['t'] ?? 0);
        if (! $t || abs(time() - $t) > 300) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $t.'.'.$raw, $secret), (string) ($parts['v1'] ?? ''));
    }
}
