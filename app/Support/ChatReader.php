<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\Visit;

/**
 * Membaca chat WhatsApp yang ditempel admin (salin pesan dari WA / ekspor chat).
 * Teks chat TIDAK disimpan: hanya hasilnya (Qualified / Booking + nilai) yang dicatat.
 */
class ChatReader
{
    /** Pola baris pesan: salinan WA ("[14.03, 16/12/2026] Nama: pesan"), ekspor Android ("16/12/26 14.03 - Nama: pesan"), ekspor iPhone ("[16/12/26 14.03.10] Nama: pesan"). */
    private const LINE_RES = [
        '/^\[(\d{1,2}[.:]\d{2}(?:\s?[AaPp][Mm])?), \d{1,2}\/\d{1,2}\/\d{2,4}\]\s?([^:]{1,60}?):\s?(.*)$/u',
        '/^\d{1,2}\/\d{1,2}\/\d{2,4},?\s\d{1,2}[.:]\d{2}(?:\s?[AaPp][Mm])?\s-\s([^:]{1,60}?):\s?(.*)$/u',
        '/^\[\d{1,2}\/\d{1,2}\/\d{2,4},?\s\d{1,2}[.:]\d{2}(?:[.:]\d{2})?(?:\s?[AaPp][Mm])?\]\s?([^:]{1,60}?):\s?(.*)$/u',
    ];

    public static function rules(): array
    {
        $lines = fn ($k) => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) Setting::get($k)))));

        return [
            'min' => max(1, (int) (Setting::get('chat_min_msgs') ?: 3)),
            'keywords' => $lines('chat_qualify_keywords'),
            'booking' => $lines('chat_booking_lines'),
        ];
    }

    /** Pisahkan chat menjadi pesan [pengirim, teks]. Baris tanpa kepala = lanjutan pesan sebelumnya. */
    public static function messages(string $text): array
    {
        $out = [];
        foreach (preg_split('/\R/u', str_replace("\u{200E}", '', $text)) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $hit = null;
            foreach (self::LINE_RES as $i => $re) {
                if (preg_match($re, $line, $m)) {
                    $hit = $i === 0 ? [trim($m[2]), $m[3]] : [trim($m[1]), $m[2]];
                    break;
                }
            }
            if ($hit) {
                $out[] = ['from' => $hit[0], 'text' => $hit[1]];
            } elseif ($out) {
                $out[count($out) - 1]['text'] .= "\n".$line;
            } else {
                $out[] = ['from' => null, 'text' => $line];
            }
        }

        return $out;
    }

    /** "250.000" / "250,000" / "Rp250rb" → 250000. */
    public static function rupiah(string $v): int
    {
        $v = strtolower(trim($v));
        $mult = preg_match('/(rb|ribu|k)$/', $v) ? 1000 : (preg_match('/(jt|juta)$/', $v) ? 1000000 : 1);
        $v = preg_replace('/[^\d.,]/', '', $v);
        if ($mult > 1) {
            return (int) round((float) str_replace(',', '.', $v) * $mult);
        }

        return (int) preg_replace('/\D/', '', preg_replace('/[.,]\d{1,2}$/', '', $v));
    }

    /** Ubah kalimat aturan "Total : Rp %VALUE%" jadi pola: spasi, titik dua, tebal/miring WA bebas. */
    private static function pattern(string $line): string
    {
        $parts = array_map(function ($p) {
            $p = preg_replace('/[\s*_~:]+/u', ' ', $p);

            return implode('[\s*_~:]*', array_map(fn ($w) => preg_quote($w, '/'), preg_split('/\s+/', trim($p), -1, PREG_SPLIT_NO_EMPTY)));
        }, explode('%VALUE%', $line));

        return '/'.implode('[\s*_~:]*([\d][\d.,]*\s?(?:rb|ribu|k|jt|juta)?)', $parts).'/iu';
    }

    /**
     * Analisis chat. Hasil: code, customer, bubbles, qualified(bool), reason, booked(bool), value, booking_line.
     */
    public static function analyze(string $text): array
    {
        $rules = self::rules();
        $msgs = self::messages($text);
        $parsed = collect($msgs)->whereNotNull('from')->isNotEmpty();

        preg_match_all('/MK-[2-9A-HJKMNP-Z]{5}/', strtoupper($text), $codes);
        $code = $codes[0][0] ?? null;

        // Pelanggan = pengirim pesan yang berisi kode web; kalau tidak ada, pengirim pertama
        $customer = null;
        if ($parsed) {
            foreach ($msgs as $m) {
                if ($m['from'] && $code && str_contains(strtoupper($m['text']), $code)) {
                    $customer = $m['from'];
                    break;
                }
            }
            $customer ??= collect($msgs)->whereNotNull('from')->first()['from'];
        }
        $mine = $parsed ? array_filter($msgs, fn ($m) => $m['from'] === $customer) : $msgs;
        $theirs = $parsed ? array_filter($msgs, fn ($m) => $m['from'] && $m['from'] !== $customer) : $msgs;
        $bubbles = $parsed ? count($mine) : null;

        $custText = mb_strtolower(implode("\n", array_column($mine, 'text')));
        $kw = collect($rules['keywords'])->first(fn ($k) => str_contains($custText, mb_strtolower($k)));

        $booked = false;
        $value = null;
        $line = null;
        $csText = implode("\n", array_column($theirs, 'text'));
        foreach ($rules['booking'] as $rule) {
            if (str_contains($rule, '%VALUE%')) {
                if (preg_match_all(self::pattern($rule), $csText, $mm) && $mm[1]) {
                    $booked = true;
                    $value = self::rupiah(end($mm[1])) ?: null;
                    $line = $rule;
                    break;
                }
            } elseif (preg_match(self::pattern($rule), $csText)) {
                $booked = true;
                $line = $rule;
            }
        }

        $reason = null;
        if ($bubbles !== null && $bubbles > $rules['min']) {
            $reason = 'Sudah balas lebih dari '.$rules['min'].' chat';
        } elseif ($kw) {
            $reason = 'Kata kunci: "'.$kw.'"';
        }

        return [
            'code' => $code, 'customer' => $customer, 'bubbles' => $bubbles, 'messages' => count($msgs),
            'qualified' => $booked || $reason !== null, 'reason' => $reason ?? ($booked ? 'Langsung booking' : null),
            'booked' => $booked, 'value' => $value, 'booking_line' => $line,
        ];
    }

    /** Terapkan hasil ke lead. Mengembalikan ringkasan untuk ditampilkan ke admin. */
    public static function apply(Visit $lead, array $r): array
    {
        $done = [];
        if ($r['qualified'] && ! $lead->qualified_at && ! $lead->booked_at) {
            $lead->markQualified($r['reason']);
            $done[] = 'Qualified ('.$r['reason'].')';
        }
        if ($r['booked'] && ! $lead->booked_at) {
            $lead->markBooked($r['value']);
            $done[] = 'Booking'.($r['value'] ? ' Rp '.number_format($r['value'], 0, ',', '.') : '');
        }

        return $done;
    }
}
