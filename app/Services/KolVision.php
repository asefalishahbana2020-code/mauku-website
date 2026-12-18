<?php

namespace App\Services;

use App\Models\Kol;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Baca angka dari screenshot Insights IG/TikTok yang dikirim KOL (Gemini membaca gambar).
 * Screenshot tidak disimpan: dihapus setelah dibaca.
 */
class KolVision
{
    public const POST_FIELDS = ['views', 'reach', 'likes', 'comments', 'shares', 'saves', 'link_clicks', 'local_viewer_pct'];

    public const PROFILE_FIELDS = ['followers', 'engagement_rate', 'audience_local_pct', 'audience_female_pct', 'avg_views'];

    /**
     * @param  array<string>  $files  path di disk 'local'
     * @param  string  $mode  post|profile
     */
    public static function read(array $files, string $mode, string $branch = 'Bekasi'): array
    {
        $key = KolScout::key() ?? throw new RuntimeException('Isi token Gemini dulu di Pengaturan › WhatsApp & AI › Token AI.');
        @set_time_limit(120);

        $parts = [['text' => $mode === 'post' ? self::postPrompt($branch) : self::profilePrompt($branch)]];
        foreach (array_slice($files, 0, 6) as $f) {
            $disk = Storage::disk('local');
            if (! $disk->exists($f)) {
                continue;
            }
            $mime = $disk->mimeType($f) ?: 'image/jpeg';
            if (! str_starts_with($mime, 'image/')) {
                continue;
            }
            $parts[] = ['inline_data' => ['mime_type' => $mime, 'data' => base64_encode($disk->get($f))]];
        }
        try {
            if (count($parts) < 2) {
                throw new RuntimeException('Tidak ada gambar yang bisa dibaca.');
            }
            $res = AiAnalyst::http(110)->withHeaders(['x-goog-api-key' => $key])
                ->post('https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode(KolScout::model()).':generateContent', [
                    'contents' => [['role' => 'user', 'parts' => $parts]],
                    'generationConfig' => ['temperature' => 0, 'responseMimeType' => 'application/json'],
                ]);
        } finally {
            Storage::disk('local')->delete($files);
        }
        if (! $res->successful()) {
            throw new RuntimeException('Gemini menolak ('.$res->status().'): '.mb_substr((string) $res->json('error.message', $res->body()), 0, 300));
        }
        $text = collect($res->json('candidates.0.content.parts', []))->pluck('text')->implode('');
        $data = json_decode(trim(preg_replace('/^```(?:json)?|```$/m', '', $text)), true);
        if (! is_array($data)) {
            throw new RuntimeException('AI tidak bisa membaca angka dari screenshot. Pastikan gambarnya jelas dan berisi Insights.');
        }

        $out = self::clean($data, $mode);
        if ($mode === 'profile' && ($wa = Kol::normalizeWa($data['wa'] ?? null))) {
            $out['contact'] = $wa;
        }

        return $out;
    }

    public static function clean(array $data, string $mode): array
    {
        $out = [];
        foreach ($mode === 'post' ? self::POST_FIELDS : self::PROFILE_FIELDS as $f) {
            $v = $data[$f] ?? null;
            if (is_string($v)) {
                $v = self::num($v);
            }
            if (! is_numeric($v) || $v < 0) {
                continue;
            }
            if (in_array($f, ['audience_local_pct', 'audience_female_pct', 'local_viewer_pct'], true)) {
                if ($v > 100) {
                    continue;
                }
                $v = (int) round($v);
            } elseif ($f === 'engagement_rate') {
                if ($v > 100) {
                    continue;
                }
                $v = round((float) $v, 2);
            } else {
                $v = (int) round($v);
            }
            $out[$f] = $v;
        }
        if (! empty($data['note']) && is_string($data['note'])) {
            $out['_note'] = mb_substr($data['note'], 0, 200);
        }

        return $out;
    }

    /** "12,5 rb" / "1.2K" / "1,2 jt" / "3.456" → angka. */
    public static function num(string $s): ?float
    {
        $s = strtolower(trim(str_replace(['%', ' '], '', $s)));
        if (! preg_match('/^([0-9][0-9.,]*)(rb|ribu|k|jt|juta|m)?$/', $s, $m)) {
            return null;
        }
        $n = $m[1];
        $mult = match ($m[2] ?? '') {
            'rb', 'ribu', 'k' => 1e3, 'jt', 'juta', 'm' => 1e6, default => 1
        };
        if ($mult > 1) {
            $n = str_replace(',', '.', $n);
            $n = substr_count($n, '.') > 1 ? str_replace('.', '', $n) : $n;
        } else {
            // 3.456 / 3,456 = ribuan; 4,5 / 4.5 = desimal
            $n = preg_match('/^\d{1,3}([.,]\d{3})+$/', $n) ? str_replace(['.', ','], '', $n) : str_replace(',', '.', $n);
        }

        return is_numeric($n) ? (float) $n * $mult : null;
    }

    private static function postPrompt(string $branch = 'Bekasi'): string
    {
        return <<<P
Gambar ini screenshot Insights SATU postingan Instagram atau TikTok (bahasa Indonesia atau Inggris). Baca angkanya dengan teliti.
Padanan istilah: views = Tayangan/Views/Plays/Penayangan/Video views; reach = Akun yang dijangkau/Accounts reached/Reach/Penonton unik; likes = Suka/Likes; comments = Komentar/Comments; shares = Dibagikan/Bagikan/Shares; saves = Disimpan/Simpan/Saves/Favorit; link_clicks = Ketukan tautan/Link taps/Sticker taps/Klik tautan/Kunjungan profil TIDAK termasuk.
local_viewer_pct = persen penonton dari kota {$branch} pada bagian Lokasi/Kota/Locations/Top cities/Penonton. Jika ada beberapa entri {$branch} (mis. Kota {$branch} dan Kabupaten {$branch}), jumlahkan. Jika yang terlihat hanya negara (mis. Indonesia), isi null.
Ubah singkatan: "12,5 rb" = 12500, "1.2K" = 1200, "1,2 jt" = 1200000.
Jawab JSON saja: {"views": angka|null, "reach": angka|null, "likes": angka|null, "comments": angka|null, "shares": angka|null, "saves": angka|null, "link_clicks": angka|null, "local_viewer_pct": angka|null, "note": "catatan singkat jika ada keraguan atau null"}.
Jika angka tidak terlihat, isi null. Jangan menebak.
P;
    }

    private static function profilePrompt(string $branch): string
    {
        return <<<P
Gambar ini screenshot profil dan/atau Insights akun Instagram atau TikTok seorang kreator (bahasa Indonesia atau Inggris). Baca angkanya dengan teliti.
- followers = Pengikut/Followers.
- engagement_rate = persen engagement/interaksi JIKA tertulis di gambar (jangan menghitung sendiri).
- audience_local_pct = persen penonton/pengikut dari kota {$branch} pada bagian "Kota teratas/Top cities/Lokasi". Jika ada beberapa entri {$branch} (mis. Kota {$branch} dan Kabupaten {$branch}), jumlahkan.
- audience_female_pct = persen Wanita/Women/Female pada bagian gender.
- wa = nomor WhatsApp yang tertulis di bio / tombol kontak profil (bukan nomor lain).
- avg_views = rata-rata tayangan/views video JIKA tertulis; jika terlihat beberapa angka views video di grid profil, hitung rata-ratanya.
Ubah singkatan: "12,5 rb" = 12500, "1.2K" = 1200, "1,2 jt" = 1200000.
Jawab JSON saja: {"followers": angka|null, "engagement_rate": angka|null, "audience_local_pct": angka|null, "audience_female_pct": angka|null, "avg_views": angka|null, "wa": "nomor WhatsApp atau null", "note": "catatan singkat atau null"}.
Jika tidak terlihat, isi null. Jangan menebak.
P;
    }
}
